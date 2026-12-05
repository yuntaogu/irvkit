// Core/AppConfig.swift
import Foundation

enum BuildEnv {
    case debug, release
}

struct AppConfig {
    static let env: BuildEnv = {
        #if DEBUG
            return .debug
        #else
            return .release
        #endif
    }()

    static var baseURL: URL {
        #if DEBUG
        // Written into the app's Info.plist from Development.xcconfig.
        let value = Bundle.main.object(forInfoDictionaryKey: "IrvkitAPIBaseURL") as? String
            ?? "http://127.0.0.1:8085/api/v1"
        #else
        // Production can supply its own Info.plist value; preserve the existing fallback.
        let value = Bundle.main.object(forInfoDictionaryKey: "IrvkitAPIBaseURL") as? String
            ?? "http://127.0.0.1:8000/api/v1"
        #endif
        guard let url = URL(string: value),
              let scheme = url.scheme, ["http", "https"].contains(scheme),
              url.host != nil else {
            preconditionFailure("Invalid IrvkitAPIBaseURL build configuration")
        }
        return url
    }
    static let appName = "Irvkit"
    static let tokenService = "com.novakit.tokens"
}
