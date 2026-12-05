internal import Combine
import SwiftUI

@MainActor
final class FeedViewModel: ObservableObject {
    @Published var posts: [Post] = []
    @Published var loading = false
    @Published var nextCursor: String? = nil
    @Published var error: String? = nil

    // Reply 状态
    @Published var replyingTo: Post? = nil
    @Published var isShowingReplySheet = false
    @Published var draftReply: String = ""

    // Repost
    @Published var repostingTo: Post? = nil
    @Published var isShowingRepostSheet = false
    @Published var draftRepost: String = ""

    @Published var isShowingCompose = false
    @Published var composeText: String = ""
    @Published var posting = false

    private let repo: PostRepository
    private let hud: HUDCenter
    
    private let postsPerPage = 5
    
    init(repo: PostRepository, hud: HUDCenter) {
        self.repo = repo
        self.hud = hud
    }

    // 打开发帖框
    func startCompose() {
        composeText = ""
        isShowingCompose = true
    }

    // 提交发帖
    @MainActor
    func sendCompose() async {
        let text = composeText.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty, !posting else { return }

        posting = true
        defer { posting = false }

        do {
            // 成功即表示 2xx（200/201），失败会抛错
            _ = try await repo.createPost(content: text, imageIds: nil)

            // 先收起输入框 & 清空
            composeText = ""
            isShowingCompose = false
            
            // 再刷新一次，让新帖子马上出现在列表
            await refresh()
        } catch {
            self.error = error.localizedDescription
            // 这里可接 HUD：hud.showError(self.error ?? "Post failed")
        }
    }
    
    // 显示repost输入框
    func startRepost(_ p: Post) {
        repostingTo = p
        draftRepost = ""
        isShowingRepostSheet = true
    }

    func sendRepost() async {
        guard let target = repostingTo else { return }
        let text = draftRepost.trimmingCharacters(in: .whitespacesAndNewlines)
        let comment: String? = text.isEmpty ? nil : text

        do {
            // 如果仓库目前是 `repost(postId:)`，把签名改成支持 comment（见下方 Repository 注）
            _ = try await repo.repost(postId: target.id, comment: comment)

            // 🎉 成功提示（调用封装好的 HUD）
            hud.showSuccess("Reposted")

        } catch {
            self.error = error.localizedDescription
            hud.showError(self.error ?? "Repost failed")
        }

        // 复位
        draftRepost = ""
        repostingTo = nil
        isShowingRepostSheet = false
    }

    // MARK: - Feed
    func refresh() async {
        guard !loading else { return }
        loading = true
        defer { loading = false }
        do {
            let page = try await repo.fetchFeed(cursor: nil, limit: postsPerPage)
            print("🔥 refresh() -> items=\(page.items.count), nextCursor=\(String(describing: page.nextCursor))")
            posts = page.items
            nextCursor = page.nextCursor
            error = nil
        } catch {
            self.error = error.localizedDescription
            print("refresh error: \(error)")
        }
    }

    // MARK: - 分页 / 懒加载
    func loadMoreIfNeeded(_ post: Post) async {
        print("➡️ loadMoreIfNeeded called for post id=\(post.id), nextCursor=\(String(describing: nextCursor)), loading=\(loading)")
        // 1. 基本状态判断
        guard !loading, let next = nextCursor else { return }

        // 2. 找到当前这条在数组里的位置
        guard let index = posts.firstIndex(where: { $0.id == post.id }) else { return }

        // 3. 预加载阈值：比如距离末尾还有 3 条就开始加载下一页
        let threshold = max(posts.count - 3, 0)
        guard index >= threshold else { return }

        // 4. 真正去拉下一页
        loading = true
        defer { loading = false }

        do {
            let page = try await repo.fetchFeed(cursor: next, limit: postsPerPage)
            print("✅ next page loaded: items=\(page.items.count), newCursor=\(String(describing: page.nextCursor))")
            // 可选：避免重复追加（如果后端有可能返回重复记录）
            let existingIds = Set(posts.map(\.id))
            let newItems = page.items.filter { !existingIds.contains($0.id) }

            print("   filtered newItems=\(newItems.count)")
            posts.append(contentsOf: newItems)
            nextCursor = page.nextCursor
        } catch {
            print("loadMore error: \(error)")
            self.error = error.localizedDescription
        }
    }

