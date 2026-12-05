// Core/Network/HTTPTypes.swift
import Foundation

// MARK: - HTTP basics

/// HTTP methods used by the client.
public enum HTTPMethod: String, Sendable {
    case GET, POST, PUT, PATCH, DELETE

    /// Whether the method typically carries a message body.
    public var allowsBody: Bool {
        switch self {
        case .POST, .PUT, .PATCH: return true
        case .GET, .DELETE: return false
        }
    }
}

/// Canonical header keys and content types to avoid magic strings.
public enum HTTPHeaderKey {
    public static let accept = "Accept"
    public static let contentType = "Content-Type"
    public static let authorization = "Authorization"
    public static let contentLength = "Content-Length"
    public static let userAgent = "User-Agent"
    public static let acceptLanguage = "Accept-Language"
}

public enum MIMEType {
    public static let json = "application/json"
    public static let form = "application/x-www-form-urlencoded"
    public static let jpeg = "image/jpeg"
    public static let png = "image/png"
    public static let plain = "text/plain; charset=utf-8"
}

// MARK: - Request

/// A lightweight, transport-agnostic HTTP request model.
/// It is intentionally **relative** (uses `path` + `query`), leaving URL assembly to the transport layer.
public struct HTTPRequest: Sendable {
    /// HTTP verb.
    public var method: HTTPMethod
    /// Relative path such as `"/auth/login"` (leading slash recommended).
    public var path: String
    /// Query items appended by the transport when building the URL.
    public var query: [URLQueryItem] = []
    /// Case-sensitive header dictionary (keys will be set as-is on URLRequest).
    public var headers: [String: String] = [:]
    /// Optional message body.
    public var body: Data? = nil

    /// Designated initializer.
    public init(_ method: HTTPMethod, _ path: String) {
        self.method = method
        self.path = path
    }

    /// Convenience initializer with all fields.
    public init(
        method: HTTPMethod,
        path: String,
        query: [URLQueryItem] = [],
        headers: [String: String] = [:],
        body: Data? = nil
    ) {
        self.method = method
        self.path = path
        self.query = query
        self.headers = headers
        self.body = body
    }
}

// MARK: - Request helpers (fluent, non-breaking)

extension HTTPRequest {
    /// Returns a copy with extra headers merged (overrides existing keys).
    public func withHeaders(_ more: [String: String]) -> HTTPRequest {
        var copy = self
        for (k, v) in more { copy.headers[k] = v }
        return copy
    }

    /// Returns a copy with additional query items appended.
    public func withQuery(_ items: [URLQueryItem]) -> HTTPRequest {
        var copy = self
        copy.query.append(contentsOf: items)
        return copy
    }

    /// Encodes an `Encodable` payload as JSON into `body` and sets `Content-Type` if absent.
    public mutating func setJSONBody<T: Encodable>(
        _ value: T,
        encoder: JSONEncoder? = nil
    ) throws {
        let enc =
            encoder
            ?? {
                let e = JSONEncoder()
                e.dateEncodingStrategy = .iso8601
                e.keyEncodingStrategy = .convertToSnakeCase
                return e
            }()
        self.body = try enc.encode(value)
        if headers[HTTPHeaderKey.contentType] == nil {
            headers[HTTPHeaderKey.contentType] = MIMEType.json
        }
    }

    /// Sets an arbitrary `Data` body and `Content-Type` if absent.
    public mutating func setBody(_ data: Data, contentType: String? = nil) {
        self.body = data
        if let ct = contentType, headers[HTTPHeaderKey.contentType] == nil {
            headers[HTTPHeaderKey.contentType] = ct
        }
    }

    /// 追加单个查询项
    public func addingQuery(name: String, value: String?) -> Self {
        var copy = self
        copy.query.append(URLQueryItem(name: name, value: value))
        return copy
    }

    /// 直接用字典设 JSON body（非 Encodable，用 JSONSerialization）
    public mutating func setJSONBody(_ dict: [String: Any?]) {
        self.body = try? JSONSerialization.data(
            withJSONObject: dict.compactMapValues { $0 },
            options: []
        )
        if headers[HTTPHeaderKey.contentType] == nil {
            headers[HTTPHeaderKey.contentType] = MIMEType.json
        }
    }
}

// MARK: - Response

/// A minimal, value-type HTTP response.
/// `headers` are normalized to lowercased keys for convenience.
public struct HTTPResponse: Sendable {
    /// HTTP status code (e.g. 200, 401).
    public let status: Int
    /// Lowercased header keys for simpler lookups (e.g., `headers["content-type"]`).
    public let headers: [String: String]
    /// Raw response payload.
    public let data: Data

