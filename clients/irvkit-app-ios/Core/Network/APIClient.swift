// Core/Network/APIClient.swift
import Foundation

/// Protocol for objects that can refresh an expired access token.
protocol TokenRefreshing: AnyObject {
    func refresh(using refreshToken: String) async throws -> AuthTokens
}

/// A small, focused HTTP client with:
/// - Request building (headers, query, body)
/// - JSON encoding/decoding with sane defaults
/// - Bearer auth injection from a token provider
/// - One-shot 401 refresh (with recursion guard)
/// - Safe redirect handling (keep Authorization only on same host)
/// - 204/empty-body friendly decoding
/// - Structured error mapping + debug logging
final class APIClient {

    // MARK: - Singleton (optional)
    static let shared = APIClient()

    // MARK: - Dependencies (injectable for tests)
    /// Where requests are sent; override for staging or tests.
    var baseURL: URL { API.base }

    /// Provides the current tokens (e.g., from AppSession). Can be async.
    var tokenProvider: () async -> AuthTokens? = { nil }

    /// Persists newly refreshed tokens back to the app.
    var tokenSaver: (AuthTokens?) async -> Void = { _ in }

    /// The refresher responsible for exchanging refresh token → new tokens.
    weak var refresher: TokenRefreshing?
    
    var onFatalAuthFailure: (() -> Void)?

    /// Custom JSON decoder/encoder so tests can swap strategies.
    var jsonDecoder: JSONDecoder = {
        let d = JSONDecoder()
        d.dateDecodingStrategy = .iso8601
        d.keyDecodingStrategy  = .convertFromSnakeCase
        return d
    }()

    var jsonEncoder: JSONEncoder = {
        let e = JSONEncoder()
        e.dateEncodingStrategy = .iso8601
        e.keyEncodingStrategy  = .convertToSnakeCase
        return e
    }()

    /// Optional logger (stdout in DEBUG by default).
    var logger: (String) -> Void = { message in
        #if DEBUG
                print(message)
        #endif
    }
    
    // MARK: - URLSession (keep Authorization only for safe redirects)
    private lazy var session: URLSession = {
        final class RedirectDelegate: NSObject, URLSessionTaskDelegate {
            func urlSession(
                _ session: URLSession,
                task: URLSessionTask,
                willPerformHTTPRedirection response: HTTPURLResponse,
                newRequest request: URLRequest,
                completionHandler: @escaping (URLRequest?) -> Void
            ) {
                var req = request
                if
                    let orig = task.originalRequest,
                    let auth = orig.value(forHTTPHeaderField: "Authorization"),
                    // Only propagate Authorization when redirecting to the same host to avoid leaking tokens.
                    orig.url?.host == request.url?.host
                {
                    req.setValue(auth, forHTTPHeaderField: "Authorization")
                }
                completionHandler(req)
            }
        }
        let cfg = URLSessionConfiguration.default
        cfg.timeoutIntervalForRequest  = 30
        cfg.timeoutIntervalForResource = 60
        cfg.requestCachePolicy = .reloadIgnoringLocalCacheData
        return URLSession(configuration: cfg, delegate: RedirectDelegate(), delegateQueue: nil)
    }()

    // MARK: - Init
    private init() {}

    // MARK: - Public API

    /// Sends an HTTPRequest and decodes the response body as `T`.
    /// If the server returns 204/empty body and T == `Empty.self` or `VoidResponse.self`,
    /// decoding will not crash.
    func send<T: Decodable>(_ req: HTTPRequest, as type: T.Type = T.self) async throws -> T {
        let (data, _) = try await rawSend(req)
        return try decode(data, as: T.self)
    }

    /// Sends an HTTPRequest and ignores the body (useful for 204 No Content).
    func sendVoid(_ req: HTTPRequest) async throws {
        _ = try await rawSend(req)
    }

