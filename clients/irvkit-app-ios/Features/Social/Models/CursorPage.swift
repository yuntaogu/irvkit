//
//  CursorPage.swift
//  Irvkit
//
//  Created by gyt on 11/21/25.
//

import Foundation

/// 服务端分页响应模型
struct CursorPage<T: Decodable>: Decodable {
    let items: [T]
    let nextCursor: String?   // 这里我们自己算，不一定从 JSON 里来

    init(items: [T], nextCursor: String?) {
        self.items = items
        self.nextCursor = nextCursor
    }
}
