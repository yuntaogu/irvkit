<?php
$title = 'Irvkit · Open-Source PHP & SwiftUI App Starter Kit';
$metaDesc = 'Build web and native iOS apps with Irvkit: an open-source PHP API, web client, and SwiftUI app with accounts, profiles, social features, and administration.';
$landingPage = true;
include __DIR__ . '/_layout_header.php';
?>
<div class="iv-page">
<section class="iv-hero" aria-labelledby="hero-title">
 <div class="iv-shell iv-hero-grid iv-product-grid">
  <div class="iv-hero-copy">
   <h1 id="hero-title">Web &amp; iOS.<br>Ready to build.</h1>
   <ul class="iv-feature-list" aria-label="Included clients and features">
    <li><strong>Web &amp; native iOS clients</strong><span>A responsive PHP website and a SwiftUI iOS app.</span></li>
    <li><strong>Shared PHP API</strong><span>Both clients use the same backend and data.</span></li>
    <li><strong>Accounts &amp; profiles</strong><span>Registration, sign-in, avatars, and profile editing.</span></li>
    <li><strong>Social &amp; administration</strong><span>Posts, comments, likes, plus web-based user management.</span></li>
   </ul>
   <div class="iv-actions"><a class="ir-source-button ir-source-github" href="https://github.com/yuntaogu/irvkit/archive/refs/heads/main.zip"><img src="/assets/github.svg" width="20" height="20" alt="">Download on GitHub <span aria-hidden="true">↓</span></a></div>
  </div>
  <figure class="iv-device-showcase" aria-label="Irvkit web and native iOS clients">
   <div class="iv-laptop"><div class="iv-laptop-screen"><div class="iv-browser-bar" aria-hidden="true"><i></i><i></i><i></i><span>Account Settings</span></div><img src="/assets/design/images/web-account-preview.png" width="2400" height="1996" alt="Irvkit web client showing account settings, profile editing, and password management." fetchpriority="high" decoding="async"></div><div class="iv-laptop-base" aria-hidden="true"></div></div>
   <div class="iv-phone"><img src="/assets/design/images/ios-login-preview.png" width="750" height="1334" alt="Irvkit native iOS client showing its email and password sign-in screen." decoding="async"></div>
  </figure>
 </div>
</section>

<section class="iv-tech" id="architecture" aria-labelledby="architecture-title">
 <div class="iv-shell iv-tech-grid">
  <div class="iv-tech-intro"><p class="iv-tech-label">TECHNICAL ARCHITECTURE</p><h2 id="architecture-title">Two clients.<br>One shared backend.</h2><p>A shared PHP API serves the web and native iOS clients, centralizing authentication, business logic, and data access.</p><a href="https://github.com/yuntaogu/irvkit">Explore the source <span aria-hidden="true">↗</span></a></div>
  <div class="iv-tech-diagram" role="img" aria-label="PHP Web and SwiftUI iOS clients connect through a REST JSON API to PHP controllers, services and repositories, backed by MySQL and file storage.">
   <div class="iv-tech-clients"><div><strong>Web</strong><span>PHP · BFF</span></div><div><strong>iOS</strong><span>SwiftUI</span></div></div>
   <div class="iv-tech-connector" aria-hidden="true"><span>REST / JSON</span></div>
   <div class="iv-tech-api"><strong>PHP API</strong><p>Auth · Users · Social · <strong class="iv-tech-custom">Custom modules</strong></p><p class="iv-tech-layers">Controllers <span>→</span> Services <span>→</span> Repositories</p></div>
   <div class="iv-tech-storage"><span>MySQL</span><span>File storage</span></div>
  </div>
 </div>
</section>
<section class="iv-project-strip" id="projects" aria-label="Selected projects">
 <div class="iv-shell iv-project-strip-inner">
  <p class="iv-project-strip-label">Selected projects</p>
  <a class="iv-project-name" href="https://www.skuair.com/" target="_blank" rel="noopener noreferrer"><strong>SKUair</strong><span>Inventory management</span></a>
  <a class="iv-project-name" href="https://www.thebiox.com/" target="_blank" rel="noopener noreferrer"><strong>TheBioX</strong><span>Life sciences commerce</span></a>
 </div>
</section>

<section class="iv-contact iv-contact-compact" id="contact"><div class="iv-shell iv-contact-inner"><div><h2>Have a project in mind?</h2><p>Custom development · Integration · Maintenance</p></div><a class="iv-button" href="mailto:irvkit.com@gmail.com">irvkit.com@gmail.com</a></div></section>
<footer class="iv-footer iv-shell"><div class="iv-footer-bottom"><span>© <?= date('Y') ?> Irvkit. All rights reserved.</span><span>PHP API · SwiftUI · Web</span></div></footer>
</div>
<?php include __DIR__ . '/_layout_footer.php'; ?>
