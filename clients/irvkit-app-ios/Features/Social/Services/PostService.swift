import Foundation

private enum SocialAPI {
    static let base = "/social"
}

// MARK: - Repository

protocol PostRepository {
    func fetchFeed(cursor: String?, limit: Int) async throws -> CursorPage<Post>
    func createPost(content: String, imageIds: [String]?) async throws -> Post
    func toggleLike(postId: Int64) async throws
    func fetchComments(postId: Int64, cursor: String?, limit: Int) async throws -> CursorPage<Comment>
    func createComment(postId: Int64, content: String) async throws -> Comment
    func repost(postId: Int64, comment: String?) async throws -> Repost
    func listReposts(postId: Int64, cursor: String?, limit: Int) async throws -> Page<Repost>
    func fetchPost(postId: Int64) async throws -> Post
    func fetchPostBundle(postId: Int64) async throws -> (post: Post, comments: Page<Comment>)
}

final class PostService: PostRepository {
    private let api = APIClient.shared
    private let session: AppSession

    init(session: AppSession) {
        self.session = session
    }

    // 统一的 MySQL DATETIME 解析器
    private static let mysqlDateFormatter: DateFormatter = {
        let df = DateFormatter()
        df.locale = Locale(identifier: "en_US_POSIX")
        df.timeZone = TimeZone(secondsFromGMT: 0)
        df.dateFormat = "yyyy-MM-dd HH:mm:ss"
        return df
    }()

    // MARK: - Avatar URL normalize
    // MARK: - Avatar URL normalize（修正“文件名样式”导致的 404）
    private func buildAvatarURL(raw: String?, userId: Int, bust: Int? = nil) -> String? {

        // 兜底：稳定路由 /api/v1/users/{id}/avatar
        func fallbackURL(_ uid: Int) -> URL? {
            URL(string: "/api/v1/users/\(uid)/avatar", relativeTo: api.baseURL)?.absoluteURL
        }

        // 统一追加的查询参数
        func appendQuery(_ url: URL, bust: Int?) -> URL? {
            guard var comps = URLComponents(url: url, resolvingAgainstBaseURL: true) else { return url }
            var items = comps.queryItems ?? []
            items.append(URLQueryItem(name: "format", value: "jpeg"))
            if let b = bust { items.append(URLQueryItem(name: "v", value: String(b))) }
            comps.queryItems = items
            return comps.url
        }

        // 1) 绝对 URL（http/https）
        if let s = raw, let abs = URL(string: s), abs.scheme != nil {
            guard var comps = URLComponents(url: abs, resolvingAgainstBaseURL: false) else {
                return appendQuery(fallbackURL(userId)!, bust: bust)?.absoluteString
            }
            // /users/... → /api/v1/users/...
            if comps.path.hasPrefix("/users/") && comps.path.hasPrefix("/api/") == false {
                comps.path = "/api/v1" + comps.path
            }
            guard let normalized = comps.url else {
                return appendQuery(fallbackURL(userId)!, bust: bust)?.absoluteString
            }
            return appendQuery(normalized, bust: bust)?.absoluteString
        }

        // 2) 相对路径：/users/... 或 /api/...
        if let s = raw, !s.isEmpty {
            if s.hasPrefix("/users/") || s.hasPrefix("users/") {
                let path = s.hasPrefix("/") ? s : ("/" + s)
                let full = URL(string: "/api/v1" + path, relativeTo: api.baseURL)!.absoluteURL
                return appendQuery(full, bust: bust)?.absoluteString
            }
            if s.hasPrefix("/api/") {
                let full = URL(string: s, relativeTo: api.baseURL)!.absoluteURL
                return appendQuery(full, bust: bust)?.absoluteString
            }
            // ⚠️ 裸文件名（例如 xxx.webp）或其他未知形式 → 直接走兜底
            if let fb = fallbackURL(userId) {
                return appendQuery(fb, bust: bust)?.absoluteString
            }
            return nil
        }

        // 3) 完全没有 → 兜底
        if let fb = fallbackURL(userId) {
            return appendQuery(fb, bust: bust)?.absoluteString
        }
        return nil
    }

