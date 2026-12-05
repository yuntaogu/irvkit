#!/usr/bin/env swift
import AppKit
import Foundation
import ImageIO
import UniformTypeIdentifiers

// Recreates the approved Irvkit IK vector mark without external graphics packages.
let root = URL(fileURLWithPath: #filePath).deletingLastPathComponent().deletingLastPathComponent()
let files = FileManager.default
let assets = root.appendingPathComponent("clients/irvkit-app-ios/Irvkit/Assets.xcassets/AppIcon.appiconset")
let exports = root.appendingPathComponent("docs/branding/ios-icons")
let previewURL = root.appendingPathComponent("docs/branding/ios-icons-preview.png")
let srgb = CGColorSpace(name: CGColorSpace.sRGB)!

struct Style {
    let name: String
    let background: String?
    let accent: String
}
let styles = [
    Style(name: "default", background: "304c68", accent: "7b9bb8"),
    Style(name: "dark", background: nil, accent: "8faccc"),
    Style(name: "tinted", background: "101010", accent: "aaaaaa")
]
func color(_ hex: String) -> CGColor {
    let n = UInt32(hex, radix: 16)!
    return CGColor(colorSpace: srgb, components: [CGFloat((n >> 16) & 255)/255, CGFloat((n >> 8) & 255)/255, CGFloat(n & 255)/255, 1])!
}
func icon(_ style: Style, pixels: Int) -> CGImage {
    // Default/store PNGs are opaque RGB. Only the optional dark master has alpha.
    let alpha: CGImageAlphaInfo = style.background == nil ? .premultipliedLast : .noneSkipLast
    let context = CGContext(data: nil, width: pixels, height: pixels, bitsPerComponent: 8, bytesPerRow: pixels*4, space: srgb, bitmapInfo: alpha.rawValue)!
    context.setAllowsAntialiasing(true)
    context.setShouldAntialias(true)
    let edge = CGFloat(pixels)
    if let background = style.background {
        context.setFillColor(color(background))
        context.fill(CGRect(x: 0, y: 0, width: edge, height: edge))
    }
    // SVG coordinates are top-left based. Center the approved 81 × 56 mark.
    context.translateBy(x: 0, y: edge)
    context.scaleBy(x: 1, y: -1)
    let scale = edge * 0.72 / 81
    context.translateBy(x: (edge - 81*scale)/2, y: (edge - 56*scale)/2)
    context.scaleBy(x: scale, y: scale)
    context.setFillColor(color("ffffff"))
    context.fill(CGRect(x: 0, y: 0, width: 13, height: 56))
    context.fill(CGRect(x: 24, y: 0, width: 14, height: 56))
    let k = CGMutablePath()
    k.move(to: CGPoint(x: 38, y: 28))
    for point in [(64,0),(81,0),(53,28),(81,56),(64,56)] {
        k.addLine(to: CGPoint(x: point.0, y: point.1))
    }
    k.closeSubpath()
    context.addPath(k); context.fillPath()
    let joint = CGMutablePath()
    joint.move(to: CGPoint(x: 38, y: 16))
    joint.addLine(to: CGPoint(x: 50, y: 28))
    joint.addLine(to: CGPoint(x: 38, y: 40))
    joint.closeSubpath()
    context.setFillColor(color(style.accent)); context.addPath(joint); context.fillPath()
    return context.makeImage()!
}
func save(_ image: CGImage, to url: URL) throws {
    try files.createDirectory(at: url.deletingLastPathComponent(), withIntermediateDirectories: true)
    guard let destination = CGImageDestinationCreateWithURL(url as CFURL, UTType.png.identifier as CFString, 1, nil) else { fatalError("Cannot create PNG") }
    CGImageDestinationAddImage(destination, image, nil)
    guard CGImageDestinationFinalize(destination) else { fatalError("Cannot save PNG") }
}
try files.createDirectory(at: assets, withIntermediateDirectories: true)
let dimensions = [20,29,40,58,60,76,80,87,120,152,167,180,1024]
var images: [[String:Any]] = []
for style in styles {
    let filename = "Irvkit-AppIcon-\(style.name)-1024.png"
    try save(icon(style, pixels: 1024), to: assets.appendingPathComponent(filename))
    var entry: [String:Any] = ["filename":filename,"idiom":"universal","platform":"ios","size":"1024x1024"]
    if style.name != "default" { entry["appearances"] = [["appearance":"luminosity","value":style.name]] }
    images.append(entry)
    for size in dimensions {
        try save(icon(style,pixels:size),to:exports.appendingPathComponent("\(style.name)/Irvkit-\(size).png"))
    }
}
let contents: [String:Any] = ["images":images,"info":["author":"xcode","version":1]]
try JSONSerialization.data(withJSONObject: contents, options:[.prettyPrinted,.sortedKeys]).write(to:assets.appendingPathComponent("Contents.json"))
// Remove only obsolete PNGs from this AppIcon set, not other asset catalogs.
let expected = Set(images.compactMap { $0["filename"] as? String })
for url in try files.contentsOfDirectory(at:assets,includingPropertiesForKeys:nil) where url.pathExtension.lowercased() == "png" && !expected.contains(url.lastPathComponent) {
    try files.removeItem(at:url)
}
let slots: [[String:Any]] = [
    ["device":"iPhone","points":"20","scales":[2,3]],
    ["device":"iPhone","points":"29","scales":[2,3]],
    ["device":"iPhone","points":"40","scales":[2,3]],
    ["device":"iPhone","points":"60","scales":[2,3]],
    ["device":"iPad","points":"20","scales":[1,2]],
    ["device":"iPad","points":"29","scales":[1,2]],
    ["device":"iPad","points":"40","scales":[1,2]],
    ["device":"iPad","points":"76","scales":[1,2]],
    ["device":"iPad Pro","points":"83.5","scales":[2]],
    ["device":"App Store","points":"1024","scales":[1]]
]
let manifest:[String:Any] = ["brand":"Irvkit","mark":"IK","pixels":dimensions,"styles":styles.map{$0.name},"referenceSlots":slots,"assetCatalog":"AppIcon.appiconset","note":"Xcode compiles device sizes from the three 1024px masters; exported sizes are reference/reuse files, not additional app resources."]
try JSONSerialization.data(withJSONObject:manifest,options:[.prettyPrinted,.sortedKeys]).write(to:exports.appendingPathComponent("manifest.json"))
// Contact sheet for review. Rounded masks are preview-only, never baked into PNG masters.
let preview = NSBitmapImageRep(bitmapDataPlanes:nil,pixelsWide:900,pixelsHigh:350,bitsPerSample:8,samplesPerPixel:4,hasAlpha:true,isPlanar:false,colorSpaceName:.deviceRGB,bytesPerRow:0,bitsPerPixel:0)!
NSGraphicsContext.saveGraphicsState()
NSGraphicsContext.current = NSGraphicsContext(bitmapImageRep:preview)
NSColor(calibratedWhite:0.95,alpha:1).setFill();NSBezierPath(rect:NSRect(x:0,y:0,width:900,height:350)).fill()
for (i,style) in styles.enumerated() {
    let rect=NSRect(x:CGFloat(70+i*285),y:85,width:190,height:190)
    NSGraphicsContext.saveGraphicsState()
    NSBezierPath(roundedRect:rect,xRadius:42,yRadius:42).addClip()
    if style.background == nil { NSColor(calibratedWhite:0.08,alpha:1).setFill();NSBezierPath(rect:rect).fill() }
    NSImage(cgImage:icon(style,pixels:1024),size:NSSize(width:1024,height:1024)).draw(in:rect)
    NSGraphicsContext.restoreGraphicsState()
    let label=style.name.capitalized as NSString
    let attributes:[NSAttributedString.Key:Any]=[.font:NSFont.systemFont(ofSize:20,weight:.medium),.foregroundColor:NSColor.darkGray]
    let size=label.size(withAttributes:attributes)
    label.draw(at:NSPoint(x:rect.midX-size.width/2,y:40),withAttributes:attributes)
}
NSGraphicsContext.restoreGraphicsState()
try preview.representation(using:.png,properties:[:])!.write(to:previewURL)
print("Generated 3 AppIcon masters and \(styles.count*dimensions.count) size/style PNGs for iPhone, iPad and App Store.")
print("Preview: \(previewURL.path)")
