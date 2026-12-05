import SwiftUI

/// 统一头像：有 URL 用远程图；否则按首字符(A-Z/0-9)映射 36 色并显示首字母。
struct AvatarView: View {
    let url: URL?
    let displayName: String?
    /// 用来决定颜色与首字母的稳定键 —— 建议传 `handle`（不带@），若没有就传用户名
    let key: String
    let size: CGFloat

    var body: some View {
        Group {
            if let url {
                AuthorizedAsyncImage(url: url) {
                    placeholder
                } failure: { _ in
                    fallback
                }
                .frame(width: size, height: size)
                .clipShape(Circle())
            } else {
                fallback
            }
        }
        .accessibilityLabel(Text(accessibilityLabel))
    }

    private var accessibilityLabel: String {
        let n = displayName?.isEmpty == false ? displayName! : key
        return "Avatar of \(n)"
    }

    // MARK: - Fallback (letter + stable color)

    private var fallback: some View {
        let letter = AvatarPalette.initial(from: displayName, fallbackKey: key)
        let color  = AvatarPalette.color(for: key)
        return ZStack {
            Circle().fill(color)
            Text(String(letter))
                .font(.system(size: size * 0.48, weight: .semibold, design: .rounded))
                .minimumScaleFactor(0.5)
                .foregroundColor(.white)
        }
        .frame(width: size, height: size)
    }

    private var placeholder: some View {
        Circle()
            .fill(Color(.secondarySystemBackground))
            .overlay(
                Image(systemName: "person.crop.circle.fill")
                    .font(.system(size: size * 0.56))
                    .foregroundStyle(.secondary)
            )
    }
}

// MARK: - Palette (与 Web 完全一致)

enum AvatarPalette {
    /// 与 Web 版一致的 36 色稳定色盘（A-Z + 0-9）
    static let hexColors: [String] = [
        "#2563EB","#10B981","#F59E0B","#EF4444","#8B5CF6","#EC4899",
        "#14B8A6","#F97316","#22C55E","#3B82F6","#F43F5E","#06B6D4",
        "#84CC16","#A855F7","#EAB308","#FB7185",
        "#34D399","#60A5FA","#F87171","#C084FC","#FBBF24","#2DD4BF",
        "#4ADE80","#93C5FD","#FCA5A5","#D8B4FE","#FDE047","#67E8F9",
        "#A7F3D0","#C7D2FE","#FBCFE8","#F9A8D4","#FED7AA","#99F6E4",
        "#BBF7D0","#DDD6FE"
    ]

    /// 字符映射表（与 Web：A-Z + 0-9 -> 0..35）
    private static let alphabet = Array("abcdefghijklmnopqrstuvwxyz0123456789")

    /// 依据 key 取颜色（首字符 A-Z/0-9 -> 直接映射；否则走哈希回落）
    static func color(for key: String) -> Color {
        let lower = key.trimmingCharacters(in: .whitespacesAndNewlines).lowercased()
        if let ch = lower.first, let idx = alphabet.firstIndex(of: ch) {
            return Color(hex: hexColors[idx])
        }
        // 回落：djb2 哈希，确保 key 稳定 → 0..35
        let idx = Int(djb2(lower)) % hexColors.count
        return Color(hex: hexColors[(idx + hexColors.count) % hexColors.count])
    }

    /// 头像字母（优先 displayName/handle 的第一个可见字符；否则 'u'）
    static func initial(from displayName: String?, fallbackKey key: String) -> Character {
        let p = (displayName?.isEmpty == false ? displayName! : key)
            .trimmingCharacters(in: .whitespacesAndNewlines)
        if let ch = p.first { return Character(String(ch).lowercased()) }
        return "u"
    }

    private static func djb2(_ s: String) -> UInt32 {
        var hash: UInt32 = 5381
        for u in s.unicodeScalars { hash = ((hash << 5) &+ hash) &+ UInt32(u.value) }
        return hash
    }
}

// MARK: - Color(hex:) helper

extension Color {
    init(hex: String) {
        let s = hex.trimmingCharacters(in: CharacterSet(charactersIn: "#"))
        var v: UInt64 = 0
        Scanner(string: s).scanHexInt64(&v)
        let r, g, b: Double
        if s.count == 6 {
            r = Double((v & 0xFF0000) >> 16) / 255.0
            g = Double((v & 0x00FF00) >> 8)  / 255.0
            b = Double( v & 0x0000FF)        / 255.0
        } else { // 容错：默认灰
            r = 0.8; g = 0.8; b = 0.8
        }
        self.init(.sRGB, red: r, green: g, blue: b, opacity: 1)
    }
}