    // MARK: - Feed

    // GET /api/v1/social/posts
    func fetchFeed(cursor: String?, limit: Int) async throws -> CursorPage<Post> {
        // 把 cursor 当成“页码”，nil -> 第 1 页
        let page = max(1, Int(cursor ?? "1") ?? 1)

        // ✅ 用 page + limit，而不是 cursor
        let req = HTTPRequest.get("\(SocialAPI.base)/posts")
            .withQuery([
                URLQueryItem(name: "page",  value: "\(page)"),
                URLQueryItem(name: "limit", value: "\(limit)")
            ])

        let (data, resp) = try await api.rawSend(req)
        let http = HTTPResponse(
            status: resp.statusCode,
            headers: resp.allHeaderFields,
            data: data
        )

        #if DEBUG
        print("HTTP \(resp.statusCode) \(req.path)\nBODY:", http.text)
        #endif

        // 0) 如果已经是 Page<Post>，直接用
        if let page = try? http.decodeJSON(CursorPage<Post>.self, decoder: api.jsonDecoder) {
            return page
        }

        // 1) 统一行结构（全部可选，避免因为个别字段缺失而解码失败）
        struct RowAuthor: Decodable {
            let id: Int?
            let handle: String?
            let displayName: String?
            let avatar: String?
        }
        struct Row: Decodable {
            // 主字段（允许双命名）
            let id: Int64?
            let user_id: Int?
            let userId: Int?
            let content: String?
            let likes: Int?
            let reposts: Int?
            let status: Int?
            let replies_count: Int?
            let repliesCount: Int?
            let created_at: String?
            let createdAt: String?

            // 扁平 join 字段
            let user_handle: String?
            let displayName: String?
            let avatar: String?
            let avatar_url: String?

            // 嵌套作者
            let author: RowAuthor?
        }

        // 2) 多形态容器
        struct ItemsWrap: Decodable { let items: [Row]? }
        struct DataWrap: Decodable { let data: [Row]? }
        struct PostsWrap: Decodable { let posts: [Row]? }

        // 3) 尝试依次解出 rows
        let rows: [Row] = (
            (try? http.decodeJSON([Row].self, decoder: api.jsonDecoder)) ??
            (try? http.decodeJSON(ItemsWrap.self, decoder: api.jsonDecoder).items) ??
            (try? http.decodeJSON(DataWrap.self,  decoder: api.jsonDecoder).data)  ??
            (try? http.decodeJSON(PostsWrap.self, decoder: api.jsonDecoder).posts)
        ) ?? []

        // 4) 映射为 Post（稳健兜底）
        let items: [Post] = rows.compactMap { r in
            // 基础兜底
            let pid  = r.id ?? 0
            let uid  = r.userId ?? r.user_id ?? 0
            let text = r.content ?? ""
            let likes = r.likes ?? 0
            let reposts = r.reposts ?? 0
            let replies = r.repliesCount ?? r.replies_count ?? 0
            let createdStr = r.createdAt ?? r.created_at ?? ""

            // 作者信息（author > 扁平）
            let handle = r.author?.handle ?? r.user_handle ?? (uid > 0 ? "user\(uid)" : "")
            let display = r.author?.displayName
            let avatarRaw = r.author?.avatar ?? r.avatar_url ?? r.avatar

            let author = UserSummary(
                id: r.author?.id ?? uid,
                handle: handle,
                displayName: display,
                avatarUrl: buildAvatarURL(raw: avatarRaw, userId: uid)
            )

            let created = PostService.mysqlDateFormatter.date(from: createdStr) ?? Date()

            return Post(
                id: pid,
                author: author,
                content: text,
                images: nil,
                likes: likes,
                liked: false,
                commentsCount: replies,
                reposts: reposts,
                createdAt: created
            )
        }

        // 关键：前端自己决定有没有“下一页”
        // 规则：这一页拿到的数量 == limit，就认为“可能还有下一页”
        let nextCursor: String?
        if items.count == limit {
            nextCursor = String(page + 1)   // 下一页页码
        } else {
            nextCursor = nil                // 没有更多数据了
        }

        return CursorPage(items: items, nextCursor: nextCursor)
    }

