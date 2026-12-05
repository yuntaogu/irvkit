import XCTest

final class MenuSignOutTests: XCTestCase {
    @MainActor
    func testLeadingMenuSignsOutAndDoesNotRestoreSession() async throws {
        guard let value = ProcessInfo.processInfo.environment["IRVKIT_UI_TEST_API_URL"],
              let base = URL(string: value) else {
            throw XCTSkip("Set IRVKIT_UI_TEST_API_URL for the optional live-server integration test.")
        }
        let suffix = UUID().uuidString.replacingOccurrences(of: "-", with: "").lowercased()
        let email = "ui.menu.\(suffix)@example.com"
        let handle = "ui_menu_" + String(suffix.prefix(16))
        let password = "Ui!" + UUID().uuidString
        let registered = try await Self.request(base, path: "/auth/register", method: "POST", data: ["email":email,"handle":handle,"password":password])
        XCTAssertEqual(registered.0, 200)
        let registerData = registered.1["data"] as? [String:Any]
        let user = registerData?["user"] as? [String:Any]
        if let id = user?["id"] as? Int { print("IRVKIT_UI_TEMP_USER_ID:\(id)") }
        let login = try await Self.request(base, path: "/auth/login", method: "POST", data: ["email_or_handle":email,"password":password])
        let loginData = try XCTUnwrap(login.1["data"] as? [String:Any])
        let token = try XCTUnwrap((loginData["accessToken"] ?? loginData["access_token"]) as? String)
        addTeardownBlock {
            _ = try await Self.request(base, path: "/auth/delete-account", method: "DELETE", data: ["confirm":true], token:token)
        }

        let app = XCUIApplication()
        app.launch()
        XCTAssertTrue(app.buttons["login_button"].waitForExistence(timeout:10))
        XCTAssertFalse(app.staticTexts["Welcome back"].exists)
        XCTAssertFalse(app.staticTexts["Sign in to your account."].exists)
        let emailField = app.textFields["login_email"]
        emailField.tap(); emailField.typeText(email)
        let passwordField = app.secureTextFields["login_password"]
        passwordField.tap(); passwordField.typeText(password)
        app.buttons["login_button"].tap()
        let menu = app.buttons["open_menu"]
        XCTAssertTrue(menu.waitForExistence(timeout:20))
        XCTAssertLessThan(menu.frame.midX, app.frame.midX)
        menu.tap()
        let signOut = app.buttons["menu_sign_out"]
        XCTAssertTrue(signOut.waitForExistence(timeout:5))
        signOut.tap()
        XCTAssertTrue(app.buttons["login_button"].waitForExistence(timeout:10))
        XCTAssertFalse(app.buttons["open_menu"].exists)
        app.terminate(); app.launch()
        XCTAssertTrue(app.buttons["login_button"].waitForExistence(timeout:10))
        XCTAssertFalse(app.buttons["open_menu"].exists)
    }

    private static func request(_ base: URL, path: String, method: String, data: [String:Any], token: String? = nil) async throws -> (Int,[String:Any]) {
        var request = URLRequest(url: URL(string:base.absoluteString.trimmingCharacters(in:CharacterSet(charactersIn:"/"))+path)!)
        request.httpMethod=method
        request.setValue("application/json", forHTTPHeaderField:"Content-Type")
        if let token { request.setValue("Bearer \(token)", forHTTPHeaderField:"Authorization") }
        request.httpBody=try JSONSerialization.data(withJSONObject:data)
        let (body,response)=try await URLSession.shared.data(for:request)
        return ((response as! HTTPURLResponse).statusCode,try JSONSerialization.jsonObject(with:body) as! [String:Any])
    }
}
