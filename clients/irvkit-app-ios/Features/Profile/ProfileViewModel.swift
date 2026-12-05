// Features/Profile/ProfileViewModel.swift
internal import Combine
import PhotosUI
import SwiftUI
import ImageIO   // ✅ 为 ImageIO 解码 WebP

@MainActor
final class ProfileViewModel: ObservableObject {
    // MARK: - Input / Preview
    @Published var pickedItem: PhotosPickerItem?
    @Published var pickedImage: UIImage?

    // 上传成功后，优先本地覆盖显示
    @Published var localAvatar: UIImage?

    // 后端返回的头像地址（可能是绝对或相对，Service 已处理为可请求 URL）
    @Published var remoteAvatarURL: URL?

    /// 用于强制刷新头像（View 里可将其作为 bust 参数或 .id）
    @Published var avatarVersion: Int = 0
    
    private let avatarBustKey = "nk.avatar.bust" // 持久化 key

    // MARK: - Form fields
    @Published var displayName: String = ""
    @Published var bio: String = ""

    // MARK: - States
    @Published var isUploading = false
    @Published var isSavingName = false
    @Published var isSavingBio = false
    @Published var isLoading = false

    // 旧的信息字段（如果其他地方还在用就保留；否则可以删掉）
    @Published var nameInfo: String?
    @Published var nameError: String?
    @Published var bioInfo: String?
    @Published var bioError: String?
    @Published var errorMsg: String?

    // MARK: - Deps
    private let service: ProfileService
    private let hud: HUDCenter

    private var hasLoadedOnce = false

    init(service: ProfileService, hud: HUDCenter) {
        self.service = service
        self.hud = hud
        self.avatarVersion = UserDefaults.standard.integer(forKey: avatarBustKey)
    }

    // 首次进入时保证拉取一次（保留以兼容旧用法）
    func ensureLoaded() async {
        guard !hasLoadedOnce else { return }
        hasLoadedOnce = true
        await load(showHUD: true)
    }

    // MARK: - Load / Refresh
    /// 从 /me 拉取并回填（带重入保护）
    func load(showHUD: Bool = true) async {
        if isLoading { return }  // 重入保护
        isLoading = true
        defer { isLoading = false }

        if showHUD {
            hud.show(.init(style: .loading, level: .info, text: "Loading…", duration: nil))
        }
        defer { if showHUD { hud.dismiss() } }

        do {
            let me = try await service.fetchMe()

            displayName = me.displayName ?? ""
            bio = me.bio ?? ""

            if let s = me.avatarUrl, let url = buildAvatarURL(from: s) {
                remoteAvatarURL = url
                // 主动拉取并解码（兼容 WebP），确保 App 端能显示
                await fetchAndFillLocalAvatar(from: url)
            } else {
                remoteAvatarURL = nil
                localAvatar = nil
            }

            if showHUD { hud.success("Up to date") }
        } catch {
            if showHUD { hud.error(HUDCenter.humanizeError(error)) }
        }
    }

    // MARK: - Photos picker
    func onPickChanged() {
        Task {
            if let item = pickedItem,
               let data = try? await item.loadTransferable(type: Data.self),
               let img = UIImage(data: data) {
                pickedImage = img
            }
        }
    }

    // MARK: - Helpers (URL 构造 + 解码 WebP)
    /// 把 me.avatarUrl 规范成可显示的最终 URL：
    /// - 若缺少 /api/v1 前缀则自动补齐；
    /// - 追加 format=jpeg（服务器支持时优先回 JPEG）；
    /// - 追加 v=avatarVersion 做 cache-busting。
    private func buildAvatarURL(from s: String) -> URL? {
        // 1) 绝对 URL
        if let abs = URL(string: s), abs.scheme != nil {
            guard var comps = URLComponents(url: abs, resolvingAgainstBaseURL: false) else { return abs }

            // 与 API.base 同域时，若路径是旧版 /users/... 则重写为 /api/v1/users/...
            if let baseHost = API.base.host,
               comps.host == baseHost,
               comps.path.hasPrefix("/users/"),
               comps.path.hasPrefix("/api/") == false {
                comps.path = "/api/v1" + comps.path
            }

            // 追加协商与 cache-bust
            var items = comps.queryItems ?? []
            items.append(URLQueryItem(name: "format", value: "jpeg"))
            items.append(URLQueryItem(name: "v", value: String(avatarVersion)))
            comps.queryItems = items
            return comps.url
        }

        // 2) 相对路径：补 /api/v1
        let path = s.hasPrefix("/api/") ? s : ("/api/v1" + (s.hasPrefix("/") ? s : "/\(s)"))
        guard let baseURL = URL(string: path, relativeTo: API.base)?.absoluteURL,
              var comps = URLComponents(url: baseURL, resolvingAgainstBaseURL: true) else { return nil }

        var items = comps.queryItems ?? []
        items.append(URLQueryItem(name: "format", value: "jpeg"))
        items.append(URLQueryItem(name: "v", value: String(avatarVersion)))
        comps.queryItems = items
        return comps.url
    }