    // POST /api/v1/social/posts
    func createPost(content: String, imageIds: [String]?) async throws -> Post {
        var req = HTTPRequest.post("\(SocialAPI.base)/posts")
        req.setJSONBody(["content": content, "imageIds": imageIds ?? []])

        // 只要返回 2xx 就算成功；能解就解，解不了也别当错
        let (data, resp) = try await api.rawSend(req)
        let http = HTTPResponse(status: resp.statusCode, headers: resp.allHeaderFields, data: data)

        // 1) 尝试直解 Post
        if let direct = try? http.decodeJSON(Post.self, decoder: api.jsonDecoder) {
            return direct
        }

        // 2) 尝试 { ok, data }
        struct Env<T: Decodable>: Decodable { let ok: Bool; let data: T? }
        if let env = try? api.jsonDecoder.decode(Env<Post>.self, from: data),
           env.ok
        {
            if let p = env.data { return p }
            // ok=true 但没有 data：视为成功（部分后端只返回 ok）
        }

        // 3) 兼容空体/纯 ok 的成功响应
        if (200...299).contains(resp.statusCode) {
            // 由于调用处并不使用返回的 Post，这里给一个占位对象即可
            // 有 AppSession，可用当前用户来合成 author；拿不到就给最小占位
            let author = UserSummary(id: 0, handle: "", displayName: nil, avatarUrl: nil)
            return Post(
                id: Int64(Date().timeIntervalSince1970 * 1000),
                author: author,
                content: content,
                images: nil,
                likes: 0,
                liked: false,
                commentsCount: 0,
                reposts: 0,
                createdAt: Date()
            )
        }

        // 4) 非 2xx 当错误抛出
        throw APIError.http(resp.statusCode, data)
    }

    // POST /api/v1/social/posts/{id}/like
    func toggleLike(postId: Int64) async throws {
        let req = HTTPRequest(.POST, "\(SocialAPI.base)/posts/\(postId)/like")
        try await api.sendVoid(req)
    }

    // GET /api/v1/social/posts/{id}/comments
    func fetchComments(postId: Int64, cursor: String?, limit: Int) async throws -> CursorPage<Comment> {

        // cursor 实际上是下一页页码，nil → 第 1 页
        let page = max(1, Int(cursor ?? "1") ?? 1)

        let req = HTTPRequest.get("\(SocialAPI.base)/posts/\(postId)/comments")
            .withQuery([
                URLQueryItem(name: "page", value: "\(page)"),
                URLQueryItem(name: "limit", value: "\(limit)")
            ])

        let (data, resp) = try await api.rawSend(req)
        let http = HTTPResponse(status: resp.statusCode,
                                headers: resp.allHeaderFields,
                                data: data)

        #if DEBUG
        print("COMMENTS HTTP \(resp.statusCode) \(req.path)\nBODY:", http.text)
        #endif

        // 尝试直接解成 CursorPage<Comment>
        if let page = try? http.decodeJSON(CursorPage<Comment>.self,
                                           decoder: api.jsonDecoder) {
            return page
        }

        // 否则按兼容逻辑解 rows（原逻辑可能类似 feed）
        struct Row: Decodable {
            let id: Int64?
            let user_id: Int?
            let content: String?
            let created_at: String?
            let author: CommentAuthor?
        }

        struct CommentAuthor: Decodable {
            let id: Int?
            let handle: String?
            let displayName: String?
            let avatar: String?
        }

        struct ItemsWrap: Decodable { let items: [Row]? }
        struct DataWrap: Decodable  { let data: [Row]? }

        let rows: [Row] = (
            (try? http.decodeJSON([Row].self, decoder: api.jsonDecoder)) ??
            (try? http.decodeJSON(ItemsWrap.self, decoder: api.jsonDecoder).items) ??
            (try? http.decodeJSON(DataWrap.self, decoder: api.jsonDecoder).data)
        ) ?? []

        let items: [Comment] = rows.compactMap { r -> Comment? in
            // 没有 id 的行丢弃
            guard let id = r.id else { return nil }

            // createdAt 兜底
            let created = PostService.mysqlDateFormatter
                .date(from: r.created_at ?? "") ?? Date()

            // Comment.userId 是 Int64，这里要做一次转换
            let userId = Int64(r.user_id ?? 0)

            // 构造作者信息，沿用 Post 里已经在用的 UserSummary 类型
            let authorSummary: UserSummary? = {
                guard let a = r.author else { return nil }
                return UserSummary(
                    id: a.id ?? (r.user_id ?? 0),
                    handle: a.handle ?? "",
                    displayName: a.displayName,
                    avatarUrl: a.avatar
                )
            }()

            // ⚠️ 注意：参数标签和类型都要和 Comment 的定义一致
            return Comment(
                id: id,
                postId: postId,
                userId: userId,
                content: r.content ?? "",
                createdAt: created,
                status: 1,               // 没有就给个默认状态，例如 1
                author: authorSummary
            )
        }

        // 前端自行判断是否还有下一页
        let nextCursor: String? = (items.count == limit) ? String(page + 1) : nil

        return CursorPage(items: items, nextCursor: nextCursor)
    }

