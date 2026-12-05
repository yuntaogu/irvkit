//
//  PostModels.swift
//  Irvkit
//

import Foundation

// MARK: - Core models (严格对齐 DB 字段)

/// posts
struct Post: Identifiable, Codable, Equatable {
    let id: Int64
    var author: UserSummary
    var content: String
    var images: [URL]? = nil
    var likes: Int = 0
    var liked: Bool = false
    var commentsCount: Int = 0
    var reposts: Int = 0
    var createdAt: Date
}

fileprivate struct SocialPostRow: Decodable {
    let id: Int64
    let userId: Int
    let content: String
    let likes: Int
    let reposts: Int
    let status: Int
    let repliesCount: Int
    let createdAt: String   // "yyyy-MM-dd HH:mm:ss"
}

extension Post {
    fileprivate static func fromRow(_ r: SocialPostRow, using df: DateFormatter) -> Post {
        let date = df.date(from: r.createdAt) ?? Date()
        let author = UserSummary(id: r.userId, handle: "user\(r.userId)", displayName: nil, avatarUrl: nil)
        return Post(id: r.id, author: author, content: r.content, images: nil,
                    likes: r.likes, liked: false, commentsCount: r.repliesCount, reposts: r.reposts, createdAt: date)
    }
}

/// social_comments
struct Comment: Identifiable, Codable, Equatable {
    let id: Int64            // social_comments.id
    let postId: Int64        // social_comments.post_id
    let userId: Int64        // social_comments.user_id
    let content: String      // social_comments.content
    let createdAt: Date      // social_comments.created_at
    let status: Int          // social_comments.status (tinyint)

    // 可选冗余
    var author: UserSummary? = nil
}

/// social_reposts
struct Repost: Identifiable, Codable, Equatable {
    let id: Int64            // social_reposts.id
    let userId: Int64        // social_reposts.user_id
    let postId: Int64        // social_reposts.post_id
    let comment: String?     // social_reposts.comment (nullable)
    let createdAt: Date      // social_reposts.created_at

    // 可选冗余
    var user: UserSummary? = nil
}

// MARK: - Pagination wrapper（保持不变）

struct Page<T: Decodable>: Decodable {
    let items: [T]
    let nextCursor: String?   // 后端若返回 offset/nextKey，也能适配
}
