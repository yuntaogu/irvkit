// Core/UI/AuthorizedAsyncImage.swift
import SwiftUI
import UIKit

/// Load a protected image requiring Authorization header (e.g., Bearer tokens).
/// - Features:
///   - Clear finite state machine: idle / loading / image / failure.
///   - Default Authorization header from `APIClient.shared.tokenProvider()`.
///   - Configurable `URLSession`, cache policy, and content mode.
///   - Proper failure view and lightweight logging in DEBUG.
///   - Cancels the previous request automatically when `url` changes (via `.task(id:)`).
struct AuthorizedAsyncImage<Placeholder: View, Failure: View>: View {

    // MARK: Inputs
    let url: URL?
    let placeholder: () -> Placeholder      // 声明了一个变量，类型为“函数”，也就是说，这个变量里存着一个函数
    /// Failure view takes a **message** (String?)，而不是 Error?，以避免类型不匹配问题
    let failure: (_ message: String?) -> Failure        // 声明一个变量，类型为函数，参数为message，参数的类型为String，返回值类型为failure

    /// Provide custom headers. Default fetches `Authorization: Bearer ...` from APIClient.
    /// 定义一个异步函数类型的变量，返回值为字典，大括号中的代码为函数逻辑。此函数在运行时需要等待返回结果，调用这个函数的时候需要用await
    var headerProvider: () async -> [String: String] = {
        if let tokens = await APIClient.shared.tokenProvider() {
            return ["Authorization": "Bearer \(tokens.access)"]
        }
        return [:]
    }

    /// Inject session for testing / customization.
    var session: URLSession = .shared

    /// Request cache policy (default: prefer cached, else load).
    var cachePolicy: URLRequest.CachePolicy = .returnCacheDataElseLoad

    /// How to fit the image in its container.
    var contentMode: ContentMode = .fill

    // MARK: Internal State
    @State private var state: LoadState = .idle

    // 声明一个状态机，Swift根据状态的返回值自动更新界面
    private enum LoadState: Equatable {
        case idle       // 空闲状态
        case loading    // 加载中
        case image(UIImage)
        case failed(String?) // keep short message for debug UIs
    }

    var body: some View {
        Group {
            switch state {
            case .image(let uiImage):
                Image(uiImage: uiImage)
                    .resizable()
                    .aspectRatio(contentMode: contentMode)
                    .transition(.opacity)
            case .loading, .idle:
                // 如果是加载中或者空闲状态，执行上面那个函数
                placeholder()
                    .redacted(reason: .placeholder)     // 这是 SwiftUI 的一个系统修饰器 (View Modifier)，用于让 View 呈现“模糊、半透明、灰色占位”效果。它通常和 .shimmer()（闪动骨架动画）一起用，模拟「正在加载」的状态
            case .failed(let msg):
                failure(msg)
            }
        }
        .task(id: url) { await load() } // cancels previous when url changes
    }

    // MARK: Loading

    private func load() async {
        guard let url else {
            await MainActor.run { set(.failed("Invalid URL")) }
            return
        }
        // Avoid duplicate fetch while already loading
        if case .loading = state { return }
        await MainActor.run { set(.loading) }

        var request = URLRequest(url: url)
        request.cachePolicy = cachePolicy
        request.timeoutInterval = 20

        // Add headers (Authorization, etc.)
        let headers = await headerProvider()
        for (k, v) in headers { request.setValue(v, forHTTPHeaderField: k) }

        do {
            let (data, resp) = try await session.data(for: request)
            guard let http = resp as? HTTPURLResponse else {
                await MainActor.run { set(.failed("Bad response")) }
                return
            }
            guard (200..<300).contains(http.statusCode) else {
                #if DEBUG
                let snippet = String(data: data.prefix(256), encoding: .utf8) ?? "<\(data.count) bytes>"
                print("AuthorizedAsyncImage HTTP \(http.statusCode) \(url.absoluteString)\n\(snippet)")
                #endif
                await MainActor.run { set(.failed("HTTP \(http.statusCode)")) }
                return
            }
            guard let img = UIImage(data: data) else {
                await MainActor.run { set(.failed("Invalid image data")) }
                return
            }
            await MainActor.run { set(.image(img)) }
        } catch {
            #if DEBUG
            print("AuthorizedAsyncImage error:", error)
            #endif
            await MainActor.run { set(.failed(error.localizedDescription)) }
        }
    }

    // MARK: Main-thread state mutation
    @MainActor
    private func set(_ newState: LoadState) {
        withAnimation(.easeInOut(duration: 0.15)) { state = newState }
    }
}
