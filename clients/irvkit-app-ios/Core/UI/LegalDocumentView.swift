//
//  LegalDocumentView.swift
//  Irvkit
//
//  Created by gyt on 10/16/25.
//

// Core/UI/LegalDocumentView.swift
import SwiftUI

struct LegalDocumentView: View {
    let title: String
    let lastUpdated: String
    let bodyMarkdown: String

    var body: some View {
        ScrollView {
            VStack(alignment: .leading, spacing: 16) {

                Text(title)
                    .font(.system(size: 28, weight: .bold))
                    .accessibilityIdentifier("legal_title")

                Text("Last updated: \(lastUpdated)")
                    .font(.footnote)
                    .foregroundStyle(.secondary)
                    .accessibilityIdentifier("legal_last_updated")

                Divider().opacity(0.3)

                // 使用 Markdown 渲染正文
                Text(.init(bodyMarkdown))
                    .font(.body)
                    .lineSpacing(4)
                    .textSelection(.enabled)
                    .accessibilityIdentifier("legal_body")
            }
            .padding(20)
        }
        .navigationBarTitleDisplayMode(.inline)
    }
}
