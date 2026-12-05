import Foundation
import Testing
@testable import Irvkit

@MainActor
struct HUDCenterTests {
    @Test func failedQueuedOperationRemovesItsLoadingItem() async {
        let hud = HUDCenter()
        hud.toast("Existing notice", seconds: 60)
        do {
            try await hud.task(loading: "Signing in…") {
                throw URLError(.cannotConnectToHost)
            }
            Issue.record("Expected a connection failure")
        } catch {
            #expect(hud.current?.text == "Existing notice")
        }
        hud.dismiss()
        #expect(hud.current?.style == .toast)
        #expect(hud.current?.level == .error)
        #expect(hud.current?.text == "Cannot reach server.")
        hud.dismiss()
        #expect(hud.current == nil)
    }

    @Test func successfulQueuedOperationDoesNotLeaveLoadingBehind() async {
        let hud = HUDCenter()
        hud.toast("Existing notice", seconds: 60)
        let value = await hud.task(loading: "Working…") { 42 }
        #expect(value == 42)
        #expect(hud.current?.text == "Existing notice")
        hud.dismiss()
        #expect(hud.current == nil)
    }

    @Test func failedVisibleOperationReplacesLoadingWithError() async {
        let hud = HUDCenter()
        do {
            try await hud.task(loading: "Signing in…") {
                throw URLError(.cannotConnectToHost)
            }
            Issue.record("Expected a connection failure")
        } catch {
            #expect(hud.current?.style == .toast)
            #expect(hud.current?.level == .error)
        }
        hud.dismiss()
        #expect(hud.current == nil)
    }
}

@MainActor
struct HUDInlineFailureTests {
    @Test func inlineFailureDoesNotAlsoQueueAnErrorToast() async {
        let hud = HUDCenter()
        do {
            try await hud.task(loading: "Signing in…", showsFailure: false) {
                throw URLError(.cannotConnectToHost)
            }
            Issue.record("Expected a connection failure")
        } catch {
            #expect(hud.current == nil)
        }
        hud.dismiss()
        #expect(hud.current == nil)
    }
}
