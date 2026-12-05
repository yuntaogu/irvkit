// Features/Profile/ProfileService.swift
import UIKit

struct MeResponse: Decodable {
    let ok: Bool
    let data: MeData?
}

struct MeData: Decodable {
    let id: Int
    let handle: String
    let displayName: String?
    let bio: String?
    let avatarUrl: String?
}

final class ProfileService {
    private let api: APIClient
    private let tokenStore: KeychainTokenStore
    private let session: AppSession
    private let uploader = FileUploadService()

    init(api: APIClient, tokenStore: KeychainTokenStore, session: AppSession) {
        self.api = api
        self.tokenStore = tokenStore
        self.session = session
    }

    // MARK: - 错误类型
    enum AppError: Error {
        case encodeImageFailed
    }

    /// 拉取当前用户资料
    func fetchMe() async throws -> MeData {
        let req = HTTPRequest(.GET, API.Users.me)  // 约定: "/me"
        let res: MeResponse = try await api.send(req)
        guard res.ok, let data = res.data else {
            throw APIError.http(400, Data())
        }
        //        print("----------", data)
        return data
    }

    final class ProfileService {

        private var client = APIClient.shared  // ✅ 修复 “Cannot find 'client' in scope”
        private let session: AppSession

        private let store = KeychainTokenStore()
        init(client: APIClient = .shared, session: AppSession) {
            self.client = client
            self.session = session
        }
    }

    // MARK: - 上传头像（multipart/form-data）
    @MainActor
    func uploadAvatar(image: UIImage, hud: HUDCenter) async {
        do {
            try await hud.task(
                loading: "Uploading avatar…",
                success: "Avatar updated"
            ) {
                do {
                    try await uploader.uploadImage(image, to: API.Users.avatar)
                    await MainActor.run {
                        session.bumpAvatarVersion()
                    }
                } catch let APIError.http(code, data) {
                    let body = String(data: data, encoding: .utf8)
                        ?? "(non-utf8 \(data.count) bytes)"
                    throw NSError(
                        domain: "UploadAvatar",
                        code: code,
                        userInfo: [
                            NSLocalizedDescriptionKey:
                                "Upload failed (\(code))\n\(body)"
                        ]
                    )
                } catch {
                    throw error
                }
            }
        } catch {
            print("Upload avatar failed:", error)
        }
    }

    private func makeMultipart(
        field: String,
        fileName: String,
        mime: String,
        data: Data,
        boundary: String
    ) -> Data {
        var body = Data()
        body.append("--\(boundary)\r\n".data)
        body.append(
            "Content-Disposition: form-data; name=\"\(field)\"; filename=\"\(fileName)\"\r\n"
                .data
        )
        body.append("Content-Type: \(mime)\r\n\r\n".data)
        body.append(data)
        body.append("\r\n--\(boundary)--\r\n".data)
        return body
    }

    func updateDisplayName(_ name: String) async throws {
        // 调用统一接口，只更新 display_name 字段
        try await updateProfile(displayName: name, bio: nil)
    }

    func updateBio(_ bio: String) async throws {
        // 调用统一接口，只更新 bio 字段
        try await updateProfile(displayName: nil, bio: bio)
    }

    func updateProfile(displayName: String?, bio: String?) async throws {
        // 构造请求
        var req = HTTPRequest(.PUT, API.Users.me)
        req.headers["Content-Type"] = "application/json"

        // 构造请求体（只传非空字段）
        var body: [String: String] = [:]
        if let name = displayName?.trimmingCharacters(
            in: .whitespacesAndNewlines
        ), !name.isEmpty {
            body["display_name"] = name
        }
        if let bio = bio?.trimmingCharacters(in: .whitespacesAndNewlines),
            !bio.isEmpty
        {
            body["bio"] = bio
        }

        req.body = try JSONEncoder().encode(body)

        // ⚙️ 调试输出请求信息
        #if DEBUG
            print("➡️ [PUT] /api/v1/me")
            print("Headers:", req.headers)
            print(
                "Body:",
                String(data: req.body!, encoding: .utf8) ?? "(invalid utf8)"
            )
        #endif

        do {
            // 发送请求（通用 APIClient）
            let (data, resp) = try await api.rawSend(req)
            #if DEBUG
                print(
                    "Response status:",
                    (resp as HTTPURLResponse).statusCode
                )
                print(
                    "Response body:",
                    String(data: data, encoding: .utf8) ?? "(binary)"
                )
            #endif

            // 尝试解析
            struct GenericResponse: Decodable { let ok: Bool }
            let res = try JSONDecoder().decode(GenericResponse.self, from: data)
            guard res.ok else { throw APIError.http(400, data) }
        } catch {
            #if DEBUG
                print("Network or decode error:", error)
            #endif
            throw error
        }
    }
}

extension String { fileprivate var data: Data { Data(utf8) } }
