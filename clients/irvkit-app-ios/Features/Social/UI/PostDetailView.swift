//
//  PostDetailView.swift
//  Irvkit
//
//  Created by gyt on 11/3/25.
//

import SwiftUI
internal import Combine

// MARK: - ViewModel
@MainActor
final class PostDetailVM: ObservableObject {
    @Published var post: Post? = nil
    @Published var comments: [Comment] = []     // 当前“已显示”的评论
    @Published var loading = false
    @Published var error: String? = nil

    // 下面三个是“内部状态”，不直接给 View 用
    private var allComments: [Comment] = []     // 服务器返回的全部评论
    private var nextIndex: Int = 0              // 下次从 allComments 的哪里开始取
    private let commentsPerPage = 3             // 每次显示几条

    private let repo: PostRepository
    private let postId: Int64

    init(repo: PostRepository, postId: Int64, initialPost: Post? = nil) {
        self.repo = repo
        self.postId = postId
        self.post = initialPost
    }

    /// 从服务器重新加载帖子 + 评论
    func refresh() async {
        guard !loading else { return }
        loading = true
        defer { loading = false }

        do {
            // 还是用原来的 bundle 接口，一次性拿到 post + comments
            let bundle = try await repo.fetchPostBundle(postId: postId)
            self.post = bundle.post

            // 1️⃣ 保存所有评论，但先不全部显示
            self.allComments = bundle.comments.items
            self.comments = []
            self.nextIndex = 0

            // 2️⃣ 初始加载一页评论（比如 3 条）
            appendNextPage()

            self.error = nil
        } catch {
            self.error = error.localizedDescription
        }
    }

    /// 在现有 comments 的基础上，再追加一页评论
    private func appendNextPage() {
        guard nextIndex < allComments.count else { return } // 已经没有更多了

        let end = min(nextIndex + commentsPerPage, allComments.count)
        let slice = allComments[nextIndex..<end]
        comments.append(contentsOf: slice)
        nextIndex = end
    }

    /// 当某一条评论出现在屏幕上时，如果是最后一条，就尝试加载下一页
    func loadMoreIfNeeded(_ c: Comment) {
        guard let last = comments.last else { return }
        // 只有当“当前出现的是最后一条评论”时，才追加下一页
        guard c.id == last.id else { return }

        appendNextPage()
    }
}

// MARK: - View
struct PostDetailView: View {
    private let di: ServiceContainer
    private let postId: Int64
    @StateObject private var vm: PostDetailVM

    init(di: ServiceContainer, postId: Int64, initialPost: Post? = nil) {
        self.di = di
        self.postId = postId
        _vm = StateObject(wrappedValue: PostDetailVM(repo: di.postService, postId: postId, initialPost: initialPost))
    }

    var body: some View {
        List {
            // 顶部：帖子正文卡片
            Section {
                if let p = vm.post {
                    PostHeaderCard(post: p)
                        .listRowInsets(EdgeInsets(top: 12, leading: 16, bottom: 8, trailing: 16))
                        .listRowSeparator(.hidden)
                        .listRowBackground(Color.clear)
                } else if vm.loading {
                    // 简单骨架
                    VStack(alignment: .leading, spacing: 10) {
                        HStack(spacing: 12) {
                            Circle().fill(Color.gray.opacity(0.2)).frame(width: 36, height: 36)
                            VStack(alignment: .leading, spacing: 6) {
                                RoundedRectangle(cornerRadius: 4).fill(Color.gray.opacity(0.2)).frame(width: 140, height: 14)
                                RoundedRectangle(cornerRadius: 4).fill(Color.gray.opacity(0.2)).frame(width: 60, height: 12)
                            }
                            Spacer()
                        }
                        RoundedRectangle(cornerRadius: 6).fill(Color.gray.opacity(0.2)).frame(height: 14)
                        RoundedRectangle(cornerRadius: 6).fill(Color.gray.opacity(0.2)).frame(height: 14)
                        RoundedRectangle(cornerRadius: 6).fill(Color.gray.opacity(0.2)).frame(width: 180, height: 14)
                    }
                    .redacted(reason: .placeholder)
                    .listRowSeparator(.hidden)
                    .listRowBackground(Color.clear)
                } else if let err = vm.error, !err.isEmpty {
                    VStack(alignment: .leading, spacing: 8) {
                        Text("Failed to load post").font(.headline)
                        Text(err).font(.caption).foregroundStyle(.secondary)
                        Button("Retry") { Task { await vm.refresh() } }
                            .buttonStyle(.borderedProminent)
                    }
                    .padding(.vertical, 12)
                    .listRowBackground(Color.clear)
                    .listRowSeparator(.hidden)
                } else {
                    HStack {
                        Text("No post data").foregroundStyle(.secondary)
                        Spacer()
                        Button("Reload") { Task { await vm.refresh() } }
                    }
                    .listRowBackground(Color.clear)
                    .listRowSeparator(.hidden)
                }
            }

            // 评论列表
            Section(header: Text("Comments")) {
                ForEach(vm.comments) { c in
                    CommentRow(comment: c)
                        .listRowInsets(EdgeInsets(top: 8, leading: 16, bottom: 8, trailing: 16))
                        .listRowSeparator(.hidden)
                        .listRowBackground(Color.clear)
                        .onAppear { Task { await vm.loadMoreIfNeeded(c) } }
                }

                if vm.loading, !vm.comments.isEmpty {
                    HStack { ProgressView(); Text("Loading…") }
                        .foregroundStyle(.secondary)
                        .frame(maxWidth: .infinity)
                        .listRowBackground(Color.clear)
                        .listRowSeparator(.hidden)
                }
            }
        }
        .listStyle(.plain)
        .scrollContentBackground(.hidden)
        .background(Color(.systemGroupedBackground))
        .navigationTitle("Detail")
        .task { await vm.refresh() }
        .refreshable { await vm.refresh() }
        .overlay {
            if vm.comments.isEmpty, vm.post == nil, vm.loading {
                ProgressView().scaleEffect(1.2)
            }
        }
    }
}

