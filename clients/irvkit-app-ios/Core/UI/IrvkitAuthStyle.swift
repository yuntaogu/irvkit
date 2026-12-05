import SwiftUI

/// Shared authentication presentation, matching the website's slate/light palette.
enum IrvkitAuthStyle {
    static let background = Color(red: 245/255, green: 248/255, blue: 252/255)
    static let ink = Color(red: 32/255, green: 54/255, blue: 81/255)
    static let slate = Color(red: 73/255, green: 107/255, blue: 138/255)
    static let muted = Color(red: 107/255, green: 126/255, blue: 150/255)
    static let line = Color(red: 223/255, green: 232/255, blue: 243/255)
}
struct IrvkitAuthInputShell: ViewModifier {
    func body(content: Content) -> some View {
        content
            .font(.system(size: 16))
            .foregroundStyle(IrvkitAuthStyle.ink)
            .padding(.horizontal, 14)
            .frame(minHeight: 50)
            .background(.white, in: RoundedRectangle(cornerRadius: 10))
            .overlay(RoundedRectangle(cornerRadius: 10).stroke(Color(red: 213/255, green: 223/255, blue: 235/255), lineWidth: 1))
    }
}
struct IrvkitAuthCard: ViewModifier {
    func body(content: Content) -> some View {
        content
            .padding(26)
            .background(.white, in: RoundedRectangle(cornerRadius: 16))
            .overlay(RoundedRectangle(cornerRadius: 16).stroke(IrvkitAuthStyle.line, lineWidth: 1))
            .shadow(color: IrvkitAuthStyle.ink.opacity(0.025), radius: 18, y: 7)
    }
}
struct IrvkitAuthPrimaryButtonStyle: ButtonStyle {
    @Environment(\.isEnabled) private var enabled
    func makeBody(configuration: Configuration) -> some View {
        configuration.label
            .font(.system(size: 17, weight: .semibold))
            .frame(maxWidth: .infinity, minHeight: 50)
            .foregroundStyle(.white)
            .background(IrvkitAuthStyle.slate, in: RoundedRectangle(cornerRadius: 10))
            .opacity(enabled ? (configuration.isPressed ? 0.85 : 1) : 0.45)
    }
}
struct IrvkitAuthFieldLabel: View {
    let title: String
    var body: some View {
        Text(title).font(.system(size: 14, weight: .medium)).foregroundStyle(IrvkitAuthStyle.ink)
    }
}