    // MARK: - Like（乐观切换）
    func like(_ p: Post) async {
        guard let i = posts.firstIndex(where: { $0.id == p.id }) else { return }
        var copy = posts[i]
        copy.liked.toggle()
        copy.likes += copy.liked ? 1 : -1
        posts[i] = copy
        do {
            try await repo.toggleLike(postId: p.id)
        } catch {
            // 回滚
            copy.liked.toggle()
            copy.likes += copy.liked ? 1 : -1
            posts[i] = copy
            self.error = error.localizedDescription
        }
    }

    // MARK: - Repost（乐观 +1；注意Post 模型若没有 `reposts` 可去掉乐观部分）
    func repost(_ p: Post) async {
        startRepost(p)
    }

    // MARK: - Reply
    func startReply(_ p: Post) {
        replyingTo = p
        draftReply = ""
        isShowingReplySheet = true
    }

    func sendReply() async {
        guard let target = replyingTo else { return }
        let text = draftReply.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty else { return }

        // +1
        if let i = posts.firstIndex(where: { $0.id == target.id }) {
            posts[i].commentsCount += 1
            do {
                _ = try await repo.createComment(
                    postId: target.id,
                    content: text
                )
            } catch {
                // 回滚
                posts[i].commentsCount -= 1
                self.error = error.localizedDescription
            }
        }

        // 复位
        draftReply = ""
        replyingTo = nil
        isShowingReplySheet = false
    }
}

struct FeedView: View {
    private let di: ServiceContainer  // ✅ 新增：保存依赖
    @StateObject private var vm: FeedViewModel

    init(di: ServiceContainer) {
        self.di = di  // ✅ 新增
        _vm = StateObject(
            wrappedValue: FeedViewModel(repo: di.postService, hud: HUDCenter())
        )
    }

    var body: some View {
        NavigationStack {  // ✅ 新增：导航容器（包住原有 List）
            List {
                ForEach(vm.posts) { post in
                    PostCell(
                        post: post,
                        onLike: { Task { await vm.like(post) } },
                        onRepost: { vm.startRepost(post) },
                        onReply: { vm.startReply(post) },
                        moreAction: { /* TODO: 更多菜单 */  }
                    )
                    .listRowSeparator(.hidden)
                    .listRowBackground(Color.clear)
                    .onAppear { Task { await vm.loadMoreIfNeeded(post) } }
                }
            }
            .listStyle(.plain)
            .scrollContentBackground(.hidden)
            .background(Color(.systemGroupedBackground))
            .task { await vm.refresh() }
            .refreshable { await vm.refresh() }
            .overlay {
                if vm.posts.isEmpty && !vm.loading && vm.error == nil {
                    EmptyFeedView()
                        .padding(.top, 48)
                }
            }
            .navigationTitle("Home")  // 可选：标题

            // 新增：目的地（PostCell 的 NavigationLink(value: post.id) 会到这里）
            .navigationDestination(for: Int64.self) { pid in
                PostDetailView(di: di, postId: pid)
            }

            // 右下角悬浮按钮
            .overlay(alignment: .bottomTrailing) {
                Button(action: { vm.startCompose() }) {
                    Image(systemName: "plus")
                        .font(.system(size: 22, weight: .bold))
                        .padding(20)
                        .background(Circle().fill(Color.accentColor))
                        .foregroundStyle(.white)
                        .shadow(radius: 8, y: 4)
                }
                .padding(.trailing, 20)
                .padding(.bottom, 28)  // 留出底部 Tab 的空间
            }

            // 发帖弹窗（与回复/转发类似）
            .sheet(isPresented: $vm.isShowingCompose) {
                ComposeSheet(
                    text: $vm.composeText,
                    isPosting: vm.posting,
                    onCancel: { vm.isShowingCompose = false },
                    onSend: { Task { await vm.sendCompose() } }
                )
                .presentationDetents([.medium, .large])
                .presentationDragIndicator(.visible)
            }
        }
        // 下方两个 sheet 保持原样（放在 NavigationStack 外层也 OK）
        .sheet(isPresented: $vm.isShowingReplySheet) {
            ReplySheet(
                title: vm.replyingTo?.author.handle.isEmpty == false
                    ? "Reply to @\(vm.replyingTo!.author.handle)"
                    : "Reply",
                text: $vm.draftReply,
                onCancel: {
                    vm.isShowingReplySheet = false
                    vm.replyingTo = nil
                    vm.draftReply = ""
                },
                onSend: {
                    Task { await vm.sendReply() }
                }
            )
            .presentationDetents([.medium])
            .presentationDragIndicator(.visible)
        }
        .sheet(isPresented: $vm.isShowingRepostSheet) {
            RepostSheet(
                title: vm.repostingTo?.author.handle.isEmpty == false
                    ? "Repost @\(vm.repostingTo!.author.handle)"
                    : "Repost",
                text: $vm.draftRepost,
                placeholder: "Add a comment (optional)",
                onCancel: {
                    vm.isShowingRepostSheet = false
                    vm.repostingTo = nil
                    vm.draftRepost = ""
                },
                onSend: {
                    Task { await vm.sendRepost() }
                }
            )
            .presentationDetents([.medium])
            .presentationDragIndicator(.visible)
        }
    }
}

