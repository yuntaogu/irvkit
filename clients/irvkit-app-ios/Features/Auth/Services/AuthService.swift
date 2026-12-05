import Foundation

// MARK: - Empty Body
/// Empty body type for endpoints that require no request payload.
/// Used as a placeholder when the server expects a JSON body with no fields.
struct EmptyBody: Encodable {}

// MARK: - AuthService
/// AuthService
/// Handles all authentication-related API operations:
/// sign-in, token refresh, registration, password reset, logout, and account deletion.
/// Uses `APIClient` for networking and updates session/token store accordingly.
final class AuthService: TokenRefreshing {

    // MARK: Dependencies
    private let api: APIClient
    private let tokenStore: KeychainTokenStore
    private let session: AppSession

    /// Shared JSONEncoder to keep encoding strategy consistent across requests.
    private let encoder: JSONEncoder = {
        let e = JSONEncoder()
        // Keep default key naming; our request models already match backend keys.
        return e
    }()

    init(api: APIClient, tokenStore: KeychainTokenStore, session: AppSession) {
        self.api = api
        self.tokenStore = tokenStore
        self.session = session
    }
}

// MARK: - Sign-In / Refresh
extension AuthService {

    /// Performs user sign-in with email (or handle) and password.
    /// - Parameters:
    ///   - email: The user's email or handle.
    ///   - password: The user's password (plain text).
    /// - Returns: A tuple containing `AuthTokens` and `UserSummary`.
    func signIn(email: String, password: String) async throws -> (AuthTokens, UserSummary) {
        var req = HTTPRequest(.POST, API.Auth.signIn)
        req.headers["Content-Type"] = "application/json"
        req.headers["Accept"] = "application/json"
        req.headers.removeValue(forKey: "Authorization") // clean login request

        req.body = try encoder.encode(SignInRequest(email_or_handle: email, password: password))

        do {
            let res: SignInResponse = try await api.send(req)

            #if DEBUG
            if !res.ok { print("🔎 LOGIN ok=false, payload=\(res)") }
            #endif

            guard res.ok, let data = res.data else {
                throw AuthError.invalidCredentials
            }

            // New model: TokenPayload → AuthTokens
            let tokens = data.tokens.toAuthTokens()
            return (tokens, data.user)

        } catch let APIError.http(status, data) {
            #if DEBUG
            let body = String(data: data, encoding: .utf8) ?? ""
            print("LOGIN HTTP \(status) \(API.Auth.signIn)\n   Resp body: \(body)")
            #endif
            throw APIError.http(status, data)
        }
    }

    /// Refreshes access token using the stored refresh token.
    /// - Parameter refreshToken: The current refresh token.
    /// - Returns: Updated `AuthTokens` (may reuse the same refresh token if server omits a new one).
    func refresh(using refreshToken: String) async throws -> AuthTokens {
        var req = HTTPRequest(.POST, API.Auth.refresh)
        req.headers["Content-Type"] = "application/json"
        req.headers["Accept"] = "application/json"
        req.body = try encoder.encode(RefreshRequest(refresh_token: refreshToken))

        let res: RefreshResponse = try await api.send(req)
        guard res.ok, let payload = res.data else {
            throw AuthError.refreshFailed
        }

        return payload.toAuthTokens(fallbackRefresh: refreshToken)
    }
}

// MARK: - Logout / Delete Account
extension AuthService {

    /// Logs the user out from the server (if supported).
    func logout() async throws {
        var req = HTTPRequest(.POST, API.Auth.logout)
        req.headers["Content-Type"] = "application/json"
        struct Empty: Decodable {}
        _ = try await api.send(req, as: Empty.self)
    }

    /// Permanently deletes the account (requires `confirm=true`).
    func deleteAccount(confirm: Bool = true) async throws {
        var req = HTTPRequest(.DELETE, API.Auth.deleteAccount)

        if confirm {
            req.headers["Content-Type"] = "application/json"
            req.body = try encoder.encode(DeleteAccountBody())
        } else {
            req.headers.removeValue(forKey: "Content-Type")
        }

        struct Empty: Decodable {}
        _ = try await api.send(req, as: Empty?.self)

        // Clear tokens and reset session state
        tokenStore.clear()
        await MainActor.run { session.afterAccountDeleted() }
    }

