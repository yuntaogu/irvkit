// DesignSystem/SideDrawer.swift
import SwiftUI

struct SideDrawer<Content: View>: View {
    @Binding var isOpen: Bool
    let content: () -> Content

    // 抽屉宽度占屏宽的比例（可根据 UI 调整）
    private let widthRatio: CGFloat = 0.72

    // 拖拽状态（>0 向右，<0 向左）
    @State private var dragX: CGFloat = 0

    init(isOpen: Binding<Bool>, @ViewBuilder content: @escaping () -> Content) {
        self._isOpen = isOpen
        self.content = content
    }

    var body: some View {
        GeometryReader { geo in
            let drawerWidth = max(280, min(geo.size.width * widthRatio, 420))  // 280~420 自适应

            ZStack(alignment: .leading) {
                // 遮罩（仅在打开时可点）
                Color.black.opacity(isOpen ? 0.22 : 0.0)
                    .ignoresSafeArea()
                    .allowsHitTesting(isOpen)
                    .onTapGesture { close() }

                // 抽屉本体
                VStack(spacing: 0) {
                    content()
                }
                .frame(width: drawerWidth, alignment: .topLeading)
                .frame(maxHeight: .infinity)
                .background(.ultraThinMaterial)
                .shadow(radius: 8)
                .offset(x: offsetX(for: drawerWidth))
                // 用 highPriorityGesture 提高优先级，减少与内部 Scroll/List 的冲突
                .highPriorityGesture(drawerDragGesture(width: drawerWidth))
                .ignoresSafeArea(edges: .vertical)

                // 左缘捕获区（抽屉关闭时才启用）
                if !isOpen {
                    Color.clear
                        .frame(width: 20)  // 左缘 20pt 捕获区
                        .contentShape(Rectangle())
                        .gesture(edgeOpenGesture(width: drawerWidth))
                }
            }
            // 统一管理动画：仅对 dragX / isOpen 生效
            .animation(.easeOut, value: dragX)
            .animation(.easeOut, value: isOpen)
        }
    }

    // MARK: - Helpers

    private func close() {
        if UIAccessibility.isReduceMotionEnabled {
            isOpen = false
            dragX = 0
        } else {
            withAnimation(.easeOut) {
                isOpen = false
                dragX = 0
            }
        }
    }

    private func open() {
        if UIAccessibility.isReduceMotionEnabled {
            isOpen = true
            dragX = 0
        } else {
            withAnimation(.easeOut) {
                isOpen = true
                dragX = 0
            }
        }
    }

    private func offsetX(for width: CGFloat) -> CGFloat {
        let closedX = -width
        let base = isOpen ? 0 : closedX
        // 关闭态：只允许向右(>=0)拖入；打开态：允许向左(<=0)拖出
        let raw = base + dragX
        return max(closedX, min(0, raw))
    }

    private func drawerDragGesture(width: CGFloat) -> some Gesture {
        DragGesture(minimumDistance: 5)
            .onChanged { v in
                dragX = v.translation.width
                if !isOpen { dragX = max(0, dragX) }  // 关闭时只能向右拖入
                if isOpen  { dragX = min(0, dragX) }  // 打开时只能向左拖出
            }
            .onEnded { v in
                let openThreshold  = width * 0.30
                let closeThreshold = width * 0.30
                if isOpen {
                    // 向左拖过阈值则关闭
                    (v.translation.width < -closeThreshold) ? close() : open()
                } else {
                    // 向右拖过阈值则打开
                    (v.translation.width >  openThreshold) ? open()  : close()
                }
            }
    }

    private func edgeOpenGesture(width: CGFloat) -> some Gesture {
        DragGesture(minimumDistance: 12)
            .onChanged { v in
                guard v.startLocation.x < 20 else { return }     // 仅左缘起手
                dragX = max(0, v.translation.width)              // 只正向
            }
            .onEnded { v in
                guard v.startLocation.x < 20 else {
                    dragX = 0; return
                }
                let threshold = width * 0.25
                (v.translation.width > threshold) ? open() : close()
            }
    }
}