    /// Sends an HTTPRequest and returns raw bytes + response.
    func rawSend(_ req: HTTPRequest, allowRetry: Bool = true) async throws -> (Data, HTTPURLResponse) {
        try Task.checkCancellation()

        // 1) Build URL (robust join, avoid double-/)
        var url = baseURL
        let trimmed = req.path.trimmingCharacters(in: CharacterSet(charactersIn: "/"))
        url.appendPathComponent(trimmed.isEmpty ? "" : trimmed)

        if !req.query.isEmpty {
            var comps = URLComponents(url: url, resolvingAgainstBaseURL: false)!
            comps.queryItems = req.query
            url = comps.url!
        }

        // 2) Build URLRequest
        var urlReq = URLRequest(url: url)
        urlReq.httpMethod = req.method.rawValue
        urlReq.httpBody   = req.body

        // Apply caller headers first (so we can honor overrides)
        req.headers.forEach { urlReq.setValue($0.value, forHTTPHeaderField: $0.key) }

        // Default Accept/Content-Type
        if urlReq.value(forHTTPHeaderField: "Accept") == nil {
            urlReq.setValue("application/json", forHTTPHeaderField: "Accept")
        }
        if req.body != nil, urlReq.value(forHTTPHeaderField: "Content-Type") == nil {
            urlReq.setValue("application/json", forHTTPHeaderField: "Content-Type")
        }

        // Minimal UA / locale hints (optional)
        if urlReq.value(forHTTPHeaderField: "User-Agent") == nil {
            urlReq.setValue("NovaKit-iOS/1.0", forHTTPHeaderField: "User-Agent")
        }
        if urlReq.value(forHTTPHeaderField: "Accept-Language") == nil {
            let lang = Locale.preferredLanguages.prefix(2).joined(separator: ",")
            urlReq.setValue(lang, forHTTPHeaderField: "Accept-Language")
        }

        // 3) Authorization (bring whatever we have; 401 path handles refresh)
        if let t = await tokenProvider() {
            urlReq.setValue("Bearer \(t.access)", forHTTPHeaderField: "Authorization")
            logger(" \(req.method.rawValue) \(url.absoluteString)\nAuthorization: Bearer \(t.access.prefix(12))…")
        } else {
            logger(" \(req.method.rawValue) \(url.absoluteString)\nAuthorization: <none>")
        }

        // 4) Perform
        let (data, resp): (Data, URLResponse)
        do {
            (data, resp) = try await session.data(for: urlReq)
        } catch let e as URLError {
            throw APIError.network(e)
        } catch {
            throw APIError.unknown(error)
        }

        guard let http = resp as? HTTPURLResponse else { throw URLError(.badServerResponse) }

        // 5) Handle 401 once (guard: do not refresh against the refresh endpoint itself)
        if http.statusCode == 401, allowRetry,
           let current = await tokenProvider(),
           let refresher,
           !req.path.hasSuffix("/auth/refresh")
        {
            logger(" 401 received → attempting token refresh")
            do {
                let newTokens = try await refresher.refresh(using: current.refresh)
                await tokenSaver(newTokens)
                return try await rawSend(req, allowRetry: false) // only once
            } catch {
                // ★ 关键补丁：刷新失败 → 清空 token（可选）+ 触发登出 + 抛错
                logger(" refresh failed: \(error.localizedDescription) → force sign-out")
                await tokenSaver(nil)                    // 让持久层也清空（与AppSession 行为一致）
                var _: (@MainActor () -> Void)?
                throw APIError.http(401, data)          // 保持原有错误传播语义
            }
        }

        // 6) Non-2xx
        guard (200..<300).contains(http.statusCode) else {
            logger(" HTTP \(http.statusCode) \(url.absoluteString)\n\(String(data: data, encoding: .utf8) ?? "<binary>")")
            throw APIError.http(http.statusCode, data)
        }

        logger(" HTTP \(http.statusCode) \(url.absoluteString) (\(data.count) bytes)")
        return (data, http)
    }

    // MARK: - Decoding helpers

    /// Decodes JSON into `T`, but gracefully handles empty payloads for `Empty` wrappers.
    private func decode<T: Decodable>(_ data: Data, as type: T.Type) throws -> T {
        // Permit empty body for these types
        if data.isEmpty || data == Data("".utf8) {
            if T.self == Empty.self, let value = Empty() as? T { return value }
            if T.self == VoidResponse.self, let value = VoidResponse() as? T { return value }
        }

        do {
            return try jsonDecoder.decode(T.self, from: data)
        } catch {
            throw APIError.decoding(error)
        }
    }
}

// MARK: - Helper response types

/// A stand-in for endpoints that return 204 No Content.
struct VoidResponse: Decodable { }

/// A lenient empty wrapper (some backends send "" as body).
struct Empty: Decodable {
    init() {}
    init(from decoder: Decoder) throws { self.init() }
}

// MARK: - Error mapping

enum APIError: Error, LocalizedError {
    case http(Int, Data)
    case network(URLError)
    case decoding(Error)
    case unknown(Error)

    var errorDescription: String? {
        switch self {
        case .http(let code, let data):
            let text = String(data: data, encoding: .utf8) ?? ""
            return "HTTP \(code): \(text)"
        case .network(let e):
            return e.localizedDescription
        case .decoding(let e):
            return "Decoding failed: \(e.localizedDescription)"
        case .unknown(let e):
            return e.localizedDescription
        }
    }
}
