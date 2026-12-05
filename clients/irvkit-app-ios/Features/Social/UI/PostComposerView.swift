//
//  PostComposerView.swift
//  Irvkit
//
//  Created by gyt on 11/3/25.
//

internal import Combine
import SwiftUI

@MainActor
final class PostComposerVM: ObservableObject {
    @Published var content = ""
    @Published var posting = false
    let repo: PostRepository
    let onPosted: (Post) -> Void

    init(repo: PostRepository, onPosted: @escaping (Post) -> Void) {
        self.repo = repo
        self.onPosted = onPosted
    }

    func submit() async {
        guard !content.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty
        else { return }
        posting = true
        defer { posting = false }
        do {
            let newPost = try await repo.createPost(
                content: content,
                imageIds: nil
            )
            onPosted(newPost)
            content = ""
        } catch {
            // TODO: HUD 错误提示
        }
    }
}

struct PostComposerView: View {
    @Environment(\._services) private var di
    @Environment(\.dismiss) private var dismiss
    @StateObject private var vm: PostComposerVM

    init(di: ServiceContainer, onPosted: @escaping (Post) -> Void) {
        _vm = StateObject(
            wrappedValue: PostComposerVM(
                repo: di.postService,
                onPosted: onPosted
            )
        )
    }

    var body: some View {
        NavigationView {
            VStack {
                TextEditor(text: $vm.content).padding()
                Button {
                    Task {
                        await vm.submit()
                        dismiss()
                    }
                } label: {
                    Text(vm.posting ? "Posting…" : "Post").bold()
                }
                .disabled(vm.posting)
                Spacer()
            }
            .navigationTitle("New Post")
            .toolbar {
                ToolbarItem(placement: .cancellationAction) {
                    Button("Cancel") { dismiss() }
                }
            }
        }
    }
}
