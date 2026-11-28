<?php
declare(strict_types=1);
require __DIR__ . '/inc/util.php';
header('Content-Type: text/plain; charset=utf-8');
echo "User-agent: *\nDisallow: /admin/\nDisallow: /api/\nDisallow: /install.php\nAllow: /\n\nSitemap: " . site_url() . "/sitemap.xml\n";
