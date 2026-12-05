<?php
header('Content-Type: application/xml; charset=utf-8');
$base = ($_SERVER['REQUEST_SCHEME'] ?? 'http').'://'.($_SERVER['HTTP_HOST'] ?? 'localhost');
echo <<<XML
<?xml version="1.0" encoding="UTF-8"?>
<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">
  <url><loc>{$base}/</loc></url>
  <url><loc>{$base}/login</loc></url>
  <url><loc>{$base}/me</loc></url>
</urlset>
XML;