    /// Local helper payload: `{ "confirm": true }`
    private struct DeleteAccountBody: Encodable { let confirm = true }
}

// MARK: - Registration / Password Reset
extension AuthService {

    @discardableResult
        func register(email rawEmail: String, password: String) async throws -> String {
            let email = rawEmail.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
            let handle = generateHandle(from: email)

            struct Body: Encodable {
                let email: String
                let password: String
                let handle: String
            }

            var req = HTTPRequest(.POST, API.Auth.register)
            req.headers["Content-Type"] = "application/json"
            req.body = try JSONEncoder().encode(Body(email: email, password: password, handle: handle))

            do {
                // 正常成功情况
                let res: RegisterResp<RegisterData> = try await api.send(req, as: RegisterResp<RegisterData>.self)
                if res.ok {
                    return res.data?.message ?? "Account created successfully."
                }
                if let err = res.error {
                    throw AuthError.serverError(friendlyRegisterMessage(code: err.code, message: err.message))
                }
                throw AuthError.serverError("Registration failed. Please try again.")
            } catch let APIError.http(code, data) {
                // 专门处理 4xx/5xx 错误（比如 Duplicate Email）
                if let res = try? JSONDecoder().decode(RegisterResp<RegisterData>.self, from: data),
                   let err = res.error {
                    throw AuthError.serverError(friendlyRegisterMessage(code: err.code, message: err.message))
                }

                // 如果后端返回的不是标准 JSON
                let text = String(data: data, encoding: .utf8) ?? ""
                #if DEBUG
                print("REGISTER HTTP \(code) body=\(text)")
                #endif
                throw AuthError.serverError("Registration failed (HTTP \(code)). Please try again.")
            }
        }

        /// 将后端错误码翻译成用户可读的信息
        private func friendlyRegisterMessage(code: String, message: String?) -> String {
            switch code.uppercased() {
            case "DUPLICATE_FIELD", "DUPLICATE_EMAIL":
                return "This email is already registered."
            case "WEAK_PASSWORD":
                return "Password is too weak. Please use a stronger one."
            case "INVALID_EMAIL":
                return "Please enter a valid email address."
            default:
                return message ?? "Registration failed. Please try again."
            }
        }

    /// Requests a password reset email.
    func requestPasswordReset(email: String) async throws {
        var req = HTTPRequest(.POST, API.Auth.forgotPassword) // <— use a centralized constant
        req.headers["Content-Type"] = "application/json"
        req.body = try encoder.encode(["email": email])

        struct Response: Decodable { let ok: Bool?; let message: String? }
        let result = try await api.send(req, as: Response.self)

        if result.ok == false {
            let message = result.message ?? "Password reset request failed."
            throw AuthError.serverError(message)
        }
    }

    // MARK: - Helpers

    /// Generates a handle from the given email. Equivalent to `nk_generate_handle` in backend.
    private func generateHandle(from email: String) -> String {
        let local = email.split(separator: "@").first?.lowercased() ?? "user"
        var base = local.replacingOccurrences(of: "[^a-z0-9_]", with: "_", options: .regularExpression)
        base = base.trimmingCharacters(in: CharacterSet(charactersIn: "_"))
        if base.isEmpty { base = "user" }
        if base.count > 20 { base = String(base.prefix(20)) }
        let rand = UUID().uuidString.replacingOccurrences(of: "-", with: "").prefix(8)
        return "\(base)_\(rand)"
    }
}

// MARK: - AuthError
/// Unified authentication errors.
enum AuthError: LocalizedError {
    case invalidCredentials
    case refreshFailed
    case serverError(String)

    var errorDescription: String? {
        switch self {
        case .invalidCredentials: return "Invalid username or password."
        case .refreshFailed:      return "Token refresh failed."
        case .serverError(let m): return m
        }
    }
}