    func createComment(postId: Int64, content raw: String) async throws -> Comment {
        let text = raw.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !text.isEmpty else {
            throw APIError.http(400, Data(#"{"ok":false,"error":"Empty content"}"#.utf8))
        }

        var req = HTTPRequest(.POST, "/social/posts/\(postId)/comments")
        try req.setJSONBody(["content": text])

        let (data, resp) = try await api.rawSend(req)

        struct Env<T: Decodable>: Decodable { let ok: Bool; let data: T? }
        let env = try api.jsonDecoder.decode(Env<Comment>.self, from: data)
        guard env.ok, let comment = env.data else {
            throw APIError.http(resp.statusCode, data)
        }
        return comment
    }

    // MARK: - Repost
    func repost(postId: Int64, comment: String?) async throws -> Repost {
        var req = HTTPRequest(.POST, "/social/posts/\(postId)/repost")
        if let c = comment?.trimmingCharacters(in: .whitespacesAndNewlines), !c.isEmpty {
            try req.setJSONBody(["comment": c])
        }
        let (data, resp) = try await api.rawSend(req)
        struct Env<T: Decodable>: Decodable { let ok: Bool; let data: T? }
        let env = try api.jsonDecoder.decode(Env<Repost>.self, from: data)
        guard env.ok, let obj = env.data else { throw APIError.http(resp.statusCode, data) }
        return obj
    }

    func listReposts(postId: Int64, cursor: String?, limit: Int) async throws -> Page<Repost> {
        var req = HTTPRequest(.GET, "\(SocialAPI.base)/posts/\(postId)/reposts")
        if let c = cursor {
            req = req.withQuery([URLQueryItem(name: "cursor", value: c)])
        }
        req = req.withQuery([URLQueryItem(name: "limit", value: "\(limit)")])
        return try await api.send(req, as: Page<Repost>.self)
    }

    // MARK: - Post (单贴)

    func fetchPost(postId: Int64) async throws -> Post {
        let req = HTTPRequest(.GET, "/social/post/\(postId)")
        let (data, resp) = try await api.rawSend(req)
        let http = HTTPResponse(status: resp.statusCode, headers: resp.allHeaderFields, data: data)

        if let direct = try? http.decodeJSON(Post.self, decoder: api.jsonDecoder) {
            return direct
        }

        struct Env<T: Decodable>: Decodable { let ok: Bool; let data: T? }
        if let env = try? api.jsonDecoder.decode(Env<Post>.self, from: data),
           env.ok, let p = env.data { return p }

        struct Row: Decodable {
            let id: Int64
            let userId: Int
            let content: String
            let likes: Int
            let reposts: Int
            let status: Int
            let repliesCount: Int
            let createdAt: String
            let user_handle: String?
            let user_display: String?
            let avatar: String?
        }

        if let r = try? http.decodeJSON(Row.self, decoder: api.jsonDecoder) {
            let date = Self.mysqlDateFormatter.date(from: r.createdAt) ?? Date()
            let author = UserSummary(
                id: r.userId,
                handle: r.user_handle ?? "user\(r.userId)",
                displayName: r.user_display,
                avatarUrl: buildAvatarURL(raw: r.avatar, userId: r.userId)
            )
            return Post(id: r.id, author: author, content: r.content, images: nil,
                        likes: r.likes, liked: false, commentsCount: r.repliesCount,
                        reposts: r.reposts, createdAt: date)
        }

        if let envRow = try? api.jsonDecoder.decode(Env<Row>.self, from: data),
           envRow.ok, let r = envRow.data {
            let date = Self.mysqlDateFormatter.date(from: r.createdAt) ?? Date()
            let author = UserSummary(
                id: r.userId,
                handle: r.user_handle ?? "user\(r.userId)",
                displayName: r.user_display,
                avatarUrl: buildAvatarURL(raw: r.avatar, userId: r.userId)
            )
            return Post(id: r.id, author: author, content: r.content, images: nil,
                        likes: r.likes, liked: false, commentsCount: r.repliesCount,
                        reposts: r.reposts, createdAt: date)
        }

        throw APIError.http(resp.statusCode, data)
    }

    // 解析 { ok, data: { post, comments, next_cursor, has_more } }
    func fetchPostBundle(postId: Int64) async throws -> (post: Post, comments: Page<Comment>) {
        let req = HTTPRequest(.GET, "/social/post/\(postId)")
        let (data, resp) = try await api.rawSend(req)

        #if DEBUG
        print("HTTP \(resp.statusCode) \(req.path)\nBODY:", String(data: data, encoding: .utf8) ?? "")
        #endif

        guard
            let root = try? JSONSerialization.jsonObject(with: data) as? [String: Any],
            let dataObj = root["data"] as? [String: Any],
            let postObj = dataObj["post"] as? [String: Any]
        else {
            throw APIError.http(resp.statusCode, data)
        }

        // author
        let authorObj = (postObj["author"] as? [String: Any]) ?? [:]
        let authorId = authorObj["id"] as? Int ?? (postObj["user_id"] as? Int ?? 0)
        let author = UserSummary(
            id: authorId,
            handle: authorObj["handle"] as? String ?? "",
            displayName: authorObj["display_name"] as? String,
            avatarUrl: buildAvatarURL(raw: authorObj["avatar"] as? String, userId: authorId)
        )
        
        // post
        let df = Self.mysqlDateFormatter
        let createdAtStr = (postObj["created_at"] as? String) ?? ""
        let post = Post(
            id: (postObj["id"] as? NSNumber)?.int64Value ?? 0,
            author: author,
            content: postObj["content"] as? String ?? "",
            images: nil,
            likes: postObj["likes"] as? Int ?? 0,
            liked: false,
            commentsCount: postObj["replies_count"] as? Int ?? 0,
            reposts: postObj["reposts"] as? Int ?? 0,
            createdAt: df.date(from: createdAtStr) ?? Date()
        )

        // comments
        let rawComments = (dataObj["comments"] as? [[String: Any]]) ?? []
        let comments: [Comment] = rawComments.compactMap { c in
            let u = (c["user"] as? [String: Any]) ?? [:]
            let uid = u["id"] as? Int ?? (c["user_id"] as? Int ?? 0)
            let uSummary = UserSummary(
                id: uid,
                handle: u["handle"] as? String ?? "",
                displayName: u["display_name"] as? String,
                avatarUrl: buildAvatarURL(raw: u["avatar"] as? String, userId: uid)
            )
            let createdStr = c["created_at"] as? String ?? ""
            return Comment(
                id: (c["id"] as? NSNumber)?.int64Value ?? 0,
                postId: (c["post_id"] as? NSNumber)?.int64Value ?? postId,
                userId: Int64(uid),
                content: c["content"] as? String ?? "",
                createdAt: df.date(from: createdStr) ?? Date(),
                status: c["status"] as? Int ?? 1,
                author: uSummary
            )
        }

        let page = Page(items: comments, nextCursor: dataObj["next_cursor"] as? String)
        return (post, page)
    }
}
