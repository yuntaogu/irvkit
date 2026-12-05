// Features/Settings/SettingsView.swift
import SwiftUI

struct SettingsView: View {
    @EnvironmentObject var session: AppSession
    @StateObject var vm: SettingsViewModel
    @EnvironmentObject private var hud: HUDCenter        // ✅ 注入 HUD

    var body: some View {
        Form {
            // ===== Account =====
            Section("Account") {
                HStack {
                    Text("Status"); Spacer()
                    Text(session.isAuthenticated ? "Signed in" : "Signed out")
                        .foregroundStyle(.secondary)
                }
                if let u = session.currentUser {
                    HStack {
                        Text("User"); Spacer()
                        Text(u.handle).foregroundStyle(.secondary)
                    }
                }
                Button("Sign out") {
                    Task {
                        await hud.task(loading: "Signing out…", success: "Signed out") {
                            await signOut()
                        }
                    }
                }
                .tint(.red)
            }

            // ===== Security =====
            Section("Security") {
                SecureField("Current password", text: $vm.oldPassword)
                    .textContentType(.password)
                    .textInputAutocapitalization(.never)
                    .autocorrectionDisabled()

                SecureField("New password (min 8)", text: $vm.newPassword)
                    .textContentType(.newPassword)
                    .textInputAutocapitalization(.never)
                    .autocorrectionDisabled()

                SecureField("Confirm new password", text: $vm.confirmNewPassword)
                    .textContentType(.newPassword)
                    .textInputAutocapitalization(.never)
                    .autocorrectionDisabled()

                // 本地校验（轻提示，保留良好 UX）
                let bothFilled = !vm.newPassword.isEmpty && !vm.confirmNewPassword.isEmpty
                let equal      = vm.newPassword == vm.confirmNewPassword
                let longEnough = vm.newPassword.count >= 8

                if bothFilled && !equal {
                    Text("New passwords do not match.").foregroundStyle(.red)
                } else if !vm.newPassword.isEmpty && !longEnough {
                    Text("Password must be at least 8 characters.")
                        .foregroundStyle(.secondary)
                }

                Button("Change password") {
                    Task {
                        do {
                            try await hud.task(loading: "Changing password…", success: "Password updated") {
                                // 实际提交
                                await vm.changePassword()

                                // 如果 VM 写入了错误，就用 HUD 友好提示，并通过抛错阻止 success 弹出
                                if let raw = await vm.error, !raw.isEmpty {
                                    let msg = raw.lowercased().contains("invalid credentials")
                                        ? "Current password is incorrect."
                                        : raw
                                    await hud.error(msg)         // async: 需要 await
                                    throw HUDSoftError()         // 抛一个“软错误”来取消 success
                                }
                            }
                        } catch {
                            // 这里通常吞掉 HUDSoftError 即可；其他错误按需处理
                            // print("changePassword HUD flow ended with: \(error)")
                        }
                    }
                }
                .disabled(!( !vm.oldPassword.isEmpty && longEnough && equal ))

                // 不再展示行内信息/错误，避免像截图那样把 JSON 打在界面上
                // if let info = vm.info  { Text(info).foregroundStyle(.green) }
                // if let err  = vm.error { Text(err).foregroundStyle(.red) }
            }

            // ===== Danger zone =====
            Section("Danger zone") {
                NavigationLink {
                    DeleteAccountView()
                } label: {
                    Text("Delete account").foregroundStyle(.red)
                }
            }
        }
        .navigationTitle(L.settings)
        // 输入变化时清除旧消息（避免 HUD 之外残留逻辑影响判断）
        .onChange(of: vm.oldPassword)        { _ in vm.error = nil; vm.info = nil }
        .onChange(of: vm.newPassword)        { _ in vm.error = nil; vm.info = nil }
        .onChange(of: vm.confirmNewPassword) { _ in vm.error = nil; vm.info = nil }
    }

    private func signOut() async { session.signOut() }
}

/// 一个空的轻量错误类型，用于在 hud.task 内中断“成功提示”
private struct HUDSoftError: Error {}
