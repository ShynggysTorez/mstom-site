<?php
declare(strict_types=1);
require __DIR__ . '/inc/util.php';

// Установка запускается один раз: создаёт таблицы, загружает каталог из прайса и создаёт администратора.
// После установки страница закрывается сама.

if (is_installed()) {
    http_response_code(403);
    exit('Сайт уже установлен. Вход в админку: /admin/');
}

$err = '';
$done = false;
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $login = trim((string)($_POST['login'] ?? ''));
    $pass = (string)($_POST['pass'] ?? '');
    $pass2 = (string)($_POST['pass2'] ?? '');
    if (!preg_match('/^[A-Za-z0-9_.-]{3,32}$/', $login)) {
        $err = 'Логин: 3–32 символа, латиница, цифры, точка, дефис или подчёркивание.';
    } elseif (mb_strlen($pass) < 10) {
        $err = 'Пароль должен быть не короче 10 символов.';
    } elseif ($pass !== $pass2) {
        $err = 'Пароли не совпадают.';
    } else {
        $pdo = db();
        foreach (schema_sql() as $sql) $pdo->exec($sql);
        $pdo->beginTransaction();
        $cnt = (int)$pdo->query('SELECT COUNT(*) FROM products')->fetchColumn();
        if ($cnt === 0) {
            $seed = json_decode((string)file_get_contents(__DIR__ . '/inc/seed/catalog.json'), true) ?: [];
            $ins = $pdo->prepare('INSERT INTO products (name_ru, cat, unit, price, stock, is_new, updated_at) VALUES (?, ?, ?, ?, ?, ?, ?)');
            foreach ($seed as $p) {
                $ins->execute([$p['name'], $p['cat'], $p['unit'] ?: 'шт', $p['price'], (int)$p['stock'], (int)$p['is_new'], time()]);
            }
        }
        foreach (DEFAULT_SETTINGS as $k => $v) {
            $st = $pdo->prepare('SELECT COUNT(*) FROM settings WHERE k = ?');
            $st->execute([$k]);
            if (!$st->fetchColumn()) set_setting($k, $v);
        }
        $pdo->prepare('INSERT INTO users (login, pass_hash, created_at) VALUES (?, ?, ?)')
            ->execute([$login, password_hash($pass, PASSWORD_DEFAULT), time()]);
        set_setting('installed', (string)time());
        $pdo->commit();
        $done = true;
    }
}
?><!doctype html>
<html lang="ru"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex">
<title>Установка сайта M Stom</title>
<style>
body{margin:0;font:16px/1.5 system-ui,sans-serif;background:#f4f7fc;color:#14224f;display:grid;place-items:center;min-height:100vh;padding:20px;box-sizing:border-box}
form,.ok{background:#fff;border-radius:18px;padding:28px;max-width:420px;width:100%;box-shadow:0 10px 40px rgba(27,47,107,.1)}
h1{margin:0 0 6px;font-size:24px}p{color:#5b6b90;margin:0 0 16px}
label{display:block;font-size:14px;margin:12px 0 4px;color:#5b6b90}
input{width:100%;box-sizing:border-box;height:46px;border:1px solid #d6e0ef;border-radius:10px;padding:0 12px;font-size:16px}
button,a.b{display:block;width:100%;margin-top:18px;height:50px;border:0;border-radius:12px;background:#1e56c8;color:#fff;font-weight:700;font-size:16px;text-align:center;line-height:50px;text-decoration:none;cursor:pointer}
.err{background:#fdecec;color:#9b1c1c;padding:10px 12px;border-radius:10px;font-size:14px}
</style></head><body>
<?php if ($done): ?>
<div class="ok"><h1>Готово</h1><p>Таблицы созданы, каталог загружен, администратор добавлен. Эта страница больше не откроется.</p><a class="b" href="/admin/">Перейти в админку</a></div>
<?php else: ?>
<form method="post" autocomplete="off">
<h1>Установка сайта</h1>
<p>Создадим базу, загрузим 770 товаров из прайса и администратора.</p>
<?php if ($err): ?><div class="err"><?= e($err) ?></div><?php endif; ?>
<label for="login">Логин администратора</label><input id="login" name="login" required value="<?= e($_POST['login'] ?? 'admin') ?>">
<label for="pass">Пароль (не короче 10 символов)</label><input id="pass" name="pass" type="password" required minlength="10">
<label for="pass2">Повторите пароль</label><input id="pass2" name="pass2" type="password" required minlength="10">
<button type="submit">Установить</button>
</form>
<?php endif; ?>
</body></html>
