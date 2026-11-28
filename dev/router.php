<?php
// Локальная проверка без Apache: повторяет правила из public/.htaccess.
// Запуск из папки проекта:  php -S 127.0.0.1:8080 -t public dev/router.php
$root = dirname(__DIR__) . '/public';
$u = parse_url($_SERVER['REQUEST_URI'], PHP_URL_PATH);
if (preg_match('#^/p/(\d+)/?$#', $u, $m)) { $_GET['id'] = $m[1]; require "$root/product.php"; return true; }
if ($u === '/sitemap.xml') { require "$root/sitemap.php"; return true; }
if ($u === '/robots.txt') { require "$root/robots.php"; return true; }
if (preg_match('#^/inc/#', $u)) { http_response_code(403); echo 'Доступ запрещён'; return true; }
if ($u === '/api/' || $u === '/api') { require "$root/api/index.php"; return true; }
if ($u === '/admin/' || $u === '/admin') { require "$root/admin/index.php"; return true; }
return false;
