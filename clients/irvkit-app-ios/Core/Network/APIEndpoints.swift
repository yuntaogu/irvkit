// Core/Network/APIEndpoints.swift
import Foundation

enum API {
    static let base = AppConfig.baseURL

    enum Auth {
        static let signIn = "/auth/login"
        static let refresh = "/auth/refresh"
        static let logout = "/auth/logout"
        static let register = "/auth/register"
        static let deleteAccount = "/auth/delete-account"
        static let forgotPassword = "/auth/forgot-password"
    }

    enum Users {
        static let me = "/me"
        static let changePassword = "/me/change-password"
        static let avatar = "/me/avatar"
        static func deleteUser(id: Int) -> String { "/users/\(id)" }
        static func avatarById(_ id: Int) -> String { "/users/\(id)/avatar" }

        /// 额外保留一个 URL 构造器（兼容未来）
        static func avatarURL(userId: Int, size: Int = 256, version: Int? = nil) -> URL? {
            var url = API.base
            url.appendPathComponent("api/v1/users/\(userId)/avatar")
            var comps = URLComponents(url: url, resolvingAgainstBaseURL: false)!
            comps.queryItems = [URLQueryItem(name: "size", value: "\(size)")]
            if let v = version {
                comps.queryItems?.append(URLQueryItem(name: "v", value: "\(v)"))
            }
            return comps.url
        }
    }
}
