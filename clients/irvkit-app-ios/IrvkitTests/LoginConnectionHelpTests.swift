import Foundation
import Testing
@testable import Irvkit

struct LoginConnectionHelpTests {
    @Test func localNetworkFailureDoesNotClaimInternetIsOffline() {
        let result = LoginConnectionHelp.guidance(for: URLError(.notConnectedToInternet), server: URL(string: "http://192.168.1.20:8085/api/v1")!)
        #expect(result?.message == "Local server access is unavailable.")
        #expect(result?.suggestion.contains("Local Network") == true)
    }
    @Test func publicHostRetainsInternetGuidance() {
        let result = LoginConnectionHelp.guidance(for: URLError(.notConnectedToInternet), server: URL(string: "https://fda.gov/api/v1")!)
        #expect(result?.message == "No internet connection.")
    }
    @Test func authenticationFailureDoesNotSuggestNetworkPermissions() {
        let error = APIError.http(401, Data())
        #expect(LoginConnectionHelp.guidance(for: error, server: URL(string: "http://192.168.1.20")!) == nil)
    }
    @Test func loopbackExplainsRealPhoneAddress() {
        let result = LoginConnectionHelp.guidance(for: URLError(.cannotConnectToHost), server: URL(string: "http://127.0.0.1:8085")!)
        #expect(result?.suggestion.contains("real phone") == true)
    }
}
