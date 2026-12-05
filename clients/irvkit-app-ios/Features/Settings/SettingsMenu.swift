//
//  SettingsMenu.swift
//  Irvkit
//
//  Created by gyt on 10/3/25.
//

import SwiftUI

struct SettingsMenu: View {
    var onSelect: (AppRoute) -> Void
    var onSignOut: () -> Void

    var body: some View {
        List {
            Button("Profile Settings") { onSelect(.profileSettings) }
            Button("Security Settings") { onSelect(.changePassword) }
            Section {
                Button(action: onSignOut) {
                    Label("Sign out", systemImage: "rectangle.portrait.and.arrow.right")
                }
                .accessibilityIdentifier("menu_sign_out")
            }
            Section {
                Button(role: .destructive) {
                    onSelect(.confirmDelete)
                } label: {
                    Text("Delete Account")
                }
            }
        }
        .listStyle(.insetGrouped)
        .frame(
            maxWidth: .infinity,
            maxHeight: .infinity,
            alignment: .topLeading
        )
        .padding(.top, 24)
    }
}
