</main>

<footer class="nk-footer">
    <div class="nk-container ir-footer-inner">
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