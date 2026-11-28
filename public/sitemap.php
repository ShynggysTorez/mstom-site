<?php
declare(strict_types=1);
require __DIR__ . '/inc/util.php';
header('Content-Type: application/xml; charset=utf-8');
$url = site_url();
echo '<?xml version="1.0" encoding="UTF-8"?>' . "\n";
echo '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">' . "\n";
echo '<url><loc>' . e($url) . '/</loc><changefreq>daily</changefreq><priority>1.0</priority></url>' . "\n";
foreach (db()->query('SELECT id, updated_at FROM products WHERE active = 1 ORDER BY id') as $p) {
    echo '<url><loc>' . e($url . '/p/' . $p['id']) . '</loc><lastmod>' . date('Y-m-d', (int)$p['updated_at'] ?: time()) . '</lastmod></url>' . "\n";
}
echo '</urlset>';
