internal import Combine
// Core/Navigation/NovaNavigationAndScreens.swift
import SwiftUI

// MARK: - Navigation Coordinator (optional helper)
@MainActor
final class NavCoordinator: ObservableObject {
    @Published var path = NavigationPath()
    init() {}
    func push<T: Hashable>(_ value: T) { path.append(value) }
    func pop() { if !path.isEmpty { path.removeLast() } }
    func popToRoot() { path = .init() }
}

// MARK: - App Tabs (model)
public enum AppTab: Hashable, CaseIterable, Identifiable {
    case home, explore, inbox, profile
    public var id: Self { self }

    public var title: String {
        switch self {
        case .home: return "Home"
        case .explore: return "Explore"
        case .inbox: return "Inbox"
        case .profile: return "Profile"
        }
    }
    public var systemImage: String {
        switch self {
        case .home: return "house"
        case .explore: return "safari"
        case .inbox: return "envelope"
        case .profile: return "person.crop.circle"
        }
    }
}

// 非泛型的帮助类型：记录是否已配置过
private enum _TabBarAppearanceOnce {
    private static var done = false

    static func configure() {
        guard !done else { return }
        done = true

        let appearance = UITabBarAppearance()
        appearance.configureWithOpaqueBackground()
        appearance.backgroundColor = .systemBackground
        appearance.stackedLayoutAppearance.selected.iconColor = .systemBlue
        appearance.stackedLayoutAppearance.selected.titleTextAttributes = [
            .foregroundColor: UIColor.systemBlue
        ]
        appearance.stackedLayoutAppearance.normal.titleTextAttributes = [
            .foregroundColor: UIColor.secondaryLabel
        ]
        let tabBar = UITabBar.appearance()
        tabBar.standardAppearance = appearance
        tabBar.scrollEdgeAppearance = appearance
    }
}

public struct NovaTabView<Content: View>: View {
    @Binding private var selection: AppTab
    private let content: () -> Content
    @Environment(\.accessibilityReduceMotion) private var reduceMotion

    public init(
        selection: Binding<AppTab>,
        @ViewBuilder content: @escaping () -> Content
    ) {
        self._selection = selection
        self.content = content
    }

