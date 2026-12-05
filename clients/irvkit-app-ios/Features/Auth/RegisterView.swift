//
//  RegisterView.swift
//  Irvkit
//
//  Created by gyt on 10/14/25.
//

import SwiftUI

// MARK: - Password Level Helpers
private enum PwdLevel: Int { case none = 0, veryWeak, weak, medium, strong, veryStrong }

private func pwdScore(_ s: String) -> PwdLevel {
    var n = 0
    if s.count >= 8 { n += 1 }
    if s.range(of: "[A-Z]", options: .regularExpression) != nil { n += 1 }
    if s.range(of: "[a-z]", options: .regularExpression) != nil { n += 1 }
    if s.range(of: "\\d", options: .regularExpression) != nil { n += 1 }
    if s.range(of: "[^A-Za-z0-9]", options: .regularExpression) != nil { n += 1 }
    return PwdLevel(rawValue: min(n, 5)) ?? .none
}

private struct StrengthBar: View {
    let level: PwdLevel
    private var pct: Double { [0, 0.2, 0.4, 0.6, 0.8, 1.0][min(max(level.rawValue, 0), 5)] }
    private var color: Color {
        switch level {
        case .none, .veryWeak: return .red
        case .weak:            return .orange
        case .medium:          return .yellow
        case .strong:          return .green
        case .veryStrong:      return .green.opacity(0.85)
        }
    }
    var body: some View {
        ZStack(alignment: .leading) {
            RoundedRectangle(cornerRadius: 999).fill(Color(.systemGray5))
            GeometryReader { g in
                RoundedRectangle(cornerRadius: 999)
                    .fill(color)
                    .frame(width: g.size.width * pct)
            }
        }
        .frame(height: 6)
        .accessibilityLabel("Password strength")
    }
}

// MARK: - Register View
struct RegisterView: View {
    @Environment(\._services) private var di
    @Environment(\.dismiss) private var dismiss

    @State private var email = ""
    @State private var pwd = ""
    @State private var pwd2 = ""
    @State private var agree = false

    @State private var isSubmitting = false
    @State private var formError: String?
    @State private var fieldEmailErr: String?
    @State private var fieldPwdErr: String?
    @State private var successMsg: String?

    // 统一的法务弹窗入口
    @State private var legalSheet: LegalSheet?
    enum LegalSheet: Identifiable { case terms, privacy
        var id: String { self == .terms ? "terms" : "privacy" }
    }

    private var lvl: PwdLevel { pwdScore(pwd) }
    private var matchOK: Bool { !pwd.isEmpty && pwd == pwd2 }
    private var emailOK: Bool {
        email.contains("@") && email.contains(".") && email.count <= 255
    }
    private var canSubmit: Bool {
        agree && emailOK && pwd.count >= 8 && matchOK && !isSubmitting
    }

    var body: some View {
        ScrollView {
            VStack(spacing: 24) {
                IrvkitLogo()
                    .scaleEffect(0.85)
                    .frame(height: 42)
                VStack(alignment: .leading, spacing: 20) {
                    VStack(alignment: .leading, spacing: 8) {
                        IrvkitAuthFieldLabel(title: "Email")
                        HStack(spacing: 11) {
                            Image(systemName: "envelope").foregroundStyle(IrvkitAuthStyle.muted).accessibilityHidden(true)
                            TextField("", text: $email)
                                .textInputAutocapitalization(.never)
                                .autocorrectionDisabled()
                                .keyboardType(.emailAddress)
                                .textContentType(.emailAddress)
                                .accessibilityLabel("Email")
                                .accessibilityIdentifier("register_email")
                        }
                        .modifier(IrvkitAuthInputShell())
                        if let error = fieldEmailErr { fieldError(error) }
                    }
                    VStack(alignment: .leading, spacing: 8) {
                        IrvkitAuthFieldLabel(title: "Password")
                        HStack(spacing: 11) {
                            Image(systemName: "lock").foregroundStyle(IrvkitAuthStyle.muted).accessibilityHidden(true)
                            SecureField("At least 8 characters", text: $pwd)
                                .textContentType(.newPassword)
                                .accessibilityLabel("Password")
                                .accessibilityIdentifier("register_password")
                        }
                        .modifier(IrvkitAuthInputShell())
                        Text("At least 8 characters.")
                            .font(.system(size: 12))
                            .foregroundStyle(IrvkitAuthStyle.muted)
                        if let error = fieldPwdErr { fieldError(error) }
                    }
                    VStack(alignment: .leading, spacing: 8) {
                        IrvkitAuthFieldLabel(title: "Confirm password")
                        HStack(spacing: 11) {
                            Image(systemName: "lock").foregroundStyle(IrvkitAuthStyle.muted).accessibilityHidden(true)
                            SecureField("Re-enter your password", text: $pwd2)
                                .textContentType(.newPassword)
                                .accessibilityLabel("Confirm password")
                                .accessibilityIdentifier("register_confirm_password")
                        }
                        .modifier(IrvkitAuthInputShell())
                        if !pwd2.isEmpty && !matchOK { fieldError("Passwords do not match") }
                    }
                    LegalAgreementRow(agree: $agree, legalSheet: $legalSheet)
                    Button {
                        Task { await submit() }
                    } label: {
                        HStack(spacing: 8) {
                            if isSubmitting { ProgressView().tint(.white) }
                            Text("Create account")
                        }
                    }
                    .buttonStyle(IrvkitAuthPrimaryButtonStyle())
                    .disabled(!canSubmit)
                    .accessibilityIdentifier("register_submit")
                    if let success = successMsg {
                        Text(success).font(.system(size: 13)).foregroundStyle(.green)
                    }
                    if let error = formError { fieldError(error) }
                }
                .modifier(IrvkitAuthCard())

                VStack(spacing: 10) {
                    Text("Other accounts")
                        .font(.system(size: 13))
                        .foregroundStyle(IrvkitAuthStyle.muted)
                        .padding(.bottom, 3)
                    OAuthButtons()
                }
            }
            .frame(maxWidth: 440)
            .padding(.horizontal, 24)
            .padding(.vertical, 24)
            .frame(maxWidth: .infinity)
        }
        .scrollDismissesKeyboard(.interactively)
        .background(IrvkitAuthStyle.background.ignoresSafeArea())
        .navigationTitle("Create account")
        .navigationBarTitleDisplayMode(.inline)
        .toolbarBackground(IrvkitAuthStyle.background, for: .navigationBar)
        .toolbarBackground(.visible, for: .navigationBar)
        .tint(IrvkitAuthStyle.slate)
        .preferredColorScheme(.light)
        .sheet(item: $legalSheet) { sheet in
            switch sheet {
            case .terms: TermsOfServiceView()
            case .privacy: PrivacyPolicyView()
            }
        }
    }

