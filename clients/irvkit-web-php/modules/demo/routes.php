<?php
// 不要 require bootstrap，这里只注册路由
$ROUTES['/demo'] = function () {
    $title = "Demo module · NovaKit";
    include __DIR__ . '/views/demo.php';
};
