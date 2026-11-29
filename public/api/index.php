<?php
declare(strict_types=1);
require __DIR__ . '/../inc/util.php';

$a = (string)($_GET['a'] ?? '');
$method = $_SERVER['REQUEST_METHOD'];

function body(): array
{
    static $b = null;
    if ($b !== null) return $b;
    $raw = file_get_contents('php://input') ?: '';
    $b = json_decode($raw, true);
    if (!is_array($b)) $b = $_POST ?: [];
    return $b;
}

function need_admin(): void
{
    if (!is_admin()) json_out(['error' => 'auth'], 401);
    $t = $_SERVER['HTTP_X_CSRF'] ?? '';
    if ($_SERVER['REQUEST_METHOD'] !== 'GET' && !hash_equals(csrf_token(), (string)$t)) {
        json_out(['error' => 'csrf'], 403);
    }
}

function load_product(int $id): ?array
{
    $st = db()->prepare('SELECT * FROM products WHERE id = ?');
    $st->execute([$id]);
    return $st->fetch() ?: null;
}

function save_imgs(int $id, array $imgs): void
{
    $imgs = array_slice(array_values($imgs), 0, MAX_PHOTOS);
    db()->prepare('UPDATE products SET img = ?, imgs = ?, updated_at = ? WHERE id = ?')
        ->execute([$imgs[0] ?? null, $imgs ? json_encode($imgs, JSON_UNESCAPED_SLASHES) : null, time(), $id]);
}

function drop_file(?string $img): void
{
    if ($img && str_starts_with($img, '/uploads/') && !str_contains($img, '..')) @unlink(__DIR__ . '/..' . $img);
}

function clean_str($v, int $max): ?string
{
    if ($v === null) return null;
    $v = trim((string)$v);
    $v = preg_replace('/[\x00-\x08\x0B\x0C\x0E-\x1F]/u', '', $v) ?? '';
    return $v === '' ? null : mb_substr($v, 0, $max);
}

