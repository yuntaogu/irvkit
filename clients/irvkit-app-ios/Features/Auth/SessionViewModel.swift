// Features/Auth/SessionViewModel.swift
internal import Combine
import Foundation

// ObservableOjbect 可被 SwiftUI 订阅的对象。其 @Published 属性变化会触发使用它的 View 自动刷新。
@MainActor
final class SessionViewModel: ObservableObject {
    // 输入
    @Published var email = ""
    @Published var password = ""

    // UI 状态
    @Published private(set) var loading = false         // private(set)使该变量在外部可访问，但是不能改。如果privage，就是不能被访问了。
    @Published private(set) var error: String?          // <- 绑定到界面

    private let auth: AuthService
    private let session: AppSession

    init(auth: AuthService, session: AppSession) {
        self.auth = auth
        self.session = session
    }

    @MainActor      // 单独强调此函数必须在主线程上运行，可以很好地强化边界
    func signIn() async {       // async 表示异步函数
        loading = true          // 在主线程设置UI状态
        error = nil
        
        do {
            try await finishLogin()
        } catch {
            // 把“人话”错误放到 UI
            self.error = HUDCenter.humanizeError(error)
        }
        loading = false
    }

    /// 如果想交给 View 用 HUD 来显示错误，而不是内联文字：
    func signInThrowing() async throws {
        do {
            try await finishLogin()
        } catch {
            throw error
        }
    }
    
    private func finishLogin(isAuthenticated: Bool = true) async throws {
        let (tokens, user) = try await auth.signIn(email: self.email, password: self.password)
        session.updateTokens(tokens)
        session.currentUser = user
        session.isAuthenticated = isAuthenticated
    }
}
