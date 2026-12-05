// Features/Settings/SettingsService.swift
import Foundation

final class SettingsService {
    //    private let client: APIClient
    private let client = APIClient.shared

    init() {}

    struct ChangePasswordRequest: Codable {
        let oldPassword: String
        let newPassword: String
    }
    struct GenericResponse: Codable { let ok: Bool }

    func changePassword(old: String, new: String) async throws {
        var req = HTTPRequest(.PUT, API.Users.changePassword)
        req.headers["Content-Type"] = "application/json"
        req.body = try JSONEncoder().encode(
            ChangePasswordRequest(oldPassword: old, newPassword: new)
        )
        let res: GenericResponse = try await client.send(req)
        guard res.ok else { throw APIError.http(400, Data()) }
    }

    func deleteUser(id: Int) async throws {
        let req = HTTPRequest(.DELETE, API.Users.deleteUser(id: id))
        let _: GenericResponse = try await client.send(req)
    }
}