try {
    switch ($a) {

        // ---------- Витрина ----------
        case 'catalog':
            $rows = db()->query('SELECT * FROM products WHERE active = 1 ORDER BY id')->fetchAll();
            header('Cache-Control: public, max-age=60');
            json_out(['products' => array_map('product_public', $rows), 'settings' => public_settings()]);

        case 'product':
            $st = db()->prepare('SELECT id, desc_ru, desc_kz, desc_en FROM products WHERE id = ? AND active = 1');
            $st->execute([(int)($_GET['id'] ?? 0)]);
            $p = $st->fetch();
            if (!$p) json_out(['error' => 'not_found'], 404);
            json_out(['id' => (int)$p['id'], 'd' => ['ru' => $p['desc_ru'], 'kz' => $p['desc_kz'], 'en' => $p['desc_en']]]);

        case 'order':
            if ($method !== 'POST') json_out(['error' => 'method'], 405);
            if (rate_limited('order', 10, 600)) json_out(['error' => 'too_many'], 429);
            $b = body();
            $items = is_array($b['items'] ?? null) ? array_slice($b['items'], 0, 200) : [];
            if (!$items) json_out(['error' => 'empty'], 400);
            $ids = array_values(array_filter(array_map(fn($i) => (int)($i['id'] ?? 0), $items)));
            if (!$ids) json_out(['error' => 'empty'], 400);
            $in = implode(',', array_fill(0, count($ids), '?'));
            $st = db()->prepare("SELECT id, name_ru, unit, price FROM products WHERE id IN ($in)");
            $st->execute($ids);
            $byId = [];
            foreach ($st->fetchAll() as $r) $byId[(int)$r['id']] = $r;
            $lines = [];
            $total = 0;
            foreach ($items as $i) {
                $p = $byId[(int)($i['id'] ?? 0)] ?? null;
                $q = max(1, min(9999, (int)($i['q'] ?? 1)));
                if (!$p) continue;
                $sum = ((int)$p['price']) * $q;
                $total += $sum;
                $lines[] = ['id' => (int)$p['id'], 'n' => $p['name_ru'], 'u' => $p['unit'], 'q' => $q, 'p' => $p['price'] === null ? null : (int)$p['price']];
            }
            if (!$lines) json_out(['error' => 'empty'], 400);
            $lang = (string)($b['lang'] ?? 'ru');
            if (!in_array($lang, LANGS, true)) $lang = 'ru';
            db()->prepare('INSERT INTO orders (created_at, client, phone, address, comment, items, total, monthly, lang, ip) VALUES (?,?,?,?,?,?,?,?,?,?)')
                ->execute([
                    time(),
                    clean_str($b['client'] ?? null, 200),
                    clean_str($b['phone'] ?? null, 40),
                    clean_str($b['address'] ?? null, 250),
                    clean_str($b['comment'] ?? null, 1000),
                    json_encode($lines, JSON_UNESCAPED_UNICODE),
                    $total,
                    !empty($b['monthly']) ? 1 : 0,
                    $lang,
                    client_ip(),
                ]);
            $orderId = (int)db()->lastInsertId();
            add_hit('order');
            json_out(['id' => $orderId, 'total' => $total, 'lines' => $lines]);

        // ---------- Вход в админку ----------
        case 'login':
            if ($method !== 'POST') json_out(['error' => 'method'], 405);
            if (rate_limited('login', 8, 900)) json_out(['error' => 'too_many'], 429);
            $b = body();
            $st = db()->prepare('SELECT id, pass_hash FROM users WHERE login = ?');
            $st->execute([(string)($b['login'] ?? '')]);
            $u = $st->fetch();
            if (!$u || !password_verify((string)($b['pass'] ?? ''), $u['pass_hash'])) {
                add_hit('login');
                usleep(400000);
                json_out(['error' => 'bad_login'], 401);
            }
            start_session();
            session_regenerate_id(true);
            $_SESSION['uid'] = (int)$u['id'];
            unset($_SESSION['csrf']);
            json_out(['ok' => 1, 'csrf' => csrf_token()]);

        case 'logout':
            start_session();
            $_SESSION = [];
            session_destroy();
            json_out(['ok' => 1]);

        case 'me':
            json_out(['admin' => is_admin(), 'csrf' => is_admin() ? csrf_token() : null]);

        // ---------- Админка: товары ----------
        case 'admin_products':
            need_admin();
            $rows = db()->query('SELECT * FROM products ORDER BY id DESC')->fetchAll();
            foreach ($rows as &$r) {
                foreach (['id', 'price', 'stock', 'is_new', 'is_hit', 'active', 'updated_at'] as $k) {
                    if ($r[$k] !== null) $r[$k] = (int)$r[$k];
                }
                $r['imgs'] = product_imgs($r);
            }
            json_out(['products' => $rows, 'cats' => cats()]);

        case 'product_save':
            need_admin();
            $b = body();
            $id = (int)($b['id'] ?? 0);
            $name = clean_str($b['name_ru'] ?? null, 255);
            if (!$name) json_out(['error' => 'Укажите название на русском'], 400);
            $cat = array_key_exists($b['cat'] ?? '', cats()) ? $b['cat'] : 'instr';
            $price = ($b['price'] ?? '') === '' || $b['price'] === null ? null : max(0, (int)$b['price']);
            $f = [
                'name_ru' => $name,
                'name_kz' => clean_str($b['name_kz'] ?? null, 255),
                'name_en' => clean_str($b['name_en'] ?? null, 255),
                'cat' => $cat,
                'unit' => clean_str($b['unit'] ?? null, 16) ?? 'шт',
                'price' => $price,
                'stock' => max(0, (int)($b['stock'] ?? 0)),
                'is_new' => !empty($b['is_new']) ? 1 : 0,
                'is_hit' => !empty($b['is_hit']) ? 1 : 0,
                'active' => array_key_exists('active', $b) ? (!empty($b['active']) ? 1 : 0) : 1,
                'desc_ru' => clean_str($b['desc_ru'] ?? null, 5000),
                'desc_kz' => clean_str($b['desc_kz'] ?? null, 5000),
                'desc_en' => clean_str($b['desc_en'] ?? null, 5000),
                'updated_at' => time(),
            ];
            $pdo = db();
            if ($id > 0) {
                $set = implode(', ', array_map(fn($k) => "$k = ?", array_keys($f)));
                $pdo->prepare("UPDATE products SET $set WHERE id = ?")->execute([...array_values($f), $id]);
            } else {
                $cols = implode(', ', array_keys($f));
                $qs = implode(', ', array_fill(0, count($f), '?'));
                $pdo->prepare("INSERT INTO products ($cols) VALUES ($qs)")->execute(array_values($f));
                $id = (int)$pdo->lastInsertId();
            }
            json_out(['ok' => 1, 'id' => $id]);

        case 'product_delete':
            need_admin();
            $id = (int)(body()['id'] ?? 0);
            $p = load_product($id);
            db()->prepare('DELETE FROM products WHERE id = ?')->execute([$id]);
            if ($p) foreach (product_imgs($p) as $img) drop_file($img);
            json_out(['ok' => 1]);

        case 'upload':
            need_admin();
            $id = (int)($_POST['id'] ?? 0);
            $f = $_FILES['file'] ?? null;
            if (!$id || !$f || $f['error'] !== UPLOAD_ERR_OK) json_out(['error' => 'Файл не получен'], 400);
            if ($f['size'] > 6 * 1024 * 1024) json_out(['error' => 'Файл больше 6 МБ'], 400);
            $info = @getimagesize($f['tmp_name']);
            $ext = [IMAGETYPE_JPEG => 'jpg', IMAGETYPE_PNG => 'png', IMAGETYPE_WEBP => 'webp'][$info[2] ?? 0] ?? null;
            if (!$ext) json_out(['error' => 'Нужно фото JPG, PNG или WEBP'], 400);
            $dir = __DIR__ . '/../uploads';
            if (!is_dir($dir)) mkdir($dir, 0755, true);
            $name = 'p' . $id . '_' . bin2hex(random_bytes(6)) . '.' . $ext;
            if (!move_uploaded_file($f['tmp_name'], "$dir/$name")) json_out(['error' => 'Не удалось сохранить файл'], 500);
            @chmod("$dir/$name", 0644);
            $p = load_product($id);
            if (!$p) { @unlink("$dir/$name"); json_out(['error' => 'Товар не найден'], 404); }
            $imgs = product_imgs($p);
            if (count($imgs) >= MAX_PHOTOS) { @unlink("$dir/$name"); json_out(['error' => 'У товара уже ' . MAX_PHOTOS . ' фото, это максимум'], 400); }
            $imgs[] = "/uploads/$name";
            save_imgs($id, $imgs);
            json_out(['ok' => 1, 'img' => $imgs[0], 'imgs' => $imgs]);

        case 'photo_delete':
            // Удалить одно фото (img) или, для старой версии админки, главное
            need_admin();
            $id = (int)(body()['id'] ?? 0);
            $p = load_product($id);
            if (!$p) json_out(['error' => 'Товар не найден'], 404);
            $imgs = product_imgs($p);
            $img = (string)(body()['img'] ?? ($imgs[0] ?? ''));
            if (!in_array($img, $imgs, true)) json_out(['error' => 'Фото не найдено'], 404);
            $imgs = array_values(array_filter($imgs, fn($x) => $x !== $img));
            save_imgs($id, $imgs);
            drop_file($img);
            json_out(['ok' => 1, 'img' => $imgs[0] ?? null, 'imgs' => $imgs]);

        case 'photo_order':
            // Новый порядок фото; первое становится главным
            need_admin();
            $id = (int)(body()['id'] ?? 0);
            $p = load_product($id);
            if (!$p) json_out(['error' => 'Товар не найден'], 404);
            $imgs = product_imgs($p);
            $new = body()['imgs'] ?? [];
            if (!is_array($new)) json_out(['error' => 'Неверные данные'], 400);
            $new = array_values(array_unique(array_filter($new, fn($x) => is_string($x) && in_array($x, $imgs, true))));
            foreach ($imgs as $x) if (!in_array($x, $new, true)) $new[] = $x;
            save_imgs($id, $new);
            json_out(['ok' => 1, 'img' => $new[0] ?? null, 'imgs' => $new]);

        case 'import':
            // Обновление цен и остатков из прайса 1С. Строки уже разобраны в браузере.
            need_admin();
            $rows = body()['rows'] ?? [];
            if (!is_array($rows) || count($rows) > 5000) json_out(['error' => 'Неверные данные'], 400);
            $pdo = db();
            $byName = [];
            foreach ($pdo->query('SELECT id, name_ru, price, stock FROM products') as $r) {
                $byName[mb_strtolower(preg_replace('/\s+/u', ' ', trim($r['name_ru'])))] = $r;
            }
            $upd = $pdo->prepare('UPDATE products SET price = ?, stock = ?, updated_at = ? WHERE id = ?');
            $ins = $pdo->prepare('INSERT INTO products (name_ru, cat, unit, price, stock, is_new, updated_at) VALUES (?, ?, ?, ?, ?, 1, ?)');
            $u = 0; $n = 0; $same = 0;
            $pdo->beginTransaction();
            foreach ($rows as $r) {
                $name = clean_str($r['name'] ?? null, 255);
                if (!$name) continue;
                $price = isset($r['price']) && is_numeric($r['price']) ? (int)round((float)$r['price']) : null;
                $stock = max(0, (int)floor((float)($r['stock'] ?? 0)));
                $key = mb_strtolower(preg_replace('/\s+/u', ' ', $name));
                if (isset($byName[$key])) {
                    $p = $byName[$key];
                    if ((string)$p['price'] !== (string)$price || (int)$p['stock'] !== $stock) {
                        $upd->execute([$price, $stock, time(), $p['id']]);
                        $u++;
                    } else {
                        $same++;
                    }
                } elseif ($price !== null) {
                    $ins->execute([mb_strtoupper(mb_substr($name, 0, 1)) . mb_substr($name, 1), 'instr', clean_str($r['unit'] ?? null, 16) ?? 'шт', $price, $stock, time()]);
                    $byName[$key] = ['id' => $pdo->lastInsertId(), 'price' => $price, 'stock' => $stock];
                    $n++;
                }
            }
            $pdo->commit();
            json_out(['ok' => 1, 'updated' => $u, 'added' => $n, 'same' => $same]);

        // ---------- Админка: настройки, заказы, пароль ----------
        case 'settings':
            need_admin();
            if ($method === 'POST') {
                $b = body();
                foreach (array_keys(DEFAULT_SETTINGS) as $k) {
                    if (!array_key_exists($k, $b)) continue;
                    $v = clean_str($b[$k], 2000) ?? '';
                    if ($k === 'wa') $v = preg_replace('/\D/', '', $v);
                    if (in_array($k, ['from', 'to'], true) && !preg_match('/^\d{2}:\d{2}$/', $v)) continue;
                    if ($k === 'days' && !in_array($v, ['5', '6', '7'], true)) continue;
                    set_setting($k, $v);
                }
            }
            json_out(['settings' => array_merge(array_intersect_key(settings(), DEFAULT_SETTINGS), array_intersect_key(public_settings(), DEFAULT_SETTINGS))]);

        case 'orders':
            need_admin();
            $rows = db()->query('SELECT * FROM orders ORDER BY id DESC LIMIT 300')->fetchAll();
            foreach ($rows as &$r) $r['items'] = json_decode($r['items'], true);
            json_out(['orders' => $rows]);

        case 'password':
            need_admin();
            $b = body();
            $new = (string)($b['new'] ?? '');
            if (mb_strlen($new) < 10) json_out(['error' => 'Новый пароль должен быть не короче 10 символов'], 400);
            $st = db()->prepare('SELECT pass_hash FROM users WHERE id = ?');
            $st->execute([$_SESSION['uid']]);
            if (!password_verify((string)($b['old'] ?? ''), (string)$st->fetchColumn())) json_out(['error' => 'Текущий пароль неверный'], 400);
            db()->prepare('UPDATE users SET pass_hash = ? WHERE id = ?')->execute([password_hash($new, PASSWORD_DEFAULT), $_SESSION['uid']]);
            json_out(['ok' => 1]);

        default:
            json_out(['error' => 'unknown'], 404);
    }
} catch (Throwable $ex) {
    error_log('[mstom api] ' . $ex->getMessage());
    json_out(['error' => 'server'], 500);
}
