//
//
//  AppAppearance.swift
//  Irvkit
//
//  Created by gyt on 10/17/25.
//


import UIKit

enum AppAppearance {
    static func configure() {
        // ① 导航栏：禁用 large title，scrollEdge 也用不透明背景（去掉顶部“空白区”）
        let nav = UINavigationBarAppearance()
        nav.configureWithOpaqueBackground()
        nav.backgroundColor = .systemBackground
        nav.titleTextAttributes = [.foregroundColor: UIColor.label]
        nav.largeTitleTextAttributes = [.foregroundColor: UIColor.label]

        let bar = UINavigationBar.appearance()
        bar.prefersLargeTitles = false
        bar.standardAppearance = nav
        bar.scrollEdgeAppearance = nav
        bar.compactAppearance = nav

        // ② TabBar 也统一成不透明背景（避免滚到顶部出现半透明）
        let tab = UITabBarAppearance()
        tab.configureWithOpaqueBackground()
        tab.backgroundColor = .systemBackground
        let tb = UITabBar.appearance()
        tb.standardAppearance = tab
        tb.scrollEdgeAppearance = tab

        // ③ 所有 ScrollView 默认不为导航栏自动加内边距，可开启：
        // UIScrollView.appearance().contentInsetAdjustmentBehavior = .never
        // ⚠️ 全局关闭可能影响个别页面的内边距，默认先不启用。
    }
}
