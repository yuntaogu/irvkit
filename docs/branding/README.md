# Irvkit iOS icons

The app icon uses the previously approved IK vector mark: a separate capital I
beside the angular K, white on slate blue, with a steel-blue joint accent.
It matches the website branding rather than introducing another logo.

`AppIcon.appiconset` contains 1024px Default, Dark, and Tinted masters. Xcode
compiles the sizes needed for supported iPhone/iPad devices, home screens,
notifications, Settings, search, and App Store. The Default master is opaque RGB
with square corners; the system applies the icon mask. Dark has a transparent
background; Tinted is grayscale. Rounded corners in the preview are illustrative.

`ios-icons/` includes 39 reference PNGs: 13 pixel sizes in each of 3 appearances:
20, 29, 40, 58, 60, 76, 80, 87, 120, 152, 167, 180, and 1024.
`manifest.json` maps the common point sizes and scales. These extra exports live
outside the iOS asset catalog so they are not bundled as unused app resources.
There are no watchOS or tvOS targets in this project; these are iPhone/iPad icons.

To regenerate on a Mac with Xcode/Swift installed, run from the project root:

```sh
swift scripts/generate-ios-icons.swift
```

The generator uses AppKit/CoreGraphics and needs no third-party image packages.
It updates the app icon set, reference sizes, manifest, and preview. Design geometry
and palette are defined in the generator. App identity, signing and business logic
are unaffected. Rebuild/install from Xcode to update the phone's icon; stop/relaunch
or restart the phone if its home-screen icon remains cached.

Apple reference: https://developer.apple.com/documentation/xcode/configuring-your-app-icon
