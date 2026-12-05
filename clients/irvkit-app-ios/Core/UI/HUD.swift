// Core/UI/HUD.swift
import SwiftUI
import UIKit
internal import Combine

/// Visual style for HUD.
enum HUDStyle { case toast, banner, loading }

/// Semantics for color/haptics.
enum HUDLevel { case info, success, warning, error }

/// A single HUD presentation unit (queued).
struct HUDItem: Identifiable, Equatable {
    let id = UUID()
    var style: HUDStyle
    var level: HUDLevel
    var text: String
    var subtext: String?
    /// Auto-dismiss delay in seconds. `nil` means persistent (e.g. loading).
    var duration: TimeInterval?
}

/// Centralized HUD presenter with a simple FIFO queue.
/// - Isolation: `@MainActor` (safe for UI & UIKit).
@MainActor
final class HUDCenter: ObservableObject {

    // MARK: - Public state

    /// Currently presented HUD item (if any).
    @Published private(set) var current: HUDItem?

    // MARK: - Internals

    private var queue: [HUDItem] = []
    private var dismissTask: Task<Void, Never>?
    /// Soft cap to prevent accidental unbounded queue growth.
    private let maxQueuedItems = 32

    deinit {
        dismissTask?.cancel()
    }

    // MARK: - Show / Dismiss

    /// Enqueue a HUD item and present when possible.
    func show(_ item: HUDItem) {
        // Back-pressure: drop oldest if overflow
        if queue.count >= maxQueuedItems { _ = queue.removeFirst() }
        queue.append(item)
        pump()
        haptic(for: item.level)
        announceForA11y(item)
    }

    /// Dismiss the current HUD (if any) and present the next one in queue.
    func dismiss() {
        dismissTask?.cancel()
        dismissTask = nil
        current = nil
        pump()
    }

    /// Wrap an async operation: show loading → success toast or error toast automatically.
    @discardableResult
    func task<T>(
        loading text: String = "Working…",
        success ok: String? = nil,
        showsFailure: Bool = true,
        fail humanize: @Sendable (Error) -> String = { HUDCenter.humanizeError($0) },
        operation: @Sendable () async throws -> T
    ) async rethrows -> T {
        let loading = HUDItem(style: .loading, level: .info, text: text, duration: nil)
        show(loading)
        do {
            let value = try await operation()
            dismiss(id: loading.id)
            if let ok { self.success(ok) }
            return value
        } catch {
            dismiss(id: loading.id)
            if showsFailure { self.error(humanize(error)) }
            throw error
        }
    }

    /// Finish only this operation's loading item, including when it is still queued.
    private func dismiss(id: UUID) {
        queue.removeAll { $0.id == id }
        guard current?.id == id else { return }
        dismiss()
    }

    // MARK: - Shortcuts

    func toast(_ text: String, level: HUDLevel = .info, seconds: TimeInterval = 1.8) {
        show(.init(style: .toast, level: level, text: text, duration: seconds))
    }

    func success(_ text: String) { toast(text, level: .success) }

    func warning(_ text: String) { toast(text, level: .warning) }

    func error(_ text: String)   { toast(text, level: .error, seconds: 2.2) }

    func banner(_ text: String,
                sub: String? = nil,
                level: HUDLevel = .info,
                seconds: TimeInterval = 2.2) {
        show(.init(style: .banner, level: level, text: text, subtext: sub, duration: seconds))
    }

    // MARK: - Queue engine

    /// Present next item if idle; schedule auto-dismiss if needed.
    private func pump() {
        guard current == nil, !queue.isEmpty else { return }
        current = queue.removeFirst()

        guard let d = current?.duration, d > 0 else { return }

        // Cancel any previous timer (safety)
        dismissTask?.cancel()
        dismissTask = Task { [weak self] in
            // Sleep is cancellation-cooperative
            try? await Task.sleep(nanoseconds: UInt64(d * 1_000_000_000))
            // If still active and not cancelled, dismiss on main actor
            guard !Task.isCancelled else { return }
            self?.dismiss()
        }
    }

    // MARK: - Haptics & Accessibility

    private func haptic(for level: HUDLevel) {
        #if DEBUG
        // 开发期可关闭或更换为轻触感，避免频繁震动影响体验
        #endif
        switch level {
        case .success:
            UINotificationFeedbackGenerator().notificationOccurred(.success)
        case .error:
            UINotificationFeedbackGenerator().notificationOccurred(.error)
        case .warning:
            UINotificationFeedbackGenerator().notificationOccurred(.warning)
        case .info:
            UIImpactFeedbackGenerator(style: .light).impactOccurred()
        }
    }

    private func announceForA11y(_ item: HUDItem) {
        UIAccessibility.post(notification: .announcement, argument: item.text)
    }

    // MARK: - Error → Human readable

    /// Map common networking/server errors into short, user-friendly messages.
    nonisolated static func humanizeError(_ error: Error) -> String {
        if let api = error as? APIError {
            switch api {
            case .http(let status, let data):
                if let msg = parseKnownErrorBody(data) { return msg }
                return "HTTP \(status)"
            case .network(let urlError):
                return humanizeURLError(urlError)
            case .decoding:
                return "Bad server response."
            case .unknown(let e):
                return (e as NSError).localizedDescription
            }
        }

        if let urlErr = error as? URLError { return humanizeURLError(urlErr) }

        return (error as NSError).localizedDescription
    }

    private nonisolated static func humanizeURLError(_ urlErr: URLError) -> String {
        switch urlErr.code {
        case .notConnectedToInternet: return "No internet connection."
        case .timedOut:               return "Request timed out."
        case .cannotFindHost, .cannotConnectToHost: return "Cannot reach server."
        case .badURL:                 return "Bad request."
        case .networkConnectionLost:  return "Network connection lost."
        default:                      return urlErr.localizedDescription
        }
    }

    /// Try to decode a known `{ ok:false, error:{ code, message } }` envelope.
    private nonisolated static func parseKnownErrorBody(_ data: Data) -> String? {
        struct Resp: Decodable {
            struct Err: Decodable { let code: String; let message: String }
            let ok: Bool
            let error: Err?
        }
        let dec = JSONDecoder()
        dec.keyDecodingStrategy  = .convertFromSnakeCase
        dec.dateDecodingStrategy = .iso8601

        guard let r = try? dec.decode(Resp.self, from: data),
              r.ok == false, let e = r.error
        else { return nil }
        return e.message
    }
}

// === Back-compat helper names (proxy to new API) ===
extension HUDCenter {
    func showLoading(_ text: String = "Loading…") {
        show(.init(style: .loading, level: .info, text: text, duration: nil))
    }
    func showSuccess(_ text: String, duration: TimeInterval = 1.6) {
        toast(text, level: .success, seconds: duration)
    }
    func showError(_ text: String, duration: TimeInterval = 2.2) {
        toast(text, level: .error, seconds: duration)
    }
}
