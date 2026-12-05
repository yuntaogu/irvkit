// Features/Auth/Models/AuthModels.swift
import Foundation

///AuthModels.swift
//├─ UserSummary           → 用户概要
//├─ TokenPayload          → 通用 token 结构（登录/刷新/注册复用）
//├─ SignInRequest         → 登录请求
//├─ SignInResponse        → 登录响应（包含 UserSummary + TokenPayload）
//├─ RefreshRequest        → 刷新请求
//├─ RefreshResponse       → 刷新响应（TokenPayload）
//├─ AuthTokens            → App 内统一令牌领域模型
//├─ RegisterResp<T>       → 注册响应封套（带错误信息）
//└─ RegisterData          → 注册返回内容（Token + message）


// MARK: - 用户概要信息
/// 用户的简要信息，用于登录成功后显示或会话中引用。
/// - Conforms: Codable (网络传输), Identifiable (SwiftUI 列表支持), Equatable (比较)
struct UserSummary: Codable, Identifiable, Equatable {
    let id: Int
    let handle: String
    let displayName: String?
    let avatarUrl: String?
}

// MARK: - 通用令牌载荷 (登录 / 刷新 / 注册 通用)
/// 服务端返回的 access / refresh token 相关字段。
/// 这是登录、刷新和注册响应中的通用结构。
struct TokenPayload: Codable, Equatable {
    let accessToken: String
    let accessExpiresIn: Int
    let refreshToken: String?
    let refreshExpiresIn: Int?
    
    /// 转换为 AuthTokens（领域模型），统一过期时间计算。
    func toAuthTokens(current: Date = Date(), fallbackRefresh: String? = nil) -> AuthTokens {
        AuthTokens(
            access: accessToken,
            refresh: refreshToken ?? fallbackRefresh ?? "",
            expiresAt: current.addingTimeInterval(TimeInterval(accessExpiresIn))
        )
    }
}

// MARK: - 登录请求体
/// 登录请求参数，email 或 handle 与密码。
/// 字段命名保持与服务器一致（下划线命名）。
struct SignInRequest: Codable {
    let email_or_handle: String
    let password: String
}

// MARK: - 登录响应体
/// 登录成功后返回的用户 + Token 信息。
/// 外层带有 ok 标志和 data 部分。
struct SignInResponse: Decodable {
    let ok: Bool
    let data: SignInData?
    
    struct SignInData: Decodable {
        let user: UserSummary
        let tokens: TokenPayload
        
        // 自定义解码逻辑，以兼容扁平字段结构。
        private enum CodingKeys: String, CodingKey {
            case user
            case accessToken, accessExpiresIn, refreshToken, refreshExpiresIn
            // 下划线版本（兼容性好）
            case access_token, access_expires_in, refresh_token, refresh_expires_in
        }
        
        init(from decoder: Decoder) throws {
            let c = try decoder.container(keyedBy: CodingKeys.self)
            let user = try c.decode(UserSummary.self, forKey: .user)
            
            // 直接重用 TokenPayload 的解码
            let tokens = try TokenPayload(from: decoder)
            self.user = user
            self.tokens = tokens
        }
    }
}

// MARK: - 刷新请求体
/// 用 refresh_token 获取新的 access_token。
struct RefreshRequest: Codable {
    let refresh_token: String
}

// MARK: - 刷新响应体
/// 返回新的 Token 信息（不一定包含新的 refresh）。
struct RefreshResponse: Codable {
    let ok: Bool
    let data: TokenPayload?
}

// MARK: - Tokens（应用层领域模型）
/// App 内部使用的标准化令牌结构。
/// 存储到 Keychain / UserDefaults / AppSession。
struct AuthTokens: Codable, Equatable {
    var access: String
    var refresh: String
    var expiresAt: Date
    
    /// 判断是否即将过期（提前60秒刷新）
    var isExpiringSoon: Bool {
        expiresAt.timeIntervalSinceNow < 60
    }
}

// MARK: - 通用注册响应封装
/// 泛型结构，可被不同类型的注册接口复用。
struct RegisterResp<T: Decodable>: Decodable {
    let ok: Bool
    let data: T?
    let error: ErrorInfo?
    
    struct ErrorInfo: Decodable, Equatable {
        let code: String
        let message: String
    }
}

// MARK: - 注册数据体
/// 注册成功后返回的可选 Token 与消息。
/// 服务器有时只返回 message。
struct RegisterData: Decodable, Equatable {
    let tokens: TokenPayload?
    let message: String?
    
    private enum CodingKeys: String, CodingKey {
        case message
        // Token 字段
        case accessToken, accessExpiresIn, refreshToken, refreshExpiresIn
        case access_token, access_expires_in, refresh_token, refresh_expires_in
    }
    
    init(from decoder: Decoder) throws {
        let c = try decoder.container(keyedBy: CodingKeys.self)
        self.message = try c.decodeIfPresent(String.self, forKey: .message)
        self.tokens = try? TokenPayload(from: decoder)
    }
}