    private func fieldError(_ message: String) -> some View {
        Text(message).font(.system(size: 13)).foregroundStyle(.red)
    }

    // MARK: - Submit logic
    @MainActor
    private func submit() async {
        guard canSubmit else { return }
        isSubmitting = true
        defer { isSubmitting = false }   // 任何路径都能复位

        successMsg = nil
        formError = nil
        fieldEmailErr = nil
        fieldPwdErr = nil

        do {
            let msg = try await di.authService.register(email: email, password: pwd)
            successMsg = msg.isEmpty ? "Account created successfully." : msg

            // 结构化并发的延迟，不用 GCD
            try? await Task.sleep(nanoseconds: 1_000_000_000)
            dismiss()
        } catch {
            formError = error.localizedDescription
        }
    }
}

// MARK: - Legal Agreement row
private struct LegalAgreementRow: View {
    @Binding var agree: Bool
    @Binding var legalSheet: RegisterView.LegalSheet?

    var body: some View {
        HStack(alignment: .center, spacing: 10) {
            Button { agree.toggle() } label: {
                Image(systemName: agree ? "checkmark.square.fill" : "square")
                    .font(.system(size: 23))
                    .foregroundStyle(agree ? IrvkitAuthStyle.slate : IrvkitAuthStyle.muted)
                    .frame(minWidth: 28, minHeight: 44)
            }
            .buttonStyle(.plain)
            .accessibilityLabel("Agree to Terms and Privacy Policy")
            .accessibilityValue(agree ? "Agreed" : "Not agreed")
            .accessibilityIdentifier("register_agree")
            Text("I agree to the [Terms](irvkit-legal://terms) and [Privacy Policy](irvkit-legal://privacy).")
                .font(.system(size: 13))
                .foregroundStyle(IrvkitAuthStyle.muted)
                .lineSpacing(3)
                .fixedSize(horizontal: false, vertical: true)
                .environment(\.openURL, OpenURLAction { url in
                    switch url.host {
                    case "terms": legalSheet = .terms
                    case "privacy": legalSheet = .privacy
                    default: return .discarded
                    }
                    return .handled
                })
        }
    }
}

// MARK: - OAuth Buttons
private struct OAuthButtons: View {
    @Environment(\.openURL) private var openURL
    var body: some View {
        VStack(spacing: 12) {
            oauth("Continue with Google", icon: "globe", provider: "google")
            oauth("Continue with Apple",  icon: "applelogo", provider: "apple")
            oauth("Continue with GitHub", icon: "chevron.left.slash.chevron.right", provider: "github")
        }
    }

    private func oauth(_ title: String, icon: String, provider: String) -> some View {
        Button {
            if let url = URL(string: "/bff/oauth_begin.php?provider=\(provider)", relativeTo: API.base) {
                openURL(url)
            }
        } label: {
            HStack(spacing: 9) {
                Image(systemName: icon).frame(width: 18)
                Text(title).font(.system(size: 13, weight: .medium))
                Spacer(minLength: 4)
                Text("Coming soon")
                    .font(.system(size: 10, weight: .medium))
                    .padding(.horizontal, 6)
                    .padding(.vertical, 4)
                    .background(Color(red: 0.89, green: 0.91, blue: 0.94), in: RoundedRectangle(cornerRadius: 4))
            }
            .foregroundStyle(Color(red: 0.56, green: 0.61, blue: 0.68))
            .padding(.horizontal, 14)
            .frame(minHeight: 46)
            .background(Color(red: 0.93, green: 0.95, blue: 0.97), in: RoundedRectangle(cornerRadius: 10))
            .overlay(RoundedRectangle(cornerRadius: 10).stroke(IrvkitAuthStyle.line, lineWidth: 1))
        }
        .buttonStyle(.plain)
        .disabled(true)
        .accessibilityValue("Coming soon")
        .accessibilityIdentifier("register_provider_" + provider)
    }
}
