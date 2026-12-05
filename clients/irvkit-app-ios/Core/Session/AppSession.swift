import Foundation
internal import Combine

/// App-wide authentication/session state.
/// - Isolation: `@MainActor` so UI updates and token mutations are serialized on the main thread.
/// - Persistence: backs onto `KeychainTokenStore` as a single JSON blob (see store).
@MainActor
final class AppSession: ObservableObject {

    // MARK: - Published state (UI subscribes to these)

    /// Whether the user is currently authenticated.
    @Published var isAuthenticated: Bool = false

    /// Lightweight user profile for quick UI rendering.
    @Published var currentUser: UserSummary? = nil

    /// Current auth token pair. Exposed as read-only to the outside.
    @Published private(set) var tokens: AuthTokens? = nil

    /// Global avatar version; bump to force image reloads across the app.
    @Published private(set) var avatarVersion: Int = 0

    // MARK: - Dependencies

    private let store: KeychainTokenStore

    // MARK: - Event bus

    /// Lightweight in-process event bus for cross-feature notifications.
    enum Event {
        case avatarUpdated
        case signedOut
        case accountDeleted
    }

    /// Consumers can `events.sink` to react to one-off events.
    let events = PassthroughSubject<Event, Never>()

    // MARK: - Init

    init(store: KeychainTokenStore) {
        self.store = store
        // Attempt to restore persisted tokens on launch.
        if let saved = store.load() {
            apply(tokens: saved, persist: false) // tokens 已来自持久层，无需重复写回
            log("Restored tokens from Keychain")
        }
    }

    // MARK: - Public API

    /// Bump when avatar is uploaded/removed to force UI reload (e.g., cache-busting).
    func bumpAvatarVersion() {
        avatarVersion &+= 1   // wrapping add is OK here
        events.send(.avatarUpdated)
    }

    /// Update tokens after sign-in/refresh. Passing `nil` clears the session.
    func updateTokens(_ newTokens: AuthTokens?) {
        apply(tokens: newTokens, persist: true)
    }

    /// Clear session state and notify listeners.
    func signOut() {
        apply(tokens: nil, persist: true)
        currentUser = nil
        events.send(.signedOut)
        log("Signed out")
    }

    /// Hook for hard-delete account flows.
    func afterAccountDeleted() {
        currentUser = nil
        apply(tokens: nil, persist: true)
        events.send(.accountDeleted)
        log("Account deleted → session cleared")
    }

    // MARK: - Closures exposed to APIClient

    /// `APIClient` token provider — safe to call from any context.
    func tokenProvider() async -> AuthTokens? { tokens }

    /// `APIClient` token saver — called after refresh.
    func tokenSaver(_ t: AuthTokens?) async { updateTokens(t) }

    // MARK: - Private

    /// Single place to mutate `tokens` + `isAuthenticated` and optionally persist.
    private func apply(tokens newValue: AuthTokens?, persist: Bool) {
        // Avoid needless writes if value did not change.
        let old = self.tokens
        self.tokens = newValue
        isAuthenticated = (newValue != nil)

        guard persist, old != newValue else { return }

        if let t = newValue {
            do {
                try store.save(t)
                log("Tokens saved")
            } catch {
                // 持久化失败不影响内存态，但方便调试时发现
                log("Failed to save tokens: \(error)")
            }
        } else {
            store.delete()
            log("Tokens deleted")
        }
    }

    @inline(__always)
    private func log(_ s: String) {
        #if DEBUG
        print("AppSession:", s)
        #endif
    }
}
