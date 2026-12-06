<?php
require_once __DIR__ . '/../../app/Support/seo.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\n";
if (seo_local()) {
    echo "Disallow: /\n";
} else {
    echo "Allow: /\nDisallow: /bff/\nDisallow: /admin/\n";
    echo 'Sitemap: ' . seo_origin() . "/sitemap.xml\n";
}
