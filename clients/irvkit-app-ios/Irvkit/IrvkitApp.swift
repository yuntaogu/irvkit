// IrvkitApp.swift (Composition root)
import SwiftUI

@main
struct IrvkitApp: App {
    // 用同一套 tokenStore + session 构造 DI，避免出现第二份 session
    @StateObject private var session: AppSession
    @State private var di: ServiceContainer
    @StateObject private var hud = HUDCenter()

    init() {
        let store = KeychainTokenStore()
        let sess  = AppSession(store: store)
        _session  = StateObject(wrappedValue: sess)
        _di       = State(initialValue: ServiceContainer(tokenStore: store, session: sess))
    }

    var body: some Scene {
        WindowGroup {
            RootView()
                .environmentObject(session)     // 全局只注入这一份 session
                .environment(\._services, di)   // 注入同一份 DI（内部引用的也是这份 session）
                .onAppear { [weak session] in
                    // 统一设置 APIClient 的 token 获取/保存（与项目签名一致：async 闭包）
                    APIClient.shared.tokenProvider = { [weak session] in
                        await session?.tokenProvider()
                    }
                    APIClient.shared.tokenSaver = { [weak session] newTokens in
                        await session?.tokenSaver(newTokens)
                    }

                    // ✅ 刷新失败时，立刻触发登出（UI 自动回到登录）
                    APIClient.shared.onFatalAuthFailure = { [weak session] in
                           session?.signOut()
                    }

                    // ✅ 注入 refresher（AuthService 需实现 TokenRefreshing）
                    APIClient.shared.refresher = di.authService
                }
                .environmentObject(hud)
                .overlay(alignment: .center) {
                    HUDView(center: hud)
                }
        }
    }
}

// MARK: - EnvironmentKey for DI
private struct ServicesKey: EnvironmentKey {
    // 有默认值即可，但实际运行时我们总是通过 .environment(\._services, di) 注入
    static let defaultValue: ServiceContainer = ServiceContainer(
        tokenStore: KeychainTokenStore(),
        session: AppSession(store: KeychainTokenStore())
    )
}

extension EnvironmentValues {
    var _services: ServiceContainer {
        get { self[ServicesKey.self] }
        set { self[ServicesKey.self] = newValue }
    }
}

// MARK: - Root decides: Login or App Shell
struct RootView: View {
    @EnvironmentObject var session: AppSession
    @Environment(\._services) var di

    var body: some View {
        Group {
            if session.isAuthenticated {
                NovaAppShell()  // 新外壳（极简底部菜单 + NavigationStack）
            } else {
                NavigationStack {
                    LoginScreenContainer(makeVM: {SessionViewModel(auth: di.authService, session: session)})
                }
            }
        }
        // 登录态切换时强制重建根视图，更稳（防止壳有 overlay/sheet 残留）
        // .id(_:)在swiftui是一个强制让视图“重新创建”的标识符
        .id(session.isAuthenticated)    // 当 isAuthenticated 改变时，强制整个 RootView 重新创建。
        .animation(.easeInOut, value: session.isAuthenticated)
        .transition(.opacity)
        .onAppear {
            // 配置刷新器， 当token过期时，apiclient可以自动通过它刷新
            APIClient.shared.refresher = di.authService
        }
        .onChange(of: session.isAuthenticated) { authed in
            print("RootView sees isAuthenticated =", authed)
        }
    }
}

// MARK: - Login container (builds VM safely without exposing DI type)
private struct LoginScreenContainer: View {
    let makeVM: () -> SessionViewModel
    @StateObject private var vm: SessionViewModel

    init(makeVM: @escaping () -> SessionViewModel) {
        self.makeVM = makeVM
        _vm = StateObject(wrappedValue: makeVM())
    }
    
    var body: some View {
        LoginView(vm: vm)
    }
}
