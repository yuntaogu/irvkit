<?php 
$title = "Support & Contact · " . AppInfo::siteName();
$metaDesc = "Contact the Irvkit maintainer for commercial inquiries, integration support, and technical assistance.";
$pageClass = 'ir-contact-page';
include __DIR__ . '/_layout_header.php'; ?>

<header class="ir-contact-heading"><div class="ir-kicker">CONTACT IRVKIT</div><h1 class="nk-h1">Let’s talk about your project.</h1><p class="ir-lead">Questions about Irvkit, integration, or custom development? Tell us what you are building.</p><a class="ir-contact-email" href="mailto:irvkit.com@gmail.com">irvkit@gmail.com <span aria-hidden="true">↗</span></a></header>
<section class="ir-contact-topics" aria-labelledby="contact-topics-title"><h2 id="contact-topics-title">How we can help</h2><div class="ir-support-row"><span>01</span><div><h3>Integration &amp; architecture</h3><p>Discuss how the PHP API, iOS app, and web client can fit into your project.</p></div></div><div class="ir-support-row"><span>02</span><div><h3>Custom development</h3><p>Plan product-specific modules, services, and screens around your requirements.</p></div></div><div class="ir-support-row"><span>03</span><div><h3>Technical questions</h3><p>For a technical issue, include the affected client, your environment, and the steps to reproduce it.</p></div></div></section>
<section class="ir-contact-next" aria-label="Explore Irvkit"><div><h2>Get to know Irvkit.</h2><p>Take a look at the architecture or explore the web demo.</p></div><nav aria-label="Project resources"><a href="/#hero-title">View architecture →</a><a href="/social">Explore the demo →</a></nav></section>

<?php include __DIR__ . '/_layout_footer.php'; ?>