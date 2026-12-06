<?php
$title = 'Download Irvkit · PHP & SwiftUI Source Code';
$metaDesc = 'Download Irvkit source code from GitHub and set up the PHP API, web client, and native iOS app.';
$pageClass = 'ir-download-page';
include __DIR__ . '/_layout_header.php';
?>

<header class="ir-download-heading">
    <p class="ir-kicker">OPEN SOURCE · MIT LICENSE</p>
    <h1 class="nk-h1">Download Irvkit.</h1>
    <p class="ir-lead">A shared PHP API, web client, and native SwiftUI iOS app. Get the source and run it locally.</p>
</header>

<section class="ir-download-get" aria-label="Get the source">
    <div class="ir-source-actions">
        <a class="ir-source-button ir-source-github" href="https://github.com/yuntaogu/irvkit"><img src="/assets/github.svg" width="20" height="20" alt="">View on GitHub</a>
        <a class="ir-source-button" href="https://github.com/yuntaogu/irvkit/archive/refs/heads/main.zip">Download ZIP <span aria-hidden="true">↓</span></a>
    </div>
    <p class="ir-download-note">ZIP contains the current main branch source, rather than a versioned release.</p>

<div class="ir-download-clone">
    <div aria-labelledby="clone-title">
        <h2 id="clone-title">Clone the repository</h2>
        <p>Use Git to keep your local copy up to date.</p>
        <pre><code>git clone https://github.com/yuntaogu/irvkit.git
cd irvkit</code></pre>
        <p>Using the ZIP? Extract it and open a terminal in the extracted project root.</p>
        <a href="https://github.com/yuntaogu/irvkit/blob/main/LICENSE">Read the MIT license →</a>
    </div>
</div>
</section>
<div class="ir-download-grid">
    <aside class="ir-download-card ir-requirements" aria-labelledby="requirements-title">
        <h2 id="requirements-title">Before you start</h2>
        <ul>
            <li>PHP 8.1+, Composer, and MySQL 8+. Start MySQL before installation.</li>
            <li>PHP extensions: <code>pdo_mysql</code>, <code>curl</code>, <code>mbstring</code>, <code>session</code>, <code>openssl</code>, and <code>fileinfo</code>. Add GD for avatar resizing.</li>
            <li>macOS or Linux with Bash and Unix command-line tools; Windows users can use WSL2.</li>
            <li>For the optional native iOS client: macOS and Xcode.</li>
        </ul>
    </aside>

<section class="ir-download-card ir-install" aria-labelledby="install-title">
    <h2 id="install-title">Install &amp; run locally</h2>
    <ol>
        <li><h3>Run the terminal installer</h3><p>From the project root, run:</p><pre><code>php scripts/install.php</code></pre><p>Follow the prompts for your MySQL connection, an empty database, service ports, and your administrator account. The installer offers to install missing Composer dependencies, imports the schema, and generates your private configuration. No manual SQL import is required.</p></li>
        <li><h3>Start the services</h3><pre><code>bash scripts/dev.sh start</code></pre><p>Open the website and admin URLs printed in the terminal. Sign in with the administrator account you created, or register a new account on the website.</p></li>
        <li><h3>Explore the iOS app (optional)</h3><p>Open <code>clients/irvkit-app-ios/Irvkit.xcodeproj</code> in Xcode and choose the <code>Irvkit</code> scheme. For a physical iPhone, run <code>bash scripts/dev.sh restart --lan</code> before rebuilding the app.</p></li>
    </ol>
    <p>Stop the local services with <code>bash scripts/dev.sh stop</code>.</p>
    <nav class="ir-download-resources" aria-label="Installation documentation"><a href="https://github.com/yuntaogu/irvkit#readme">Project README →</a><a href="https://github.com/yuntaogu/irvkit/blob/main/scripts/DEVELOPMENT.md">Development guide →</a></nav>
</section>

</div>
<?php include __DIR__ . '/_layout_footer.php'; ?>
