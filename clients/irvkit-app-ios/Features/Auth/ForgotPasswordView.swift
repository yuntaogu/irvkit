//
//  ForgotPasswordView.swift
//  Irvkit
//
//  Created by gyt on 10/14/25.
//

// Features/Auth/ForgotPasswordView.swift
import SwiftUI

struct ForgotPasswordView: View {
    @Environment(\._services) private var di

    @State private var email = ""
    @State private var isSending = false
    @State private var info: String?
    @State private var error: String?

    private var emailOK: Bool {
        email.contains("@") && email.contains(".") && email.count >= 5
    }

    var body: some View {
        GeometryReader { geometry in
            ScrollView {
                VStack(spacing: 28) {
                    IrvkitLogo()
                        .scaleEffect(0.85)
                        .frame(height: 42)
                    VStack(alignment: .leading, spacing: 22) {
                        Text("Enter your email to request a reset link.")
                            .font(.system(size: 15))
                            .foregroundStyle(IrvkitAuthStyle.muted)
                            .fixedSize(horizontal: false, vertical: true)
                        VStack(alignment: .leading, spacing: 8) {
                            IrvkitAuthFieldLabel(title: "Email")
                            HStack(spacing: 11) {
                                Image(systemName: "envelope").foregroundStyle(IrvkitAuthStyle.muted).accessibilityHidden(true)
                                TextField("", text: $email)
                                    .textInputAutocapitalization(.never)
                                    .autocorrectionDisabled()
                                    .keyboardType(.emailAddress)
                                    .textContentType(.username)
                                    .accessibilityLabel("Email")
                                    .accessibilityIdentifier("reset_email")
                            }
                            .modifier(IrvkitAuthInputShell())
                        }
                        Button {
                            Task { await send() }
                        } label: {
                            HStack(spacing: 8) {
                                if isSending { ProgressView().tint(.white) }
                                Text("Send reset link")
                            }
                        }
                        .buttonStyle(IrvkitAuthPrimaryButtonStyle())
                        .disabled(!emailOK || isSending)
                        .accessibilityIdentifier("reset_submit")
                        if let message = info {
                            Text(message).font(.system(size: 13)).foregroundStyle(.green)
                        }
                        if let message = error {
                            Text(message).font(.system(size: 13)).foregroundStyle(.red)
                        }
                    }
                    .modifier(IrvkitAuthCard())
                }
                .frame(maxWidth: 440)
                .padding(.horizontal, 24)
                .padding(.vertical, 30)
                .frame(maxWidth: .infinity, minHeight: geometry.size.height)
            }
            .scrollDismissesKeyboard(.interactively)
            .background(IrvkitAuthStyle.background.ignoresSafeArea())
        }
        .navigationTitle("Forgot password")
        .navigationBarTitleDisplayMode(.inline)
        .toolbarBackground(IrvkitAuthStyle.background, for: .navigationBar)
        .toolbarBackground(.visible, for: .navigationBar)
        .tint(IrvkitAuthStyle.slate)
        .preferredColorScheme(.light)
    }

    @MainActor
    private func send() async {
        guard emailOK else { return }
        isSending = true
        info = nil
        error = nil

        do {
            try await di.authService.requestPasswordReset(email: email)
            info = "If an account exists for \(email), we’ve sent a reset link."
        } catch {
            self.error =
                (error as? LocalizedError)?.errorDescription
                ?? error.localizedDescription
        }

        isSending = false
    }
}
