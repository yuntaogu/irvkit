//
//  PasswordValidator.swift
//  Irvkit
//
//  Created by gyt on 10/3/25.
//

import Foundation

struct PasswordValidator {
    struct RuleSet {
        var minLen: Int = 8
        var requireNumber = true
        var requireLetter = true
        var requireUppercase = false
        var requireSpecial = false
    }

    static var rules = RuleSet() // 未来改动只用动这里

    static func validate(_ s: String) -> String? {
        let r = rules
        if s.count < r.minLen { return "Minimum \(r.minLen) characters." }
        if r.requireNumber && s.range(of: #"\d"#, options: .regularExpression) == nil { return "At least one number." }
        if r.requireLetter && s.range(of: #"[A-Za-z]"#, options: .regularExpression) == nil { return "At least one letter." }
        if r.requireUppercase && s.range(of: #"[A-Z]"#, options: .regularExpression) == nil { return "At least one uppercase letter." }
        if r.requireSpecial && s.range(of: #"[^\w]"#, options: .regularExpression) == nil { return "At least one special character." }
        return nil
    }
}
