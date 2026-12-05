import SwiftUI

struct PostCell: View {
    let post: Post
    let onLike:   () -> Void
    let onRepost: () -> Void
    let onReply:  () -> Void
    let moreAction: () -> Void

    // 与 Detail 完全一致：优先显示名，其次 handle（不加 @），最后 User #id
    private var preferredName: String {
        let dn = (post.author.displayName ?? "").trimmingCharacters(in: .whitespacesAndNewlines)
        if !dn.isEmpty { return dn }
        let h = post.author.handle.trimmingCharacters(in: .whitespacesAndNewlines)
        if !h.isEmpty { return h }
        return "User #\(post.author.id)"
    }

    // 头像 URL（允许为空）
    private var avatarURL: URL? {
        guard let s = post.author.avatarUrl, !s.isEmpty else { return nil }
        return URL(string: s)
    }

    // 头像颜色种子：稳定使用 handle；没有就回退到 user_\(id)
    private var avatarKey: String {
        let h = post.author.handle.trimmingCharacters(in: .whitespacesAndNewlines)
        return h.isEmpty ? "user_\(post.author.id)" : h
    }

    // 相对时间
    private var timeText: String {
        PostCell.relFmt.localizedString(for: post.createdAt, relativeTo: Date())
    }
    private static let relFmt: RelativeDateTimeFormatter = {
        let f = RelativeDateTimeFormatter()
        f.unitsStyle = .short
        return f
    }()

    init(post: Post,
         onLike:   @escaping () -> Void,
         onRepost: @escaping () -> Void,
         onReply:  @escaping () -> Void,
         moreAction: @escaping () -> Void) {
        self.post = post
        self.onLike = onLike
        self.onRepost = onRepost
        self.onReply = onReply
        self.moreAction = moreAction
    }

    // 兼容旧调用
    init(post: Post, likeAction: @escaping () -> Void, moreAction: @escaping () -> Void) {
        self.post = post
        self.onLike = likeAction
        self.onRepost = {}
        self.onReply = {}
        self.moreAction = moreAction
    }

    var body: some View {
        VStack(alignment: .leading, spacing: 12) {

            // 顶部：头像 + 名字 + 时间 + 更多
            HStack(alignment: .top, spacing: 12) {
                AvatarView(
                    url: avatarURL,
                    displayName: preferredName, // 首字母与颜色用同一规则
                    key: avatarKey,
                    size: 36
                )

                VStack(alignment: .leading, spacing: 2) {
                    Text(preferredName)
                        .font(.subheadline).fontWeight(.semibold)
                        .foregroundStyle(.primary)
                        .lineLimit(1)
                        .truncationMode(.tail)

                    Text(timeText)
                        .font(.caption)
                        .foregroundStyle(.secondary)
                }

                Spacer(minLength: 8)

                Menu {
                    Button { print("Follow tapped") }  label: {
                        Label("Follow", systemImage: "person.badge.plus")
                    }
                    Button(role: .destructive) { print("Block tapped") } label: {
                        Label("Block", systemImage: "hand.raised.fill")
                    }
                    Divider()
                    Button { print("Share tapped") }  label: {
                        Label("Share", systemImage: "square.and.arrow.up")
                    }
                    Button { print("Report tapped") } label: {
                        Label("Report", systemImage: "exclamationmark.bubble")
                    }
                } label: {
                    Image(systemName: "ellipsis")
                        .font(.subheadline)
                        .foregroundStyle(.secondary)
                        .contentShape(Rectangle())
                }
            }

            // 正文
            if !post.content.isEmpty {
                Text(post.content)
                    .font(.body)
                    .foregroundStyle(.primary)
                    .multilineTextAlignment(.leading)
                    .lineSpacing(2)
                    .contentShape(Rectangle())
                    .overlay(
                        NavigationLink(value: post.id) {
                            Rectangle().opacity(0.001)
                        }
                        .buttonStyle(.plain)
                    )
            }

            // 底部操作栏
            HStack(spacing: 18) {
                Button(action: onLike) {
                    likeLabel(liked: post.liked, count: post.likes)
                }.buttonStyle(.plain)

                Button(action: onRepost) {
                    Label("\(PostCell.pretty(post.reposts))", systemImage: "rectangle.on.rectangle.angled")
                }
                .foregroundStyle(.secondary)
                .buttonStyle(.plain)

                Button(action: onReply) {
                    Label("\(PostCell.pretty(post.commentsCount))", systemImage: "text.bubble")
                }
                .foregroundStyle(.secondary)
                .buttonStyle(.plain)

                Spacer()
            }
            .font(.subheadline)
            .foregroundStyle(.secondary)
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
        .padding(.vertical, 4)
    }

    private static func pretty(_ n: Int) -> String {
        switch n {
        case ..<1000: return "\(n)"
        case 1000..<10_000: return String(format: "%.1fk", Double(n) / 1000.0)
        default: return String(format: "%.1fW", Double(n) / 10_000.0)
        }
    }

    @ViewBuilder
    private func likeLabel(liked: Bool, count: Int) -> some View {
        let label = Label("\(PostCell.pretty(count))", systemImage: liked ? "heart.fill" : "heart")
        if #available(iOS 17.0, *) {
            label.symbolEffect(.bounce, value: liked)
        } else {
            label
                .scaleEffect(liked ? 1.08 : 1.0)
                .animation(.spring(response: 0.25, dampingFraction: 0.6, blendDuration: 0.2), value: liked)
        }
    }
}
