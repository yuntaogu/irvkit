//
//  TermsOfServiceView.swift
//  Irvkit
//
//  Created by gyt on 10/16/25.
//


// Features/Legal/TermsOfServiceView.swift
import SwiftUI

struct TermsOfServiceView: View {
    private let md: String = """
> **Disclaimer**: This Terms of Service template is provided for informational purposes only and does not constitute legal advice.

### 1. Acceptance of Terms
By creating an account or using **Irvkit** (“the Service”), you agree to these Terms. If you do not agree, do not use the Service.

### 2. Eligibility
You must be at least the age of majority in your jurisdiction (or have verifiable parental consent) to use the Service.

### 3. Accounts & Security
You are responsible for safeguarding your account credentials and for all activities under your account. Notify us immediately of any unauthorized use: **support@novakit.org**.

### 4. User Content
You retain ownership of the content you post. By posting, you grant **Irvkit** a worldwide, non-exclusive, royalty-free license to host, store, reproduce, and display your content for the purpose of operating the Service. You are solely responsible for your content and must ensure you have the necessary rights.

### 5. Prohibited Conduct
You agree **not** to:
- Violate any law or the rights of others;
- Post content that is illegal, abusive, hateful, harassing, or infringing;
- Attempt to interfere with or disrupt the Service or its infrastructure;
- Reverse engineer or probe non-public areas of the Service.

### 6. Intellectual Property
The Service and its original content, features, and functionality are owned by **Irvkit** and/or its licensors and are protected by applicable intellectual property laws.

### 7. Third-Party Services
The Service may link to third-party websites or services. We are not responsible for their content, policies, or practices.

### 8. Termination
We may suspend or terminate your access at any time if you violate these Terms or if required by law. You may stop using the Service at any time.

### 9. Disclaimers
The Service is provided on an **“AS IS”** and **“AS AVAILABLE”** basis. To the maximum extent permitted by law, we disclaim all warranties, express or implied, including merchantability, fitness for a particular purpose, and non-infringement.

### 10. Limitation of Liability
To the maximum extent permitted by law, **Irvkit** will not be liable for any indirect, incidental, special, consequential, or punitive damages, or any loss of profits or data.

### 11. Changes to the Terms
We may update these Terms from time to time. If changes are material, we will provide reasonable notice (e.g., in-app notice or email). Your continued use constitutes acceptance of the updated Terms.

### 12. Contact
Questions? Email **support@novakig.org**.
"""

    var body: some View {
        LegalDocumentView(
            title: "Terms of Service",
            lastUpdated: "2025-10-16",
            bodyMarkdown: md
        )
    }
}
