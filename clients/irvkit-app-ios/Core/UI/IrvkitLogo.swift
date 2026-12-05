import SwiftUI

/// The approved website IK mark, drawn as vectors so it stays crisp at every scale.
struct IrvkitLogo: View {
    var body: some View {
        HStack(spacing: 13) {
            ZStack {
                IKMark().fill(Color(red: 48/255, green: 76/255, blue: 104/255))
                IKJoint().fill(Color(red: 123/255, green: 155/255, blue: 184/255))
            }
            .frame(width: 61, height: 42)
            Text("Irvkit")
                .font(.system(size: 38, weight: .semibold))
                .tracking(-1.5)
                .foregroundStyle(Color(red: 48/255, green: 76/255, blue: 104/255))
        }
        .accessibilityElement(children: .ignore)
        .accessibilityLabel("Irvkit")
    }
}

private struct IKMark: Shape {
    func path(in rect: CGRect) -> Path {
        var path = Path()
        path.addRect(CGRect(x: 0, y: 0, width: 13, height: 56))
        path.addRect(CGRect(x: 24, y: 0, width: 14, height: 56))
        path.move(to: CGPoint(x: 38, y: 28))
        for point in [(64,0),(81,0),(53,28),(81,56),(64,56)] {
            path.addLine(to: CGPoint(x: point.0, y: point.1))
        }
        path.closeSubpath()
        return path.applying(CGAffineTransform(scaleX: rect.width/81, y: rect.height/56))
    }
}
private struct IKJoint: Shape {
    func path(in rect: CGRect) -> Path {
        var path = Path()
        path.move(to: CGPoint(x: 38, y: 16))
        path.addLine(to: CGPoint(x: 50, y: 28))
        path.addLine(to: CGPoint(x: 38, y: 40))
        path.closeSubpath()
        return path.applying(CGAffineTransform(scaleX: rect.width/81, y: rect.height/56))
    }
}
