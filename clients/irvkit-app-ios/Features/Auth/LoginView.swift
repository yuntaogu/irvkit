import SwiftUI

struct LoginView: View {
    @ObservedObject var vm: SessionViewModel
    @EnvironmentObject private var hud: HUDCenter
    @Environment(\.openURL) private var openURL
    @State private var isSigningIn = false
    @State private var signInError: String?
    @State private var connectionHelp: LoginConnectionHelp?
    @FocusState private var focusedField: Field?
    private enum Field { case email, password }

    private let ink = Color(red: 32/255, green: 54/255, blue: 81/255)
    private let slate = Color(red: 73/255, green: 107/255, blue: 138/255)
    private let muted = Color(red: 107/255, green: 126/255, blue: 150/255)
    private let line = Color(red: 223/255, green: 232/255, blue: 243/255)

    var body: some View {
        GeometryReader { geometry in
            ScrollView {
                VStack(spacing: 30) {
                    IrvkitLogo()
                        .accessibilityIdentifier("login_title")

                    VStack(alignment: .leading, spacing: 23) {
                        VStack(alignment: .leading, spacing: 8) {
                            fieldLabel("Email")
                            HStack(spacing: 11) {
                                Image(systemName: "person").foregroundStyle(muted).accessibilityHidden(true)
                                TextField("", text: $vm.email)
                                    .textInputAutocapitalization(.never)
                                    .autocorrectionDisabled()
                                    .keyboardType(.emailAddress)
                                    .textContentType(.username)
                                    .focused($focusedField, equals: .email)
                                    .submitLabel(.next)
                                    .onSubmit { focusedField = .password }
                                    .accessibilityLabel("Email")
                                    .accessibilityIdentifier("login_email")
                            }
                            .modifier(IrvkitAuthInputShell())
                        }
                        VStack(alignment: .leading, spacing: 8) {
                            fieldLabel("Password")
                            HStack(spacing: 11) {
                                Image(systemName: "lock").foregroundStyle(muted).accessibilityHidden(true)
                                SecureField("Enter your password", text: $vm.password)
                                    .textContentType(.password)
                                    .focused($focusedField, equals: .password)
                                    .submitLabel(.go)
                                    .onSubmit { signIn() }
                                    .accessibilityLabel("Password")
                                    .accessibilityIdentifier("login_password")
                            }
                            .modifier(IrvkitAuthInputShell())
                        }
                        Button(action: signIn) {
                            Text("Sign in")
                                .font(.system(size: 17, weight: .semibold))
                                .frame(maxWidth: .infinity, minHeight: 50)
                                .foregroundStyle(.white)
                                .background(slate, in: RoundedRectangle(cornerRadius: 10))
                        }
                        .buttonStyle(.plain)
                        .opacity(isSigningIn || vm.email.isEmpty || vm.password.isEmpty ? 0.55 : 1)
                        .disabled(isSigningIn || vm.email.isEmpty || vm.password.isEmpty)
                        .accessibilityIdentifier("login_button")

                        if let signInError {
                            VStack(alignment: .leading, spacing: 10) {
                                Label(signInError, systemImage: "exclamationmark.circle")
                                    .font(.system(size: 14, weight: .medium))
                                    .foregroundStyle(Color(red: 0.66, green: 0.22, blue: 0.30))
                                    .accessibilityIdentifier("login_error")
                                if let connectionHelp {
                                    Text(connectionHelp.suggestion)
                                        .font(.system(size: 13))
                                        .foregroundStyle(muted)
                                    Button("Open Settings") {
                                        if let url = URL(string: UIApplication.openSettingsURLString) { openURL(url) }
                                    }
                                    .font(.system(size: 14, weight: .semibold))
                                    .accessibilityIdentifier("login_open_settings")
                                    #if DEBUG
                                    DisclosureGroup("Connection details") {
                                        Text(AppConfig.baseURL.absoluteString)
                                            .font(.system(size: 12, design: .monospaced))
                                            .textSelection(.enabled)
                                            .padding(.top, 6)
                                    }
                                    .font(.system(size: 12))
                                    #endif
                                }
                            }
                            .padding(14)
                            .frame(maxWidth: .infinity, alignment: .leading)
                            .background(Color(red: 0.99, green: 0.95, blue: 0.96), in: RoundedRectangle(cornerRadius: 10))
                        }
                        HStack {
                            NavigationLink("Forgot password?") { ForgotPasswordView() }
                                .accessibilityIdentifier("login_forgot")
                            Spacer(minLength: 12)
                            NavigationLink("Create account") { RegisterView() }
                                .accessibilityIdentifier("login_create")
                        }
                        .font(.system(size: 14))
                    }
                    .padding(26)
                    .background(.white, in: RoundedRectangle(cornerRadius: 16))
                    .overlay(RoundedRectangle(cornerRadius: 16).stroke(line, lineWidth: 1))
                    .shadow(color: ink.opacity(0.025), radius: 18, y: 7)
                }
                .frame(maxWidth: 440)
                .padding(.horizontal, 24)
                .padding(.vertical, 36)
                .frame(maxWidth: .infinity, minHeight: geometry.size.height)
            }
            .scrollDismissesKeyboard(.interactively)
            .background(Color(red: 245/255, green: 248/255, blue: 252/255).ignoresSafeArea())
        }
        .tint(slate)
        .preferredColorScheme(.light)
    }

    private func fieldLabel(_ text: String) -> some View {
        Text(text).font(.system(size: 14, weight: .medium)).foregroundStyle(ink)
    }

    private func signIn() {
        guard !isSigningIn, !vm.email.isEmpty, !vm.password.isEmpty else { return }
        isSigningIn = true
        signInError = nil
        connectionHelp = nil
        focusedField = nil
        Task { @MainActor in
            defer { isSigningIn = false }
            do {
                // Loading stays in the HUD; the persistent error panel is the single failure presentation.
                try await hud.task(loading: "Signing in…", success: nil, showsFailure: false) {
                    try await vm.signInThrowing()
                }
            } catch {
                connectionHelp = LoginConnectionHelp.guidance(for: error, server: AppConfig.baseURL)
                signInError = connectionHelp?.message ?? HUDCenter.humanizeError(error)
                #if DEBUG
                print("Login failed:", error.localizedDescription)
                #endif
            }
        }
    }
}

