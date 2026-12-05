//
//  PrivacyPolicyView.swift
//  Irvkit
//
//  Created by gyt on 10/16/25.
//


// Features/Legal/PrivacyPolicyView.swift
import SwiftUI

struct PrivacyPolicyView: View {
    private let md: String = """
> **Disclaimer**: This Privacy Policy template is provided for informational purposes only and does not constitute legal advice.

### 1. Overview
This Policy explains how **Irvkit** (“we”, “us”, “our”) collects, uses, and shares information when you use the Service.

### 2. Information We Collect
- **Account information**: email, username/handle, password (hashed), profile details.
- **Usage data**: app interactions, device information (model, OS version), logs, crash reports.
- **Cookies & similar technologies** (for web): session cookies for authentication and security.

We do **not** knowingly collect sensitive categories unless required by law and with your consent.

### 3. How We Use Information
- Provide and maintain the Service (authentication, content delivery);
- Protect against abuse, security incidents, and fraud;
- Improve features, performance, and user experience;
- Communicate with you (service notices, support).

### 4. Legal Bases (if applicable)
Where required by law (e.g., GDPR), we rely on one or more legal bases: performance of a contract, legitimate interests, consent (when obtained), and legal obligations.

### 5. Sharing of Information
We may share information with:
- Service providers that process data on our behalf (e.g., hosting, analytics);
- Authorities when required by law, or to protect rights, safety, or security.

We do **not** sell personal data.

### 6. International Transfers
If data is transferred across borders, we use appropriate safeguards permitted by applicable law.

### 7. Data Retention
We retain information for as long as needed to provide the Service, comply with legal obligations, resolve disputes, and enforce agreements. You may request deletion of your account; some data may be retained as required by law.

### 8. Security
We implement reasonable technical and organizational measures to protect information. No method of transmission or storage is 100% secure.

### 9. Your Rights
Depending on your jurisdiction, you may have rights to access, correct, delete, or port your data, and to object to or restrict certain processing. To exercise rights, contact **privacy@novakit.org**.

### 10. Children’s Privacy
The Service is not directed to children under the age of 13 (or the age of digital consent in your jurisdiction). We do not knowingly collect personal data from children.

### 11. Changes to this Policy
We may update this Policy from time to time. Material changes will be notified (e.g., in-app notice or email). Continued use constitutes acceptance.

### 12. Contact
For privacy inquiries: **privacy@novakit.org**.
"""

    var body: some View {
        LegalDocumentView(
            title: "Privacy Policy",
            lastUpdated: "2025-10-16",
            bodyMarkdown: md
        )
    }
}
