//
//  FileUploadService.swift
//  Irvkit
//

import Foundation
import UIKit

enum UploadError: Error, LocalizedError {
    case encodeFailed
    case invalidResponse(code: Int, body: String)
    case network(URLError)
    case unknown(Error)

    var errorDescription: String? {
        switch self {
        case .encodeFailed:
            return "Failed to encode image data."
        case .invalidResponse(let code, let body):
            return "Upload failed with HTTP \(code): \(body)"
        case .network(let e):
            return e.localizedDescription
        case .unknown(let e):
            return e.localizedDescription
        }
    }
}

final class FileUploadService {
    private let client: APIClient

    /// Compression policy for image uploads.
    struct CompressionPolicy {
        var maxSide: CGFloat      = 1280       // longest side ≤ 1280 px
        var maxBytes: Int         = 2_000_000  // ≤ 2 MB
        var startQuality: CGFloat = 0.85
        var minQuality: CGFloat   = 0.60
        var step: CGFloat         = 0.08
    }

    init(client: APIClient = .shared) {
        self.client = client
    }

    // MARK: - Public: upload UIImage (resize + compress)
    /// - Parameters:
    ///   - image: Source image.
    ///   - path: Server relative path (e.g. "/me/avatar").
    ///   - field/filename/mime: Multipart field / file name / MIME type.
    ///   - policy: Optional compression policy.
    func uploadImage(
        _ image: UIImage,
        to path: String,
        field: String = "file",
        filename: String = "upload.jpg",
        mime: String = "image/jpeg",
        policy: CompressionPolicy? = nil
    ) async throws {
        let usePolicy = policy ?? CompressionPolicy()

        // 1) Resize + 2) Compress (UIKit operations on main thread for safety)
        let data: Data = try await MainActor.run { () throws -> Data in
            let resized = downscale(image, maxSide: usePolicy.maxSide)
            guard
                let data = compressJPEGData(
                    of: resized,
                    targetBytes: usePolicy.maxBytes,
                    startQuality: usePolicy.startQuality,
                    minQuality: usePolicy.minQuality,
                    step: usePolicy.step
                )
            else { throw UploadError.encodeFailed }
            return data
        }

        #if DEBUG
        print("📦 Upload payload: \(data.count) bytes (≤ \(usePolicy.maxBytes))")
        #endif

        try await uploadData(
            _ : data,
            to: path,
            field: field,
            filename: filename,
            mime: mime
        )
    }

    // MARK: - Public: upload arbitrary Data as multipart
    func uploadData(
        _ data: Data,
        to path: String,
        field: String = "file",
        filename: String,
        mime: String
    ) async throws {
        let boundary = "----novakit-\(UUID().uuidString.replacingOccurrences(of: "-", with: ""))"

        var req = HTTPRequest(.POST, path)
        req.headers["Content-Type"] = "multipart/form-data; boundary=\(boundary)"
        req.headers["Accept"] = "application/json"

        var body = Data()
        func add(_ s: String) { body.append(Data(s.utf8)) }

        // multipart body
        add("--\(boundary)\r\n")
        add("Content-Disposition: form-data; name=\"\(field)\"; filename=\"\(filename)\"\r\n")
        add("Content-Type: \(mime)\r\n\r\n")
        body.append(data)
        add("\r\n--\(boundary)--\r\n")

        req.body = body
        // Optional: declare Content-Length
        // req.headers["Content-Length"] = "\(body.count)"

        #if DEBUG
        print(" POST \(path) body size: \(body.count) bytes")
        #endif

        do {
            let (respData, response) = try await client.rawSend(req)
            guard (200..<300).contains(response.statusCode) else {
                let text = String(data: respData, encoding: .utf8) ?? "<binary \(respData.count) bytes>"
                throw UploadError.invalidResponse(code: response.statusCode, body: text)
            }
        } catch let e as APIError {
            switch e {
            case .network(let urlError): throw UploadError.network(urlError)
            default: throw UploadError.unknown(e)
            }
        } catch let e as URLError {
            throw UploadError.network(e)
        } catch {
            throw UploadError.unknown(error)
        }
    }
}

// MARK: - Helpers (kept private)
@MainActor
private func downscale(_ image: UIImage, maxSide: CGFloat) -> UIImage {
    let size = image.size
    guard size.width > 0, size.height > 0 else { return image }

    let scale = min(maxSide / max(size.width, size.height), 1.0)
    if scale >= 1.0 { return image }

    let newSize = CGSize(width: size.width * scale, height: size.height * scale)
    let format = UIGraphicsImageRendererFormat.default()
    format.scale = 1 // avoid @2x/@3x confusion when calculating bytes
    return UIGraphicsImageRenderer(size: newSize, format: format).image { _ in
        image.draw(in: CGRect(origin: .zero, size: newSize))
    }
}

/// Reduce JPEG quality step by step until under `targetBytes` or `minQuality`.
@MainActor
private func compressJPEGData(
    of image: UIImage,
    targetBytes: Int,
    startQuality: CGFloat,
    minQuality: CGFloat,
    step: CGFloat
) -> Data? {
    var q = startQuality
    guard var data = image.jpegData(compressionQuality: q) else { return nil }
    if data.count <= targetBytes { return data }

    while q > minQuality {
        q -= step
        guard let d = image.jpegData(compressionQuality: q) else { break }
        data = d
        if data.count <= targetBytes { return data }
    }
    return data // still > target; let server re-validate
}