    /// 尝试拉取头像：先带 Accept: image/jpeg；
    /// 若服务端回 JSON/404 或解码失败，再自动尝试把路径改为 /api/v1/... 再拉一次。
    private func fetchAndFillLocalAvatar(from url: URL) async {
        // 内部工具：如果路径是 /users/... 则返回 /api/v1/users/... 的备用 URL
        func altAPIv1URL(from url: URL) -> URL? {
            guard var comps = URLComponents(url: url, resolvingAgainstBaseURL: false) else { return nil }
            if comps.path.hasPrefix("/users/") && comps.path.hasPrefix("/api/") == false {
                comps.path = "/api/v1" + comps.path
                return comps.url
            }
            return nil
        }

        do {
            // 第一次：带 Accept 协商 JPEG
            var req = URLRequest(url: url)
            req.setValue("image/jpeg", forHTTPHeaderField: "Accept")
            let (data1, resp1Any) = try await URLSession.shared.data(for: req)
            let resp1 = resp1Any as? HTTPURLResponse
            let ct1 = resp1?.value(forHTTPHeaderField: "Content-Type") ?? ""

            if let img = decodeImage(data: data1) {
                self.localAvatar = img
                return
            }

            // 如果返回的是 JSON/404，很可能是旧路由；尝试 /api/v1 备用地址
            if ct1.contains("application/json") || (resp1?.statusCode ?? 200) >= 400,
               let alt = altAPIv1URL(from: url) {
                var req2 = URLRequest(url: alt)
                req2.setValue("image/jpeg", forHTTPHeaderField: "Accept")
                let (data2, _) = try await URLSession.shared.data(for: req2)
                if let img2 = decodeImage(data: data2) {
                    self.localAvatar = img2
                    return
                }
                // 再无头兜底一次
                let (data3, _) = try await URLSession.shared.data(from: alt)
                if let img3 = decodeImage(data: data3) {
                    self.localAvatar = img3
                    return
                }
            }

            // 最后兜底：对原 URL 再无头拉一次（有些服务端不认 Accept）
            let (data4, _) = try await URLSession.shared.data(from: url)
            if let img4 = decodeImage(data: data4) {
                self.localAvatar = img4
                return
            }

            #if DEBUG
            print("Avatar decode failed (all tries):", url.absoluteString,
                  "content-type#1:", ct1, "status#1:", resp1?.statusCode ?? -1)
            #endif
        } catch {
            #if DEBUG
            print("Avatar fetch failed:", error.localizedDescription, url.absoluteString)
            #endif
        }
    }

    private func decodeImage(data: Data) -> UIImage? {
        // 优先用 ImageIO（iOS 14+ 支持 WebP 静态图）
        if let src = CGImageSourceCreateWithData(data as CFData, nil),
           CGImageSourceGetCount(src) > 0,
           let cgimg = CGImageSourceCreateImageAtIndex(src, 0, nil) {
            return UIImage(cgImage: cgimg)
        }
        return UIImage(data: data)
    }


    // MARK: - Actions
    /// 上传头像：成功后立刻用本地图覆盖显示；再根据需要回读 /me
    @MainActor
    func uploadAvatar() async {
        guard let img = pickedImage else { return }
        isUploading = true
        defer { isUploading = false }

        hud.showLoading("Uploading avatar…")
        await service.uploadAvatar(image: img, hud: hud)   // 若 service 不接收 hud，就去掉 hud 参数

        // 本地优先显示
        localAvatar = img
        pickedImage = nil

        // ✅ 用时间戳作为新的 bust，并持久化，避免重启后回到旧缓存
        let newBust = Int(Date().timeIntervalSince1970)
        avatarVersion = newBust
        UserDefaults.standard.set(newBust, forKey: avatarBustKey)

        // 重新拉 /me，用新的 ?v=bust 生成 URL
        await load(showHUD: false)
        hud.showSuccess("Avatar updated")
    }

    /// 保存昵称
    func saveDisplayName() async {
        let trimmed = displayName.trimmingCharacters(in: .whitespacesAndNewlines)
        guard !trimmed.isEmpty else {
            nameError = "Display name cannot be empty"
            hud.error("Display name cannot be empty")
            return
        }

        isSavingName = true
        nameError = nil
        defer { isSavingName = false }

        do {
            try await hud.task(loading: "Saving…", success: "Saved") {
                try await service.updateDisplayName(trimmed)
            }
            nameError = nil
            await load(showHUD: false)
        } catch {
            nameError = HUDCenter.humanizeError(error)
        }
    }

    /// 保存 Bio
    func saveBio() async {
        isSavingBio = true
        bioError = nil
        defer { isSavingBio = false }

        do {
            try await hud.task(loading: "Saving…", success: "Saved") {
                try await service.updateBio(bio)
            }
            bioError = nil
            await load(showHUD: false)
        } catch {
            bioError = HUDCenter.humanizeError(error)
        }
    }

    deinit {
        #if DEBUG
        print("ProfileViewModel deinit")
        #endif
    }
}
