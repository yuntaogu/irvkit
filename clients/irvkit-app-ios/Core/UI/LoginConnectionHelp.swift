import Foundation

/// Presentation-only guidance; it does not retry, authenticate, or change requests.
struct LoginConnectionHelp: Equatable {
    let message: String
    let suggestion: String

    static func guidance(for error: Error, server: URL) -> LoginConnectionHelp? {
        let network: URLError?
        if let direct = error as? URLError {
            network = direct
        } else if let api = error as? APIError, case .network(let wrapped) = api {
            network = wrapped
        } else {
            network = nil
        }
        guard let network, [.notConnectedToInternet, .cannotConnectToHost, .cannotFindHost, .timedOut, .networkConnectionLost].contains(network.code) else { return nil }
        let host = server.host?.lowercased() ?? ""
        let parts = host.split(separator: ".").compactMap { Int($0) }
        let loopback = host == "localhost" || host == "::1" || host.hasPrefix("127.")
        let local = loopback || host.hasSuffix(".local") || host.hasPrefix("192.168.") || host.hasPrefix("10.")
            || (parts.count == 4 && parts[0] == 172 && (16...31).contains(parts[1]))
            || host.hasPrefix("169.254.") || host.hasPrefix("fe80:") || (host.contains(":") && (host.hasPrefix("fc") || host.hasPrefix("fd")))
        if loopback {
            return .init(message: "Cannot reach the development server.", suggestion: "On a real phone, use the computer’s network address. Start phone mode on the computer, then rebuild the app.")
        }
        if local {
            if network.code == .notConnectedToInternet {
                return .init(message: "Local server access is unavailable.", suggestion: "Allow Local Network access for Irvkit in Settings. Keep your phone and computer on the same Wi-Fi, then try again.")
            }
            return .init(message: "Cannot reach the local server.", suggestion: "Check that the server is running and both devices use the same Wi-Fi. Also check Local Network access in Settings.")
        }
        return .init(message: HUDCenter.humanizeError(network), suggestion: "Check your Wi-Fi or mobile data connection, then try again.")
    }
}