private struct RepostSheet: View {
    let title: String
    @Binding var text: String
    var placeholder: String = "Add a comment (optional)"
    let onCancel: () -> Void
    let onSend: () -> Void

    var body: some View {
        NavigationView {
            VStack(spacing: 12) {
                ZStack(alignment: .topLeading) {
                    TextEditor(text: $text)
                        .padding(12)
                        .background(Color(.secondarySystemBackground))
                        .clipShape(
                            RoundedRectangle(
                                cornerRadius: 12,
                                style: .continuous
                            )
                        )
                        .frame(minHeight: 160)
                        .padding(.horizontal)
                    if text.isEmpty {
                        Text(placeholder)
                            .foregroundColor(.secondary)
                            .padding(.horizontal, 22)
                            .padding(.top, 20)
                    }
                }
                Spacer()
            }
            .scrollDismissesKeyboard(.interactively)
            .navigationTitle(title)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel", action: onCancel)
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Repost", action: onSend)
                    // Repost 可以带空文本，所以不禁用
                }
            }
        }
    }
}

// 友好空态
private struct EmptyFeedView: View {
    var body: some View {
        VStack(spacing: 12) {
            Image(systemName: "sparkles")
                .font(.system(size: 44, weight: .semibold))
                .symbolRenderingMode(.hierarchical)
                .foregroundStyle(.secondary)
            Text("Welcome to Irvkit").font(.title3).bold()
            Text("Your home feed will appear here once posts are created.")
                .font(.subheadline)
                .foregroundStyle(.secondary)
                .multilineTextAlignment(.center)
                .padding(.horizontal, 24)
        }
    }
}

// 极简回复编辑框（与 VM 绑定）
private struct ReplySheet: View {
    let title: String
    @Binding var text: String
    let onCancel: () -> Void
    let onSend: () -> Void

    var body: some View {
        NavigationView {
            VStack(spacing: 12) {
                TextEditor(text: $text)
                    .padding(12)
                    .background(Color(.secondarySystemBackground))
                    .clipShape(
                        RoundedRectangle(cornerRadius: 12, style: .continuous)
                    )
                    .padding(.horizontal)
                    .frame(minHeight: 160)

                Spacer()
            }
            .scrollDismissesKeyboard(.interactively)
            .navigationTitle(title)
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel", action: onCancel)
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button("Reply", action: onSend)
                        .disabled(
                            text.trimmingCharacters(in: .whitespacesAndNewlines)
                                .isEmpty
                        )
                }
            }
        }
    }
}

private struct ComposeSheet: View {
    @Binding var text: String
    let isPosting: Bool
    let onCancel: () -> Void
    let onSend: () -> Void

    var body: some View {
        NavigationView {
            VStack(spacing: 12) {
                TextEditor(text: $text)
                    .padding(12)
                    .background(Color(.secondarySystemBackground))
                    .clipShape(
                        RoundedRectangle(cornerRadius: 12, style: .continuous)
                    )
                    .frame(minHeight: 180)
                    .padding(.horizontal)
                Spacer()
            }
            .scrollDismissesKeyboard(.interactively)
            .navigationTitle("New Post")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel", action: onCancel)
                }
                ToolbarItem(placement: .confirmationAction) {
                    Button {
                        onSend()
                    } label: {
                        if isPosting {
                            ProgressView()
                        } else {
                            Text("Post").bold()
                        }
                    }
                    .disabled(
                        text.trimmingCharacters(in: .whitespacesAndNewlines)
                            .isEmpty || isPosting
                    )
                }
            }
        }
    }
}
