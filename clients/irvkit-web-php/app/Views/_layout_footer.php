</main>

<footer class="nk-footer">
    <div class="nk-container ir-footer-inner">
        <div class="ir-footer-main">
            <a class="ir-footer-brand" href="/"><img class="ir-footer-logo" src="/assets/design/images/irvkit-logo.svg?v=ik-1" width="143" height="36" alt="Irvkit"><span>Build beyond the starting point.</span></a>
            <nav aria-label="Footer"><a href="/#hero-title">Kit architecture</a><a href="/#projects">Selected work</a><a href="/social">Demo</a><a href="mailto:irvkit.com@gmail.com">Contact</a></nav>
        </div>
        <div class="ir-footer-bottom"><span>© <?= date('Y') ?> Irvkit. All rights reserved.</span><span>PHP API · SwiftUI · Web</span></div>
    </div>
</footer>

<script type="module" src="/assets/js/app.js"></script>
<div id="nkLoading" class="nk-loading" aria-hidden="true">
  <div class="nk-spinner" role="status" aria-label="Loading"></div>
</div>
<script type="module">
  import '/assets/js/loading.js';
</script>
<script type="module">
  import * as http from '/assets/js/http.js';
  window.$http = http; // 可选：暴露给页面脚本使用
</script>



</body>

</html>