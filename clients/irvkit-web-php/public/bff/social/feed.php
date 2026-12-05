<?php
header('Content-Type: text/html; charset=utf-8');
// 返回追加的三条“HTML片段”，模拟分页
for ($i = 0; $i < 3; $i++) {
    $id = rand(200, 999);
    $likes = rand(0, 10);
    echo <<<HTML
<article class="post" data-post-id="{$id}">
  <header class="post__head">
    <div class="ava" aria-hidden="true"></div>
    <div>
      <div class="handle">@guest{$id} · <span class="time">now</span></div>
      <div class="name nk-muted">Guest #{$id}</div>
    </div>
  </header>
  <div class="post__body">This is a newly loaded post #{$id}.</div>
  <footer class="post__actions">
    <button class="iconbtn like" aria-pressed="false"><span>👍</span><span>Like</span><span class="count" data-like-count="{$likes}">{$likes}</span></button>
    <button class="iconbtn"><span>💬</span><span>Comment</span><span class="count">0</span></button>
  </footer>
</article>
HTML;
}
