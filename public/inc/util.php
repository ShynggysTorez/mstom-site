<?php
declare(strict_types=1);
require_once __DIR__ . '/db.php';

const LANGS = ['ru', 'kz', 'en'];

function e(?string $s): string
{
    return htmlspecialchars((string)$s, ENT_QUOTES | ENT_SUBSTITUTE, 'UTF-8');
}

function cats(): array
{
    static $c = null;
    return $c ??= require __DIR__ . '/cats.php';
}

function client_ip(): string
{
    return substr($_SERVER['REMOTE_ADDR'] ?? '0.0.0.0', 0, 64);
}

/** Простое ограничение частоты: не больше $max событий вида $kind с одного IP за $win секунд */
function rate_limited(string $kind, int $max, int $win): bool
{
    $pdo = db();
    $now = time();
    $pdo->prepare('DELETE FROM hits WHERE ts < ?')->execute([$now - 86400]);
    $st = $pdo->prepare('SELECT COUNT(*) FROM hits WHERE kind = ? AND ip = ? AND ts > ?');
    $st->execute([$kind, client_ip(), $now - $win]);
    return (int)$st->fetchColumn() >= $max;
}

function add_hit(string $kind): void
{
    db()->prepare('INSERT INTO hits (kind, ip, ts) VALUES (?, ?, ?)')->execute([$kind, client_ip(), time()]);
}

function start_session(): void
{
    if (session_status() === PHP_SESSION_ACTIVE) return;
    $https = !empty($_SERVER['HTTPS']) && $_SERVER['HTTPS'] !== 'off';
    session_name('mstom_adm');
    session_set_cookie_params([
        'lifetime' => 0,
        'path' => '/',
        'secure' => $https,
        'httponly' => true,
        'samesite' => 'Strict',
    ]);
    session_start();
}

function csrf_token(): string
{
    start_session();
    if (empty($_SESSION['csrf'])) $_SESSION['csrf'] = bin2hex(random_bytes(32));
    return $_SESSION['csrf'];
}

function is_admin(): bool
{
    start_session();
    return !empty($_SESSION['uid']);
}

function json_out($data, int $code = 200): never
{
    http_response_code($code);
    header('Content-Type: application/json; charset=utf-8');
    header('Cache-Control: no-store');
    echo json_encode($data, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
    exit;
}

/** Товар в компактном виде для витрины */
function product_public(array $p): array
{
    return [
        'id' => (int)$p['id'],
        'n' => $p['name_ru'],
        'nk' => $p['name_kz'] ?: null,
        'ne' => $p['name_en'] ?: null,
        'c' => $p['cat'],
        'u' => $p['unit'],
        'p' => $p['price'] === null ? null : (int)$p['price'],
        's' => (int)$p['stock'],
        'nw' => (int)$p['is_new'],
        'h' => (int)$p['is_hit'],
        'i' => $p['img'] ?: null,
        'g' => count($g = product_imgs($p)) > 1 ? $g : null,
        'd' => ($p['desc_ru'] || $p['desc_kz'] || $p['desc_en']) ? 1 : 0,
    ];
}

function public_settings(): array
{
    $s = settings();
    $keys = ['wa', 'ig', 'phones', 'days', 'from', 'to', 'free_from', 'away_ru', 'away_kz', 'away_en', 'company'];
    $out = array_intersect_key($s, array_flip($keys));
    // Старые тексты автоответа из первой версии заменяем на новые
    $legacy = [
        'away_ru' => 'Здравствуйте! Спасибо за заказ.',
        'away_kz' => 'Сәлеметсіз бе! Тапсырысыңызға рахмет.',
        'away_en' => 'Hello! Thank you for your order.',
    ];
    foreach ($legacy as $k => $prefix) {
        if (isset($out[$k]) && str_starts_with((string)$out[$k], $prefix)) $out[$k] = DEFAULT_SETTINGS[$k];
    }
    return $out;
}

function asset(string $path): string
{
    $f = __DIR__ . '/../' . ltrim($path, '/');
    $v = is_file($f) ? substr(md5((string)filemtime($f)), 0, 8) : '1';
    return '/' . ltrim($path, '/') . '?v=' . $v;
}

function site_url(): string
{
    return rtrim(cfg()['site_url'] ?? '', '/');
}
