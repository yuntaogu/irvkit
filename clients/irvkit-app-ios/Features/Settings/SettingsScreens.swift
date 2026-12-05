//
//  SettingsScreens.swift
//  Irvkit
//
//  Created by gyt on 10/3/25.
//

import SwiftUI

struct ProfileSettingsView: View {
    var body: some View {
        Form { Text("Profile Settings") }
            .navigationTitle("Profile Settings")
    }
}

struct ChangePasswordView: View {
    // 需要从环境里拿 DI 容器
    @Environment(\._services) private var di
    // 由本 View 持有 VM（避免重绘时被重建）
    @StateObject private var vm: SettingsViewModel

    // 用 DI 创建 VM，并注入到 StateObject
    init(di: ServiceContainer) {
        _vm = StateObject(wrappedValue: di.makeSettingsVM())
    }

    var body: some View {
        SettingsView(vm: vm)
            .navigationTitle("Change Password")
    }
}

struct EditBioView: View {
    @State private var bio = ""
    var body: some View {
        Form { TextField("Bio", text: $bio, axis: .vertical) }
            .navigationTitle("Edit Bio")
    }
}


struct DeleteAccountView: View {
    @Environment(\._services) private var di
    @EnvironmentObject private var session: AppSession
    @Environment(\.dismiss) private var dismiss

    @State private var typed = ""
    @State private var acknowledged = false
    @State private var isWorking = false
    @State private var errorMsg: String?
    @State private var successMsg: String?

    // 输入始终转为大写，匹配网页“输入 DELETE”
    private var typedUpperBinding: Binding<String> {
        Binding(
            get: { typed },
            set: { typed = $0.uppercased() }
        )
    }
    private var canSubmit: Bool {
        typed.trimmingCharacters(in: .whitespacesAndNewlines) == "DELETE" && acknowledged
    }

    var body: some View {
        Form {
            // 危险提示（与网页一致）
            Section {
                VStack(alignment: .leading, spacing: 12) {
                    (Text("Deleting your account is ") + Text("permanent").bold() + Text(" and cannot be undone. Once you confirm:"))
                    bullet("Your profile, avatar, and bio will be permanently removed.")
                    bullet("All posts, likes, and comments will be deleted.")
                    bullet("You will lose access to any premium or saved content.")
                    bullet("You can register again later, but previous data cannot be recovered.")
                    Text("If you just want a break, consider signing out instead.")
                        .foregroundStyle(.secondary)
                        .font(.footnote)
                        .padding(.top, 6)
                }
                .padding(.vertical, 4)
            }

            // 输入 DELETE + 勾选确认（Step 2）
            Section {
                VStack(alignment: .leading, spacing: 12) {
                    Text("Type **DELETE** to confirm:")
                    TextField("DELETE", text: typedUpperBinding)
                        .disableAutocorrection(true)
                        .modifier(UppercaseInputModifier())
                }
                Toggle("I understand this action cannot be undone.", isOn: $acknowledged)
            }

            // 提交删除（Step 3）
            Section {
                Button(role: .destructive) {
                    Task { await performDelete() }
                } label: {
                    if isWorking { ProgressView() }
                    else { Text("Permanently delete my account") }
                }
                .disabled(!canSubmit || isWorking)
            }

            if let ok = successMsg {
                Section { Text(ok).foregroundStyle(.green) }
            }
            if let err = errorMsg {
                Section { Text(err).foregroundStyle(.red) }
            }
        }
        .navigationTitle("Delete your account")
    }

    // MARK: actions

    private func performDelete() async {
        errorMsg = nil
        successMsg = nil
        isWorking = true
        defer { isWorking = false }

        do {
            try await di.authService.deleteAccount(confirm: true)  // 发 {"confirm":true}

            successMsg = "Your account has been deleted. Redirecting…"

            // 给用户读提示，随后返回/退出（根视图应根据 session 切换到登录或 Home）
            try? await Task.sleep(nanoseconds: 900_000_000)
            dismiss()

        } catch let APIError.http(status, data) {
            errorMsg = "Failed (\(status)): " + (String(data: data, encoding: .utf8) ?? "")
        } catch {
            errorMsg = error.localizedDescription
        }
    }

    // MARK: helpers

    private func bullet(_ text: String) -> some View {
        HStack(alignment: .top, spacing: 8) { Text("•"); Text(text) }
    }
}

// 兼容 iOS14/15 的大写输入修饰器
private struct UppercaseInputModifier: ViewModifier {
    func body(content: Content) -> some View {
        if #available(iOS 15.0, *) { content.textInputAutocapitalization(.characters) }
        else { content.autocapitalization(.allCharacters) }
    }
}
