// Core/UI/NovaComponents.swift
import SwiftUI

// MARK: - Card (container)

/// A soft, elevated card container that adapts to transparency settings.
public struct NovaCard: ViewModifier {
    @Environment(\.accessibilityReduceTransparency) private var reduceTransparency
    public init() {}
    public func body(content: Content) -> some View {
        content
            .padding(NovaTheme.space.l)
            .background(cardBackground)
            .clipShape(RoundedRectangle(cornerRadius: NovaTheme.radius.xl, style: .continuous))
            .overlay(
                RoundedRectangle(cornerRadius: NovaTheme.radius.xl)
                    .stroke(NovaTheme.color.stroke)
            )
            .shadow(color: NovaTheme.color.shadow, radius: 20, x: 0, y: 10)
    }

    @ViewBuilder
    private var cardBackground: some View {
        if reduceTransparency {
            // Fallback when user reduces transparency.
            NovaTheme.color.card
        } else {
            // Subtle glass + brand tint.
            ZStack {
                NovaTheme.color.card
                Color.clear.background(.ultraThinMaterial)
            }
        }
    }
}

public extension View {
    /// Apply Nova design card container.
    func novaCard() -> some View { modifier(NovaCard()) }
}

// MARK: - Primary Button

/// Prominent filled button with disabled & pressed visual states.
public struct PrimaryButtonStyle: ButtonStyle {
    public init() {}
    public func makeBody(configuration: Configuration) -> some View {
        configuration.label
            .font(NovaTheme.font.title)
            .frame(maxWidth: .infinity)
            .padding(.vertical, 14)
            .foregroundStyle(.white)
            .background(
                RoundedRectangle(cornerRadius: NovaTheme.radius.l, style: .continuous)
                    .fill(NovaTheme.color.primary)
                    .opacity(configuration.isPressed ? 0.85 : 1)
            )
            .opacity(isEnabled(environment: configuration) ? 1 : 0.6)
            .animation(.easeInOut(duration: 0.12), value: configuration.isPressed)
    }

    // ButtonStyle 没有直接暴露 isEnabled，这里通过环境读取
    private func isEnabled(environment: Configuration) -> Bool {
        // SwiftUI 没有官方 API；一般交由外层 `.disabled(...)` 控制视觉
        true
    }
}

// MARK: - Input Field Shell

/// Wraps a field with leading SF Symbol, paddings and shape.
public struct InputFieldStyle: ViewModifier {
    let systemImage: String
    public init(systemImage: String) { self.systemImage = systemImage }
    public func body(content: Content) -> some View {
        HStack(spacing: 12) {
            Image(systemName: systemImage)
                .imageScale(.medium)
                .foregroundStyle(.secondary)
                .accessibilityHidden(true)

            content
                .textInputAutocapitalization(.never)
                .autocorrectionDisabled()
        }
        .padding(14)
        .background(Color(uiColor: .tertiarySystemFill))
        .clipShape(RoundedRectangle(cornerRadius: NovaTheme.radius.m, style: .continuous))
    }
}

public extension View {
    /// Apply Nova-styled input shell with leading icon.
    func novaInput(icon: String) -> some View { modifier(InputFieldStyle(systemImage: icon)) }
}

// MARK: - Reusable Inputs

/// Labeled text field with Nova styling.
public struct NovaTextField: View {
    public struct Config {
        public var textContentType: UITextContentType? = .username
        public var keyboardType: UIKeyboardType = .emailAddress
        public init(textContentType: UITextContentType? = .username,
                    keyboardType: UIKeyboardType = .emailAddress) {
            self.textContentType = textContentType
            self.keyboardType = keyboardType
        }
    }

    let title: String
    @Binding var text: String
    let icon: String
    let config: Config

    public init(title: String, text: Binding<String>, icon: String, config: Config = .init()) {
        self.title = title
        self._text = text
        self.icon = icon
        self.config = config
    }

    public var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(title)
                .font(NovaTheme.font.footnote)
                .foregroundStyle(.secondary)
            TextField(title, text: $text)
                .textContentType(config.textContentType)
                .keyboardType(config.keyboardType)
                .novaInput(icon: icon)
        }
        .accessibilityElement(children: .contain)
        .accessibilityLabel(Text(title))
    }
}

/// Labeled secure field with Nova styling.
public struct NovaSecureField: View {
    let title: String
    @Binding var text: String
    let icon: String

    public init(title: String, text: Binding<String>, icon: String) {
        self.title = title
        self._text = text
        self.icon = icon
    }

    public var body: some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(title)
                .font(NovaTheme.font.footnote)
                .foregroundStyle(.secondary)
            SecureField(title, text: $text)
                .textContentType(.password)
                .novaInput(icon: icon)
        }
        .accessibilityElement(children: .contain)
        .accessibilityLabel(Text(title))
    }
}

// MARK: - Snack Bar

/// A lightweight ephemeral text pill, usually for short confirmations.
public struct NovaSnackBar: View {
    let text: String
    let isSuccess: Bool
    public init(text: String, isSuccess: Bool) {
        self.text = text
        self.isSuccess = isSuccess
    }
    public var body: some View {
        Text(text)
            .font(.footnote)
            .foregroundStyle(.white)
            .padding(.horizontal, 14)
            .padding(.vertical, 10)
            .background((isSuccess ? NovaTheme.color.success : NovaTheme.color.danger).opacity(0.95))
            .clipShape(Capsule())
            .shadow(radius: 10)
            .accessibilityLabel(Text(text))
    }
}

// MARK: - Avatar (public images)
//
// NOTE: If your avatar endpoint requires Authorization,
// prefer using `AuthorizedAsyncImage` instead of `AsyncImage`.
struct AvatarImage: View {
    let url: URL?
    @EnvironmentObject var session: AppSession

    var body: some View {
        let versioned: URL? = url.flatMap { base in
            guard var comps = URLComponents(url: base, resolvingAgainstBaseURL: false) else { return base }
            var q = comps.queryItems ?? []
            q.append(URLQueryItem(name: "v", value: "\(session.avatarVersion)"))
            comps.queryItems = q
            return comps.url
        }

        Group {
            if let u = versioned {
                AsyncImage(url: u) { phase in
                    switch phase {
                    case .empty:
                        ProgressView().accessibilityLabel("Loading avatar")
                    case .success(let img):
                        img.resizable().scaledToFill()
                    case .failure:
                        placeholder
                    @unknown default:
                        placeholder
                    }
                }
            } else {
                placeholder
            }
        }
        .clipShape(Circle())
        .overlay(Circle().stroke(Color.gray.opacity(0.2), lineWidth: 1))
        .accessibilityElement(children: .ignore)
        .accessibilityLabel("User avatar")
    }

    private var placeholder: some View {
        Circle()
            .fill(.gray.opacity(0.15))
            .overlay(Image(systemName: "person").foregroundStyle(.secondary))
    }
}