    public var body: some View {
        TabView(selection: $selection) { content() }
            .tint(.blue)
            .onAppear { _TabBarAppearanceOnce.configure() }
            .animation(
                reduceMotion
                    ? .linear(duration: 0.12)
                    : .spring(response: 0.28, dampingFraction: 0.9),
                value: selection
            )
    }
}
// MARK: - App Shell
/// The single source of truth for navigation & side drawer.
/// - Holds one `NavigationStack` at root.
/// - Embeds `TabView` **without** additional `NavigationStack`s inside tabs.
//@MainActor
//struct NovaAppShell: View {
//    @Environment(\._services) private var di
//
//    @State private var path = NavigationPath()
//    @State private var tab: AppTab = .home
//
//    @State private var showDrawer = false
//    @State private var dragOffset: CGFloat = 0
//
//    // Profile VM 保持稳定（避免每次切换 tab 重建）
//    @State private var profileVM: ProfileViewModel?
//
//    // 左边缘 24pt 热区，水平滑动 > 80pt 触发展开
//    private var edgeSwipe: some Gesture {
//        DragGesture(minimumDistance: 8, coordinateSpace: .local)
//            .onChanged { v in
//                guard v.startLocation.x < 24, v.translation.width > 0 else { return }
//                dragOffset = min(v.translation.width, 280)
//            }
//            .onEnded { _ in
//                if dragOffset > 80 { withAnimation(.easeOut) { showDrawer = true } }
//                dragOffset = 0
//            }
//    }
//
//    var body: some View {
//        ZStack(alignment: .leading) {
//            // === Root NavigationStack（唯一） ===
//            NavigationStack(path: $path) {
//                NovaTabView(selection: $tab) {
//                    // Home（timeline 壳）
//                    HomeTimeline(onAvatarTap: { withAnimation(.easeOut) { showDrawer = true } })
//                        .tabItem { Label(AppTab.home.title, systemImage: AppTab.home.systemImage) }
//                        .tag(AppTab.home)
//
//                    ExploreView()
//                        .tabItem { Label(AppTab.explore.title, systemImage: AppTab.explore.systemImage) }
//                        .tag(AppTab.explore)
//
//                    InboxView()
//                        .tabItem { Label(AppTab.inbox.title, systemImage: AppTab.inbox.systemImage) }
//                        .tag(AppTab.inbox)
//
//                    // Profile：首帧用进度指示，后台生成 VM 后切换
//                    Group {
//                        if let vm = profileVM {
//                            ProfileTab(vm: vm)
//                        } else {
//                            ProgressView().task {
//                                // 只创建一次
//                                if profileVM == nil {
//                                    profileVM = di.makeProfileVM()
//                                }
//                            }
//                        }
//                    }
//                    .tabItem { Label(AppTab.profile.title, systemImage: AppTab.profile.systemImage) }
//                    .tag(AppTab.profile)
//                }
//                // === 注册导航目的地（只挂在根栈上） ===
//                .navigationDestination(for: AppRoute.self) { route in
//                    switch route {
//                    case .profileSettings: ProfileSettingsView()
//                    case .changePassword:  ChangePasswordView(di: di)
//                    case .confirmDelete:   DeleteAccountView()
//                    }
//                }
//                // 左边缘手势热区（不可见但可触摸）
//                .overlay(alignment: .leading) {
//                    Color.clear
//                        .contentShape(Rectangle())
//                        .frame(width: 24)
//                        .gesture(edgeSwipe)
//                }
////                .navigationTitle(titleFor(tab))
//                .navigationTitle(tab == .profile ? "" : titleFor(tab))
//                .navigationBarTitleDisplayMode(.inline)
//            }
//            .disabled(showDrawer) // 抽屉展开时禁用底层交互
//
//            // === Drawer ===
//            SideDrawer(isOpen: $showDrawer) {
//                SettingsMenu { route in
//                    switch route {
//                    case .profileSettings:
//                        tab = .profile
//                        path = .init() // 回到当前栈根，避免残留 push
//                    case .changePassword:
//                        path.append(AppRoute.changePassword)
//                    case .confirmDelete:
//                        path.append(AppRoute.confirmDelete)
//                    }
//                    withAnimation(.easeOut) { showDrawer = false }
//                }
//            }
//            .zIndex(2)
//
//            // === 遮罩（点击可关闭） ===
//            if showDrawer {
//                Color.black.opacity(0.2)
//                    .ignoresSafeArea()
//                    .onTapGesture { withAnimation(.easeOut) { showDrawer = false } }
//                    .zIndex(1)
//                    .transition(.opacity)
//            }
//        }
//    }
//
//    private func titleFor(_ tab: AppTab) -> String {
//        switch tab {
//        case .home:    return "Home"
//        case .explore: return "Explore"
//        case .inbox:   return "Inbox"
//        case .profile: return "Profile"
//        }
//    }
//}

@MainActor
struct NovaAppShell: View {
    @Environment(\._services) private var di
    @EnvironmentObject private var session: AppSession  // <- 加上

//    @State private var path = NavigationPath()
    @State private var path: [AppRoute] = []
    @State private var tab: AppTab = .home
    @State private var showDrawer = false
    @State private var dragOffset: CGFloat = 0
    @State private var profileVM: ProfileViewModel?

    // 统一解析头像 URL（支持相对路径）
    private func avatarURL() -> URL? {
        guard
            let raw = session.currentUser?.avatarUrl,
            !raw.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty
        else { return nil }

        if raw.lowercased().hasPrefix("http") {
            return URL(string: raw)
        } else {
            return URL(string: raw, relativeTo: API.base)
        }
    }

