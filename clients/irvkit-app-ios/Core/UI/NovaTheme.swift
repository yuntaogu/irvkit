//
//  NovaTheme.swift
//  Irvkit
//

import SwiftUI

// MARK: - NovaTheme (design tokens + environment override)

public struct NovaTheme {
    // MARK: Colors (semantic)
    public struct Colors {
        /// 主色（按钮、链接等）
        public var tint: Color = .blue
        /// 页面背景
        public var surface: Color = Color(uiColor: .systemBackground)
        /// 卡片/分区背景（略抬升）
        public var surfaceElevated: Color = Color(
            uiColor: .secondarySystemBackground
        )
        /// 主要/次要文本
        public var textPrimary: Color = .primary
        public var textSecondary: Color = .secondary
        /// 分隔线/描边
        public var separator: Color = Color.black.opacity(0.08)
        /// 反馈色
        public var success: Color = .green
        public var danger: Color = .red
        /// 投影色
        public var shadow: Color = Color.black.opacity(0.08)
    }

    // MARK: Radii
    public struct Radii {
        public var xs: CGFloat = 8
        public var s: CGFloat = 12
        public var m: CGFloat = 16
        public var l: CGFloat = 20
        public var xl: CGFloat = 24
        public var xxl: CGFloat = 32
    }

    // MARK: Spacing (8-pt scale)
    public struct Spacing {
        public var xxs: CGFloat = 4
        public var xs: CGFloat = 8
        public var s: CGFloat = 12
        public var m: CGFloat = 16
        public var l: CGFloat = 24
        public var xl: CGFloat = 32
        public var xxl: CGFloat = 40
    }

    // MARK: Typography
    public struct Fonts {
        public var h1: Font {
            .system(size: 34, weight: .bold, design: .rounded)
        }
        public var h2: Font {
            .system(size: 28, weight: .semibold, design: .rounded)
        }
        public var title: Font { .title3.weight(.semibold) }
        public var body: Font { .body }
        public var subhead: Font { .subheadline }
        public var footnote: Font { .footnote }
        public var caption: Font { .caption }
        public var monoSmall: Font { .system(.caption, design: .monospaced) }
    }

    // Tokens (defaults)
    public var colors = Colors()
    public var radii = Radii()
    public var spacing = Spacing()
    public var fonts = Fonts()

    public init() {}
}

// MARK: - Back-compat aliases (keep old callsites compiling)

extension NovaTheme.Spacing {
    /// 旧项目里大量使用 `.lg`，此处别名到新的 `l`
    public var lg: CGFloat { l }
}

// MARK: - Global default (backward compatibility)

extension NovaTheme {
    /// 全局默认主题（与现有 `NovaTheme.color` 静态访问方式兼容）
    public static var `default` = NovaTheme()

    /// 兼容旧用法：NovaTheme.color / .radius / .space / .font
    public static var color: ColorAdapter {
        ColorAdapter(theme: NovaTheme.default)
    }
    public static var radius: Radii { NovaTheme.default.radii }
    public static var space: Spacing { NovaTheme.default.spacing }
    public static var font: Fonts { NovaTheme.default.fonts }

    public struct ColorAdapter {
        let theme: NovaTheme
        public var primary: Color { theme.colors.tint }
        public var bg: Color { theme.colors.surface }
        public var card: Color { theme.colors.surfaceElevated }
        public var textPrimary: Color { theme.colors.textPrimary }
        public var textSecondary: Color { theme.colors.textSecondary }
        public var stroke: Color { theme.colors.separator }
        public var shadow: Color { theme.colors.shadow }
        public var success: Color { theme.colors.success }
        public var danger: Color { theme.colors.danger }
    }
}

// MARK: - Environment support (per-screen theme override)

private struct NovaThemeKey: EnvironmentKey {
    static let defaultValue: NovaTheme = .default
}

extension EnvironmentValues {
    public var novaTheme: NovaTheme {
        get { self[NovaThemeKey.self] }
        set { self[NovaThemeKey.self] = newValue }
    }
}

extension View {
    /// 在某个页面注入自定义主题（不影响全局）
    public func novaTheme(_ theme: NovaTheme) -> some View {
        environment(\.novaTheme, theme)
    }
}

// MARK: - Small helpers

extension View {
    /// 统一的界面内边距（可在这里一次性收紧/放松所有屏幕间距）
    public func novaScreenPadding() -> some View {
        padding(.horizontal, NovaTheme.space.l)
            .padding(.top, NovaTheme.space.m)
            .padding(.bottom, NovaTheme.space.l)
            .background(NovaTheme.color.bg)
    }

    /// 常用分区标题样式
    public func novaSectionHeader(_ text: String) -> some View {
        VStack(alignment: .leading, spacing: 6) {
            Text(text)
                .font(NovaTheme.font.subhead.weight(.semibold))
                .foregroundStyle(NovaTheme.color.textSecondary)
        }
    }
}
