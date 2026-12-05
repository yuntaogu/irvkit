import Foundation
import Security

/// Strongly-typed Keychain errors with readable messages.
enum KeychainError: Error, LocalizedError {
    case osstatus(OSStatus)
    case encoding(Error)
    case decoding(Error)
    case notFound

    var errorDescription: String? {
        switch self {
        case .osstatus(let status):
            let msg = SecCopyErrorMessageString(status, nil) as String? ?? "Unknown"
            return "Keychain OSStatus \(status): \(msg)"
        case .encoding(let e): return "Keychain encode failed: \(e.localizedDescription)"
        case .decoding(let e): return "Keychain decode failed: \(e.localizedDescription)"
        case .notFound:        return "Keychain item not found"
        }
    }
}

/// Stores `AuthTokens` as a single JSON blob in Keychain.
/// Thread-safety via a private serial queue.
/// NOTE: Legacy `UserDefaults` keys are kept only for backward compatibility and are cleaned by `clear()`.
final class KeychainTokenStore {

    // MARK: - Constants
    private let service: String            // e.g., AppConfig.tokenService
    private let account = "session"        // logical account bucket
    private let accessible = kSecAttrAccessibleAfterFirstUnlockThisDeviceOnly

    // Legacy keys (DO NOT USE for new code)
    private let kAccess  = "nova.accessToken"
    private let kRefresh = "nova.refreshToken"

    // MARK: - Concurrency guard
    private let queue = DispatchQueue(label: "keychain.token.store")

    // MARK: - JSON coders (match your global strategies)
    private lazy var encoder: JSONEncoder = {
        let e = JSONEncoder()
        e.dateEncodingStrategy = .iso8601
        e.keyEncodingStrategy  = .convertToSnakeCase
        return e
    }()
    private lazy var decoder: JSONDecoder = {
        let d = JSONDecoder()
        d.dateDecodingStrategy = .iso8601
        d.keyDecodingStrategy  = .convertFromSnakeCase
        return d
    }()

    // MARK: - Init
    init(service: String = AppConfig.tokenService) {
        self.service = service
    }

    // MARK: - Public API

    /// Save or update tokens atomically.
    func save(_ tokens: AuthTokens) throws {
        // 把整个保存操作锁在这个队列里，同一时间只允许一个线程执行。
        // Keychain 是一个线程不安全的系统 API（特别是读写操作）。
        // 所以这里用一个串行 DispatchQueue（通常叫 queue）来确保线程安全。
        try queue.sync {
            let data: Data
            do {
                // 把tokens（JSON）格式，转变成二进制，准备写入
                data = try encoder.encode(tokens)
            } catch {
                // 如果编码失败（比如结构体不符合 Codable），会抛出自定义错误：KeychainError.encoding(error)。
                throw KeychainError.encoding(error)
            }

            var query = baseQuery()
            // Try update first (faster on existing item)
            // [String: Any]为字典类型
            // Apple定义的常量，表示keychain条目的数据部分
            let attrsToUpdate: [String: Any] = [kSecValueData as String: data]  // kSecValueData是CFString类型，需要告诉编译器把变量看作String类型

            let updateStatus = SecItemUpdate(query as CFDictionary, attrsToUpdate as CFDictionary)
            if updateStatus == errSecItemNotFound {
                // Insert new
                query[kSecValueData as String] = data
                query[kSecAttrAccessible as String] = accessible
                let status = SecItemAdd(query as CFDictionary, nil)         // 第二个参数 nil 是因为这里不需要获取返回值（比如引用）
                guard status == errSecSuccess else { throw KeychainError.osstatus(status) }
            } else if updateStatus != errSecSuccess {
                throw KeychainError.osstatus(updateStatus)
            }
        }
    }

    /// Load tokens from Keychain.
    /// Returns `nil` if not found. Throws if decoding fails or system error occurs.
    func load() -> AuthTokens? {
        queue.sync {
            var query = baseQuery()
            query[kSecReturnData as String] = kCFBooleanTrue as Any
            query[kSecMatchLimit as String] = kSecMatchLimitOne

            var out: AnyObject?
            let status = SecItemCopyMatching(query as CFDictionary, &out)
            guard status != errSecItemNotFound else {
                return nil
            }
            guard status == errSecSuccess, let data = out as? Data else {
                // You may choose to log KeychainError.osstatus(status)
                return nil
            }
            do {
                return try decoder.decode(AuthTokens.self, from: data)
            } catch {
                // You may choose to log KeychainError.decoding(error)
                return nil
            }
        }
    }

    /// Delete tokens from Keychain (no-throw).
    func delete() {
        queue.sync {
            let status = SecItemDelete(baseQuery() as CFDictionary)
            _ = status // ignore; not found is fine
        }
    }

    /// Legacy cleanup for UserDefaults shadow storage.
    /// Keep this to remove stale values if previous versions wrote there.
    func clear() {
        delete() // clear Keychain
        UserDefaults.standard.removeObject(forKey: kAccess)
        UserDefaults.standard.removeObject(forKey: kRefresh)
    }

    // MARK: - Legacy bridge (DEPRECATED)
    /// These were used by older app versions. Retain only for backward compatibility.
    /// New code MUST NOT write tokens to UserDefaults.

    @available(*, deprecated, message: "Use Keychain-backed save/load instead.")
    var accessToken: String? {
        get { UserDefaults.standard.string(forKey: kAccess) }
        set {
            if let v = newValue {
                UserDefaults.standard.set(v, forKey: kAccess)
            } else {
                UserDefaults.standard.removeObject(forKey: kAccess)
            }
        }
    }

    @available(*, deprecated, message: "Use Keychain-backed save/load instead.")
    var refreshToken: String? {
        get { UserDefaults.standard.string(forKey: kRefresh) }
        set {
            if let v = newValue {
                UserDefaults.standard.set(v, forKey: kRefresh)
            } else {
                UserDefaults.standard.removeObject(forKey: kRefresh)
            }
        }
    }

    // MARK: - Internals

    /// Base query used by all Keychain operations.
    /// 生成一份标准化的“查询字典”（query dictionary），用于后续所有 Keychain 操作（保存、读取、删除、更新）。
    ///  封装成一个函数避免每次手写发生错误
    ///  Keychain 实际上就像一个系统级数据库，而这个 baseQuery() 就相当于：
    ///  SELECT * FROM keychain
    /// WHERE class = 'GenericPassword'
    ///  AND service = 'com.seepose.auth'
    ///  AND account = 'userTokens';
    private func baseQuery() -> [String: Any] {
        let q: [String: Any] = [
            kSecClass as String: kSecClassGenericPassword,      // 指定 Keychain 项目的类别, 这里是 .genericPassword，表示普通凭据（适用于 token、密码、API key 等）
            kSecAttrService as String: service,                 // 表示所属“服务”或“命名空间”, 通常是app 或模块名称，比如 "com.seepose.auth"；相当于数据库中的表名
            kSecAttrAccount as String: account                  // 表示账号或键值, 用来区分同一服务下不同用户或不同数据项，例如 "accessToken"、"refreshToken"
        ]
        // If you use keychain sharing, also set access group:
        // q[kSecAttrAccessGroup as String] = AppConfig.keychainAccessGroup     // 如果需要在不同的设备之间共享登录状态，打开此项。比如ios和mac之间的状态共享。
        return q
    }
}
