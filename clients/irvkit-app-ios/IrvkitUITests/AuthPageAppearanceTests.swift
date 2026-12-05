import XCTest

final class AuthPageAppearanceTests: XCTestCase {
    @MainActor
    func testRegistrationValidationAndUnavailableProviders() {
        let app = XCUIApplication()
        app.launch()
        XCTAssertTrue(app.buttons["login_create"].waitForExistence(timeout:10))
        app.buttons["login_create"].tap()
        let submit = app.buttons["register_submit"]
        XCTAssertTrue(submit.waitForExistence(timeout:5))
        XCTAssertFalse(submit.isEnabled)
        XCTAssertFalse(app.staticTexts["Create your account"].exists)
        app.textFields["register_email"].tap()
        app.textFields["register_email"].typeText("showcase@example.com")
        app.secureTextFields["register_password"].tap()
        app.secureTextFields["register_password"].typeText("Example!123")
        app.secureTextFields["register_confirm_password"].tap()
        app.secureTextFields["register_confirm_password"].typeText("Example!123")
        app.swipeUp()
        XCTAssertFalse(submit.isEnabled)
        app.buttons["register_agree"].tap()
        XCTAssertTrue(submit.isEnabled)
        app.swipeUp()
        for provider in ["google", "apple", "github"] {
            let button = app.buttons["register_provider_" + provider]
            XCTAssertTrue(button.exists)
            XCTAssertFalse(button.isEnabled)
        }
        let screenshot = XCTAttachment(screenshot:app.screenshot())
        screenshot.name = "Registration – disabled providers"
        screenshot.lifetime = .keepAlways
        add(screenshot)
        // No submit: this is a presentation/validation check, not account creation.
    }

    @MainActor
    func testResetPasswordValidationAndLayout() {
        let app = XCUIApplication()
        app.launch()
        XCTAssertTrue(app.buttons["login_forgot"].waitForExistence(timeout:10))
        app.buttons["login_forgot"].tap()
        let field = app.textFields["reset_email"]
        XCTAssertTrue(field.waitForExistence(timeout:5))
        let submit = app.buttons["reset_submit"]
        XCTAssertFalse(submit.isEnabled)
        let screenshot = XCTAttachment(screenshot:app.screenshot())
        screenshot.name = "Password reset – website style"
        screenshot.lifetime = .keepAlways
        add(screenshot)
        field.tap(); field.typeText("invalid")
        XCTAssertFalse(submit.isEnabled)
        field.typeText(String(repeating:XCUIKeyboardKey.delete.rawValue,count:7))
        field.typeText("showcase@example.com")
        XCTAssertTrue(submit.isEnabled)
        // No submit: do not send reset mail during a layout check.
    }
}
