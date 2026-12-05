// DesignSystem/Theme.swift (neutral, simple)
import SwiftUI

struct AppTheme {
    static let radius: CGFloat = 14
}

struct Card<Content: View>: View {
    let content: () -> Content
    init(@ViewBuilder _ content: @escaping () -> Content) {
        self.content = content
    }
    var body: some View {
        VStack(alignment: .leading, spacing: 12) { content() }
            .padding(16)
            .background(.thinMaterial)
            .clipShape(RoundedRectangle(cornerRadius: AppTheme.radius))
            .shadow(radius: 1)
    }
}