    /// Convenience accessor for common headers.
    public subscript(header key: String) -> String? {
        headers[key.lowercased()]
    }

    /// Initialize from a Foundation response + data.
    public init(status: Int, headers: [AnyHashable: Any], data: Data) {
        self.status = status
        self.data = data
        // Normalize headers to [String: String] with lowercased keys
        var normalized: [String: String] = [:]
        for (k, v) in headers {
            guard let key = (k as? String)?.lowercased() else { continue }
            if let s = v as? String {
                normalized[key] = s
            } else {
                normalized[key] = String(describing: v)
            }
        }
        self.headers = normalized
    }
}

// MARK: - Response helpers

//extension HTTPResponse {
//    /// Decodes the response `data` as JSON.
//    public func decodeJSON<T: Decodable>(
//        _ type: T.Type = T.self,
//        decoder: JSONDecoder? = nil
//    ) throws -> T {
//        let dec =
//            decoder
//            ?? {
//                let d = JSONDecoder()
//                d.dateDecodingStrategy = .iso8601
//                d.keyDecodingStrategy = .convertFromSnakeCase
//                return d
//            }()
//        // Allow empty body for `Void`-like wrappers if the caller defines them.
//        if data.isEmpty, let empty = (EmptyDecodable() as? T) {
//            return empty
//        }
//        do { return try dec.decode(T.self, from: data) } catch { throw error }
//    }
//
//    /// Returns body as UTF-8 string (lossy fallback).
//    public var text: String {
//        String(data: data, encoding: .utf8) ?? "<\(data.count) bytes>"
//    }
//}

extension HTTPResponse {
    /// 通用 JSON 解码（保持原样）
    public func decodeJSON<T: Decodable>(
        _ type: T.Type = T.self,
        decoder: JSONDecoder? = nil
    ) throws -> T {
        let dec = decoder ?? {
            let d = JSONDecoder()
            d.dateDecodingStrategy = .iso8601
            d.keyDecodingStrategy = .convertFromSnakeCase
            return d
        }()
        // Allow empty body for `Void`-like wrappers if the caller defines them.
        if data.isEmpty, let empty = (EmptyDecodable() as? T) {
            return empty
        }
        return try dec.decode(T.self, from: data)
    }

    /// 便捷方法：自动解包 APIEnvelope<T> 并返回其中的 data。
    /// 若 ok=false 或 data=nil，则抛出错误（上层可统一捕获显示 message）
    public func decodeEnvelopeData<T: Decodable>(
        _ type: T.Type = T.self,
        decoder: JSONDecoder? = nil
    ) throws -> T {
        let dec = decoder ?? {
            let d = JSONDecoder()
            d.dateDecodingStrategy = .iso8601
            d.keyDecodingStrategy  = .convertFromSnakeCase
            return d
        }()
        let env = try dec.decode(APIEnvelope<T>.self, from: data)
        if env.ok, let value = env.data {
            return value
        } else {
            // 如果需要 message，可在这里直接抛自定义错误
            let msg = env.error?.message ?? "Unexpected API error"
            throw NSError(domain: "APIEnvelope", code: -1,
                          userInfo: [NSLocalizedDescriptionKey: msg])
        }
    }

    /// Returns body as UTF-8 string (lossy fallback).
    public var text: String {
        String(data: data, encoding: .utf8) ?? "<\(data.count) bytes>"
    }
}

/// A tiny helper to allow decoding into an "empty" value when body is empty.
/// Caller can `as?` cast if they choose to support it.
private struct EmptyDecodable: Decodable {}

typealias APIEnvelope<T: Decodable> = RegisterResp<T>

extension RegisterResp {
    /// 便捷取错信息
    var errorMessage: String? { error?.message }
}

// MARK: - Shorthand constructors (GET / POST / etc.)
public extension HTTPRequest {
    static func get(_ path: String) -> HTTPRequest {
        HTTPRequest(.GET, path)
    }

    static func post(_ path: String) -> HTTPRequest {
        HTTPRequest(.POST, path)
    }

    static func put(_ path: String) -> HTTPRequest {
        HTTPRequest(.PUT, path)
    }

    static func patch(_ path: String) -> HTTPRequest {
        HTTPRequest(.PATCH, path)
    }

    static func delete(_ path: String) -> HTTPRequest {
        HTTPRequest(.DELETE, path)
    }
}
