<?php
$title = 'Irvkit · Build your next idea';
$metaDesc = 'A shared PHP API, native iOS app and web client. Explore Irvkit, selected projects, and custom development services.';
$landingPage = true;
include __DIR__ . '/_layout_header.php';
?>
<div class="iv-page">
<section class="iv-hero" aria-labelledby="hero-title">
 <div class="iv-shell iv-hero-grid">
  <div class="iv-hero-copy">
   <p class="iv-eyebrow">PHP API · WEB · NATIVE iOS</p>
   <h1 id="hero-title">One kit.<br>Every screen.</h1>
   <p class="iv-lead">A shared foundation for your next product.</p>
   <div class="iv-actions"><a class="iv-button" href="/social">Explore the demo <span aria-hidden="true">↗</span></a><a class="iv-button iv-button-outline" href="mailto:irvkit.com@gmail.com?subject=Irvkit%20project%20inquiry">Discuss your project</a></div>
  </div>
  <figure class="iv-architecture-art">
   <picture><source srcset="/assets/design/images/architecture-home-dark.webp" type="image/webp"><img src="/assets/design/images/architecture-home-dark.png" width="1536" height="1024" alt="Irvkit architecture: Web and SwiftUI iOS clients connect to a shared PHP API. Auth, Users, Social, and custom modules share controller, service, and repository layers backed by MySQL and file storage." fetchpriority="high" decoding="async"></picture>
  </figure>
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
<footer class="iv-footer iv-shell"><div class="iv-footer-main"><a class="iv-wordmark" href="/"><img class="ir-footer-logo" src="/assets/design/images/irvkit-logo.svg?v=ik-1" width="143" height="36" alt="Irvkit"><span>Build beyond the starting point.</span></a><nav aria-label="Footer"><a href="#hero-title">Kit architecture</a><a href="#projects">Selected work</a><a href="/social">Demo</a><a href="mailto:irvkit.com@gmail.com">Contact</a></nav></div><div class="iv-footer-bottom"><span>© <?= date('Y') ?> Irvkit. All rights reserved.</span><span>PHP API · SwiftUI · Web</span></div></footer>
</div>
<?php include __DIR__ . '/_layout_footer.php'; ?>
