// Core/UI/HUDView.swift
import SwiftUI

/// Heads-Up Display overlay that presents transient feedback from `HUDCenter`.
/// Place once near the app root (e.g. `.overlay { HUDView(center: hud) }`).
@MainActor
public struct HUDView: View {

    // MARK: - Dependencies
    @ObservedObject private var center: HUDCenter

    // MARK: - Accessibility / Environment
    @Environment(\.accessibilityReduceMotion) private var reduceMotion
    @Environment(\.accessibilityReduceTransparency) private var reduceTransparency
    @Environment(\.colorScheme) private var colorScheme

    // MARK: - Init
    init(center: HUDCenter) { self.center = center }

    // MARK: - Body
    public var body: some View {
        ZStack {
            if let item = center.current {
                switch item.style {
                case .loading:
                    loading(item)
                case .toast:
                    toast(item)
                case .banner:
                    banner(item)
                }
            }
        }
        // Prefer subtle spring, fall back to linear if用户降低动态效果
        .animation(animation, value: center.current?.id)
        // Loading 时拦截触摸，避免误操作；其他样式不拦截（可点击以手动关闭）
        .allowsHitTesting(center.current?.style == .loading)
        // 提升整体可读性
        .tint(.primary)
    }

    // MARK: - Pieces

    @ViewBuilder
    private func capsule(_ item: HUDItem) -> some View {
        HStack(spacing: 10) {
            icon(for: item.level)
                .symbolRenderingMode(.hierarchical)
                .foregroundStyle(iconTint(for: item.level))

            VStack(alignment: .leading, spacing: 2) {
                Text(item.text)
                    .font(.subheadline.weight(.semibold))
                    .lineLimit(2)
                if let s = item.subtext {
                    Text(s)
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                        .lineLimit(2)
                }
            }
        }
        .padding(.vertical, 10)
        .padding(.horizontal, 14)
        .background(backgroundMaterial)
        .clipShape(Capsule())
        .shadow(color: shadowColor, radius: 10, x: 0, y: 4)
        .contentShape(Capsule())           // 提升点击命中范围
        .onTapGesture { center.dismiss() } // 轻点关闭
    }

    // Bottom toast
    @ViewBuilder
    private func toast(_ item: HUDItem) -> some View {
        VStack {
            Spacer(minLength: 0)
            capsule(item)
                .padding(.bottom, 28)
                .padding(.horizontal, 16)
                .transition(.move(edge: .bottom).combined(with: .opacity))
        }
        .frame(maxWidth: .infinity, maxHeight: .infinity)
    }

    // Top banner
    @ViewBuilder
    private func banner(_ item: HUDItem) -> some View {
        VStack(spacing: 0) {
            capsule(item)
                .padding(.top, 8)
                .padding(.horizontal, 16)
                .transition(.move(edge: .top).combined(with: .opacity))
            Spacer(minLength: 0)
        }
        .frame(maxWidth: .infinity, maxHeight: .infinity)
    }

    // Full-screen loading curtain
    @ViewBuilder
    private func loading(_ item: HUDItem) -> some View {
        ZStack {
            // 半透明遮罩；用户开启“降低透明度”时使用不透明背景
            (reduceTransparency ? AnyView(Color.black.opacity(colorScheme == .dark ? 0.35 : 0.20))
                                : AnyView(Color.black.opacity(0.12)))
                .ignoresSafeArea()

            HStack(spacing: 12) {
                ProgressView().progressViewStyle(.circular)
                Text(item.text).font(.subheadline.weight(.semibold))
            }
            .padding(.vertical, 12)
            .padding(.horizontal, 16)
            .background(backgroundMaterial)
            .clipShape(Capsule())
            .shadow(color: shadowColor, radius: 10, x: 0, y: 4)
        }
        .transition(.opacity)
    }

    // MARK: - Visual helpers

    private var backgroundMaterial: some View {
        Group {
            if reduceTransparency {
                // 更强对比度：半透明实色而非毛玻璃
                RoundedRectangle(cornerRadius: 999, style: .continuous)
                    .fill(Color(.systemBackground).opacity(0.95))
            } else {
                // 毛玻璃材质
                RoundedRectangle(cornerRadius: 999, style: .continuous)
                    .fill(.ultraThinMaterial)
            }
        }
    }

    private var shadowColor: Color {
        Color.black.opacity(colorScheme == .dark ? 0.45 : 0.20)
    }

    private var animation: Animation {
        reduceMotion ? .linear(duration: 0.12)
                     : .spring(response: 0.28, dampingFraction: 0.9)
    }

    @ViewBuilder
    private func icon(for level: HUDLevel) -> some View {
        Image(systemName: {
            switch level {
            case .info:    return "info.circle.fill"
            case .success: return "checkmark.circle.fill"
            case .warning: return "exclamationmark.triangle.fill"
            case .error:   return "xmark.octagon.fill"
            }
        }())
        .imageScale(.large)
    }

    private func iconTint(for level: HUDLevel) -> Color {
        switch level {
        case .info:    return .blue
        case .success: return .green
        case .warning: return .orange
        case .error:   return .red
        }
    }
}
