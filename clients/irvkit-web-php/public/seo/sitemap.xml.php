<?php
require_once __DIR__ . '/../../app/Support/seo.php';
header('Content-Type: application/xml; charset=utf-8');
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
foreach (seo_public_paths() as $path) {
    echo '  <url><loc>' . htmlspecialchars(seo_origin() . $path, ENT_XML1 | ENT_QUOTES, 'UTF-8') . '</loc></url>' . "\n";
}
echo '</urlset>';
