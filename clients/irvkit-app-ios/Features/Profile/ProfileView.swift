import PhotosUI
import SwiftUI

struct ProfileView: View {
    @ObservedObject var vm: ProfileViewModel
    @EnvironmentObject var session: AppSession
    @Environment(\._services) private var di
    @EnvironmentObject private var hud: HUDCenter

    // MARK: - Avatar URL (unchanged)
    private var avatarURL: URL? {
        if let url = vm.remoteAvatarURL {
            var comps = URLComponents(url: url, resolvingAgainstBaseURL: false)!
            var items = comps.queryItems ?? []
            items.removeAll { $0.name == "v" }
            items.append(.init(name: "v", value: "\(vm.avatarVersion)"))
            if #unavailable(iOS 16.0) {
                items.removeAll { $0.name == "fmt" }
                items.append(.init(name: "fmt", value: "png"))
            }
            comps.queryItems = items
            return comps.url
        }

        guard let uid = session.currentUser?.id else { return nil }
        var url = API.base
        url.appendPathComponent("api/v1" + API.Users.avatarById(uid))
        var comps = URLComponents(url: url, resolvingAgainstBaseURL: false)!
        var items: [URLQueryItem] = [
            .init(name: "size", value: "256"),
            .init(name: "v", value: "\(vm.avatarVersion)"),
        ]
        if #unavailable(iOS 16.0) {
            items.append(.init(name: "fmt", value: "png"))
        }
        comps.queryItems = items
        return comps.url
    }

    var body: some View {
        Form {

            // 1) Avatar
            Section("Avatar") {
                HStack(spacing: 16) {
                    Group {
                        if let local = vm.localAvatar {
                            Image(uiImage: local).resizable().scaledToFill()
                        } else if let url = avatarURL {
                            AsyncImage(url: url) { phase in
                                switch phase {
                                case .success(let img):
                                    img.resizable().scaledToFill()
                                case .failure:
                                    Image(systemName: "person.crop.circle.fill")
                                        .resizable().scaledToFill()
                                default:
                                    ProgressView()
                                }
                            }
                        } else {
                            Image(systemName: "person.crop.circle")
                                .resizable().scaledToFill()
                        }
                    }
                    .frame(width: 72, height: 72)
                    .clipShape(Circle())
                    .accessibilityLabel("User avatar")

                    VStack(alignment: .leading, spacing: 8) {
                        PhotosPicker(selection: $vm.pickedItem, matching: .images) {
                            Label("Choose image", systemImage: "photo")
                        }
                        if let picked = vm.pickedImage {
                            Image(uiImage: picked)
                                .resizable().scaledToFill()
                                .frame(width: 56, height: 56)
                                .clipShape(Circle())
                                .overlay(Circle().stroke(.secondary.opacity(0.3), lineWidth: 1))
                                .accessibilityLabel("Selected image preview")
                        }
                    }
                    Spacer()
                }
                .onChange(of: vm.pickedItem) { _ in vm.onPickChanged() }

                // ✅ 统一用 HUD 提示上传过程与结果
                Button {
                    Task {
                        await hud.task(loading: "Uploading…", success: "Avatar updated") {
                            await vm.uploadAvatar()
                        }
                    }
                } label: {
                    if vm.isUploading { ProgressView() } else { Text("Save avatar") }
                }
                .disabled(vm.pickedImage == nil || vm.isUploading)
            }

            // 2) Display name
            Section("Display name") {
                TextField("Display name", text: $vm.displayName)
                    .textInputAutocapitalization(.words)
                    .disableAutocorrection(true)

                if vm.displayName.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty {
                    Text("Not set yet")
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                        .accessibilityLabel("Display name not set")
                }

                Button {
                    Task {
                        await hud.task(loading: "Saving…", success: "Saved") {
                            await vm.saveDisplayName()
                        }
                    }
                } label: {
                    if vm.isSavingName { ProgressView() } else { Text("Save name") }
                }
                .disabled(vm.displayName.trimmingCharacters(in: .whitespacesAndNewlines).isEmpty || vm.isSavingName)

                // 如已统一 HUD 报错，可移除行内错误
                // if let err = vm.nameError { Text(err).foregroundStyle(.red) }
            }

            // 3) Bio
            Section("Bio") {
                ZStack(alignment: .topLeading) {
                    if vm.bio.isEmpty {
                        Text("Tell people a bit about you…")
                            .foregroundStyle(.secondary)
                            .padding(.top, 8)
                            .padding(.leading, 5)
                            .accessibilityLabel("Bio placeholder")
                    }
                    TextEditor(text: $vm.bio)
                        .frame(minHeight: 96)
                        .font(.body)
                }

                HStack {
                    Spacer()
                    Text("\(vm.bio.count)/280")
                        .font(.footnote)
                        .foregroundStyle(.secondary)
                        .accessibilityLabel("Bio characters \(vm.bio.count) of 280")
                }

                Button {
                    Task {
                        await hud.task(loading: "Saving…", success: "Saved") {
                            await vm.saveBio()
                        }
                    }
                } label: {
                    if vm.isSavingBio { ProgressView() } else { Text("Save bio") }
                }
                .disabled(vm.isSavingBio)

                // 同上，如已用 HUD 报错则移除
                // if let err = vm.bioError { Text(err).foregroundStyle(.red) }
            }

            // Footer → Change password
            Section {
                NavigationLink {
                    ChangePasswordView(di: di)
                } label: {
                    Label("Change password", systemImage: "key.horizontal")
                }
            }
        }
        .navigationTitle("")
        .navigationBarTitleDisplayMode(.inline)
        .task { await vm.load() }
        .refreshable { await vm.load(showHUD: false) }
        .disabled(vm.isLoading)
    }
}