    private var edgeSwipe: some Gesture {
        DragGesture(minimumDistance: 8, coordinateSpace: .local)
            .onChanged { v in
                guard v.startLocation.x < 24, v.translation.width > 0 else {
                    return
                }
                dragOffset = min(v.translation.width, 280)
            }
            .onEnded { _ in
                if dragOffset > 80 {
                    withAnimation(.easeOut) { showDrawer = true }
                }
                dragOffset = 0
            }
    }

    var body: some View {
        ZStack(alignment: .leading) {
            NavigationStack(path: $path) {
                NovaTabView(selection: $tab) {
                    HomeTimeline(onAvatarTap: {
                        withAnimation(.easeOut) { showDrawer = true }
                    })
                    .tabItem {
                        Label(
                            AppTab.home.title,
                            systemImage: AppTab.home.systemImage
                        )
                    }
                    .tag(AppTab.home)

                    ExploreView()
                        .tabItem {
                            Label(
                                AppTab.explore.title,
                                systemImage: AppTab.explore.systemImage
                            )
                        }
                        .tag(AppTab.explore)

                    InboxView()
                        .tabItem {
                            Label(
                                AppTab.inbox.title,
                                systemImage: AppTab.inbox.systemImage
                            )
                        }
                        .tag(AppTab.inbox)

                    Group {
                        if let vm = profileVM {
                            ProfileTab(vm: vm)
                        } else {
                            ProgressView().task {
                                if profileVM == nil {
                                    profileVM = di.makeProfileVM()
                                }
                            }
                        }
                    }
                    .tabItem {
                        Label(
                            AppTab.profile.title,
                            systemImage: AppTab.profile.systemImage
                        )
                    }
                    .tag(AppTab.profile)
                }
                .navigationDestination(for: AppRoute.self) { route in
                    switch route {
                    // 设置类页面
                    case .profileSettings:
                        ProfileSettingsView()

                    case .changePassword:
                        ChangePasswordView(di: di)

                    case .confirmDelete:
                        DeleteAccountView()

                    // 社交模块
                    case .feed:
                        FeedView(di: di)

                    case .postDetail(let id):
                        PostDetailView(di: di, postId: id)

                    case .compose:
                        PostComposerView(di: di) { newPost in
                            // 可选：发帖后刷新 feed 或插入新内容
                        }
                    }
                }
                .overlay(alignment: .leading) {
                    Color.clear
                        .contentShape(Rectangle())
                        .frame(width: 24)
                        .gesture(edgeSwipe)
                }
                .navigationTitle(tab == .profile ? "" : titleFor(tab))
                .navigationBarTitleDisplayMode(.inline)

                // Menu trigger matches the drawer opening from the leading edge.
                .toolbar {
                    if #available(iOS 17.5, *) {
                        // iOS 17+ leading toolbar placement.
                        ToolbarItem(placement: .topBarLeading) {
                            Button {
                                withAnimation(.easeOut) { showDrawer = true }
                            } label: {
                                Image(systemName: "line.3.horizontal")
                                    .font(.system(size: 18, weight: .semibold))
                                    .padding(4)
                            }
                            .buttonStyle(.plain)
                            .accessibilityLabel("Open menu")
                            .accessibilityIdentifier("open_menu")
                        }
                    } else {
                        // iOS 16 leading toolbar placement.
                        ToolbarItem(placement: .navigationBarLeading) {
                            Button {
                                withAnimation(.easeOut) { showDrawer = true }
                            } label: {
                                Image(systemName: "line.3.horizontal")
                                    .font(.system(size: 18, weight: .semibold))
                                    .padding(4)
                            }
                            .buttonStyle(.plain)
                            .accessibilityLabel("Open menu")
                            .accessibilityIdentifier("open_menu")
                        }
                    }
                }
            }
            .disabled(showDrawer)

            SideDrawer(isOpen: $showDrawer) {
                SettingsMenu(onSelect: { route in
                    switch route {
                    case .profileSettings:
                        tab = .profile
                        path = .init()
                    case .changePassword: path.append(AppRoute.changePassword)
                    case .confirmDelete: path.append(AppRoute.confirmDelete)
                    // Social
                    case .feed:
                        path.append(.feed)

                    case .postDetail(let id):
                        path.append(.postDetail(id: id))

                    case .compose:
                        path.append(.compose)
                    }
                    withAnimation(.easeOut) { showDrawer = false }
                }, onSignOut: {
                    showDrawer = false
                    path.removeAll()
                    tab = .home
                    // Reuse the existing session/keychain cleanup; RootView shows LoginView.
                    session.signOut()
                })
            }
            .zIndex(2)

            if showDrawer {
                Color.black.opacity(0.2)
                    .ignoresSafeArea()
                    .onTapGesture {
                        withAnimation(.easeOut) { showDrawer = false }
                    }
                    .zIndex(1)
                    .transition(.opacity)
            }
        }
    }

    private func titleFor(_ tab: AppTab) -> String {
        switch tab {
        case .home: "Home"
        case .explore: "Explore"
        case .inbox: "Inbox"
        case .profile: "Profile"
        }
    }
}