// MARK: - Subviews

/// 顶部帖子卡片 —— AvatarView 的参数与 PostCell 完全一致的策略
private struct PostHeaderCard: View {
    let post: Post

    /// 显示名：优先 displayName，其次 @handle，最后 “User #id”
    private var preferredName: String {
        if let n = post.author.displayName, !n.isEmpty { return n }
        if !post.author.handle.isEmpty { return "@\(post.author.handle)" }
        return "User #\(post.author.id)"
    }

    /// 头像 URL（允许为空）
    private var avatarURL: URL? {
        guard let s = post.author.avatarUrl, !s.isEmpty else { return nil }
        return URL(string: s)
    }

    /// 相对时间
    private var timeText: String {
        PostHeaderCard.relFmt.localizedString(for: post.createdAt, relativeTo: Date())
    }
    private static let relFmt: RelativeDateTimeFormatter = {
        let f = RelativeDateTimeFormatter()
        f.unitsStyle = .full
        return f
    }()

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {
            HStack(alignment: .top, spacing: 12) {
                AvatarView(
                    url: avatarURL,
                    displayName: preferredName,                               // ← 首字母基于“最终展示名”
                    key: post.author.handle.isEmpty ? preferredName : post.author.handle, // ← 配色种子
                    size: 36
                )

                VStack(alignment: .leading, spacing: 4) {
                    Text(preferredName)
                        .font(.subheadline).fontWeight(.semibold)
                        .foregroundStyle(.primary)
                        .lineLimit(1)

                    Text(timeText)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }
                Spacer()
            }

            if !post.content.isEmpty {
                Text(post.content)
                    .font(.body)
                    .foregroundStyle(.primary)
                    .multilineTextAlignment(.leading)
                    .lineSpacing(2)
            }
        }
        .padding(14)
        .background(
            RoundedRectangle(cornerRadius: 16, style: .continuous)
                .fill(Color(.secondarySystemBackground))
        )
        .overlay(
            RoundedRectangle(cornerRadius: 16, style: .continuous)
                .strokeBorder(Color.black.opacity(0.06), lineWidth: 1)
        )
    }
}

/// 评论行 —— 与 PostCell 同样的头像/首字母策略
private struct CommentRow: View {
    let comment: Comment

    private var preferredName: String {
        if let n = comment.author?.displayName, !n.isEmpty { return n }
        if let h = comment.author?.handle, !h.isEmpty { return "@\(h)" }
        return "user\(comment.userId)"
    }

    private var keySeed: String {
        if let h = comment.author?.handle, !h.isEmpty { return h }
        return preferredName
    }

    private var avatarURL: URL? {
        guard let s = comment.author?.avatarUrl, !s.isEmpty else { return nil }
        return URL(string: s)
    }

    private var timeText: String {
        CommentRow.relFmt.localizedString(for: comment.createdAt, relativeTo: Date())
    }
    private static let relFmt: RelativeDateTimeFormatter = {
        let f = RelativeDateTimeFormatter()
        f.unitsStyle = .short
        return f
    }()

    var body: some View {
        HStack(alignment: .top, spacing: 12) {
            // 左侧竖线（装饰）
            Rectangle()
                .fill(Color.black.opacity(0.08))
                .frame(width: 2)
                .padding(.vertical, 6)

            // 头像
            AvatarView(
                url: avatarURL,
                displayName: preferredName,   // ← 首字母基于显示名
                key: keySeed,                 // ← 配色基于 handle（没有则显示名）
                size: 28
            )

            // 文本
            VStack(alignment: .leading, spacing: 6) {
                HStack(spacing: 8) {
                    Text(preferredName)
                        .font(.subheadline)
                        .foregroundStyle(.blue)   // 贴近网页风格
                        .lineLimit(1)
                    Text(timeText)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                if !comment.content.isEmpty {
                    Text(comment.content)
                        .font(.body)
                        .foregroundStyle(.primary)
                        .fixedSize(horizontal: false, vertical: true)
                }
            }

            Spacer()
        }
        .padding(10)
        .background(
            RoundedRectangle(cornerRadius: 12, style: .continuous)
                .fill(Color(.systemBackground))
        )
        .overlay(
            RoundedRectangle(cornerRadius: 12, style: .continuous)
                .strokeBorder(Color.black.opacity(0.05), lineWidth: 1)
        )
    }
}
