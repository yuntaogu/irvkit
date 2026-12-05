//
//  AppRoute.swift
//  Irvkit
//
//  Created by gyt on 10/3/25.
//

import Foundation

enum AppRoute: Hashable {
    case profileSettings
    case changePassword
    case confirmDelete
    
    // Social
    case feed
    case postDetail(id: Int64)
    case compose
}