// 1) 在本文件顶部或同文件合适位置加一个极简头像视图
private struct AvatarThumb: View {
    let url: URL?
    let size: CGFloat

    var body: some View {
        Group {
            if let url {
                AsyncImage(url: url) { phase in
                    switch phase {
                    case .success(let img): img.resizable().scaledToFill()
                    case .failure:
                        Image(systemName: "person.crop.circle").resizable()
                            .scaledToFit()
                    default: ProgressView()
                    }
                }
            } else {
                Image(systemName: "person.crop.circle").resizable()
                    .scaledToFit()
            }
        }
        .frame(width: size, height: size)
        .clipShape(Circle())
        .contentShape(Circle())  // 提升点按命中区域
    }
}

// MARK: - Home = timeline shell（内部不要再加 NavigationStack/Drawer）
//private struct HomeTimeline: View {
//    let onAvatarTap: () -> Void
//    @EnvironmentObject private var session: AppSession  // 读取当前用户
//
//    var body: some View {
//        ScrollView {
//            VStack(spacing: 16) {
//                Image(systemName: "sparkles")
//                    .font(.system(size: 44, weight: .semibold))
//                    .symbolRenderingMode(.hierarchical)
//
//                Text("Welcome to Irvkit")
//                    .font(.title3).bold()
//
//                Text(
//                    "Your home feed will appear here once the backend is connected."
//                )
//                .font(.subheadline)
//                .foregroundStyle(.secondary)
//                .multilineTextAlignment(.center)
//                .padding(.horizontal, 24)
//            }
//            .padding(.top, 48)
//            .frame(maxWidth: .infinity)
//        }
//        .background(Color(uiColor: .systemGroupedBackground))
//        .navigationTitle("Home")
//
//    }
//}

private struct HomeTimeline: View {
    let onAvatarTap: () -> Void
    @EnvironmentObject private var session: AppSession
    @Environment(\._services) private var di   // 拿到同一份 DI

    var body: some View {
        // 直接显示社交列表
        FeedView(di: di)
            .navigationTitle("Home")
    }
}


// MARK: - Stub Screens
public struct HomeView: View {
    public init() {}
    public var body: some View {
        List {
            Text("Feed item 1")
            Text("Feed item 2")
        }
        .navigationTitle("Home")
    }
}
public struct ExploreView: View {
    public init() {}
    public var body: some View {
        VStack { Text("Explore") }
            .navigationTitle("Explore")
    }
}
public struct InboxView: View {
    public init() {}
    public var body: some View {
        VStack { Text("Inbox") }
            .navigationTitle("Inbox")
    }
}

// MARK: - ProfileTab：把外部 VM 封装为稳定的 @StateObject
private struct ProfileTab: View {
    @StateObject private var vm: ProfileViewModel
    init(vm: ProfileViewModel) { _vm = StateObject(wrappedValue: vm) }
    var body: some View { ProfileView(vm: vm) }
}
