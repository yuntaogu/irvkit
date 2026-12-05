// Core/DI/ServiceContainer.swift
import Foundation

/// The single place that wires app-wide dependencies together (DI container).
/// Holds long-lived services and configures APIClient for token refresh.
final class ServiceContainer {

    // MARK: - Core dependencies (injected; do NOT create new instances here)
    let api: APIClient
    let tokenStore: KeychainTokenStore
    let session: AppSession

    // MARK: - Services (long-lived)
    /// Auth service used across the app (also set as the APIClient refresher).
    lazy var authService: AuthService = {
        AuthService(api: api, tokenStore: tokenStore, session: session)
    }()

    /// Example services — keep constructor signatures consistent.
    //    lazy var timelineService = TimelineService()
    lazy var settingsService = SettingsService()

    lazy var profileService: ProfileService = {
        ProfileService(api: api, tokenStore: tokenStore, session: session)
    }()

    // Social Posts
    lazy var postService: PostRepository = {
        PostService(session: session)  // 注入会话，发评论时读取 user_id
    }()

    // MARK: - Init
    init(
        api: APIClient = .shared,
        tokenStore: KeychainTokenStore,
        session: AppSession
    ) {
        self.api = api
        self.tokenStore = tokenStore
        self.session = session

        // Configure APIClient auth/refresh with a SINGLE authService instance.
        api.refresher = self.authService

        // Token plumbing consistent with @MainActor AppSession.
        api.tokenProvider = { [weak session] in
            await MainActor.run { session?.tokens }
        }
        api.tokenSaver = { [weak session] newTokens in
            await MainActor.run { session?.updateTokens(newTokens) }
        }

        // 刷新失败，防止界面冲突
        api.onFatalAuthFailure = { [weak session] in
            Task { @MainActor in
                session?.signOut()
            }
        }
    }

    // MARK: - ViewModel factories
    /// Keep ViewModels HUD-agnostic. The View can inject HUD via EnvironmentObject.
    func makeProfileVM() -> ProfileViewModel {
        ProfileViewModel(service: profileService, hud: HUDCenter())
    }

    func makeSettingsVM() -> SettingsViewModel {
        SettingsViewModel(
            service: settingsService,
            session: session,
            auth: authService
        )
    }
}
