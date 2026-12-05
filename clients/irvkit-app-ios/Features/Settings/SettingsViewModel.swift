internal import Combine
import Foundation

@MainActor
final class SettingsViewModel: ObservableObject {
    @Published var oldPassword = ""
    @Published var newPassword = ""
    @Published var confirmNewPassword = ""   // 绑定自界面
    @Published var info: String? = nil
    @Published var error: String? = nil

    @Published var isWorking = false
    @Published var errorMsg: String?
    @Published var showDeleteConfirm = false

    private let service: SettingsService
    private let session: AppSession
    private let auth: AuthService

    init(service: SettingsService, session: AppSession, auth: AuthService) {
        self.service = service
        self.session = session
        self.auth = auth
    }

    func changePassword() async {
        // 本地防呆
        guard !oldPassword.isEmpty else { error = "Current password required."; return }
        guard newPassword.count >= 8 else { error = "Password must be at least 8 characters."; return }
        guard newPassword == confirmNewPassword else {
            error = "Passwords do not match."
            return
        }

        isWorking = true
        defer { isWorking = false }

        do {
            try await service.changePassword(old: oldPassword,
                                             new: newPassword) // ✅ 传 confirm
            info = "Password changed."
            error = nil
            oldPassword = ""; newPassword = ""; confirmNewPassword = ""
        } catch {
            self.error = error.localizedDescription.isEmpty ? "Change failed." : error.localizedDescription
        }
    }

    @MainActor
    func logout() async {
        isWorking = true
        errorMsg = nil
        do { try await auth.logout() } catch {
            errorMsg = error.localizedDescription
        }
        isWorking = false
    }

    @MainActor
    func deleteAccount() async {
        isWorking = true
        errorMsg = nil
        do { try await auth.deleteAccount() } catch {
            errorMsg = error.localizedDescription
        }
        isWorking = false
    }
}
