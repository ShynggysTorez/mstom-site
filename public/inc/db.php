<?php
declare(strict_types=1);

function cfg(): array
{
    static $c = null;
    if ($c === null) {
        $f = __DIR__ . '/config.php';
        if (!is_file($f)) {
            http_response_code(503);
            exit('Сайт еще не настроен: нет файла inc/config.php');
        }
        $c = require $f;
    }
    return $c;
}

function db(): PDO
{
    static $pdo = null;
    if ($pdo) return $pdo;
    $d = cfg()['db'];
    $opt = [
        PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
        PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
        PDO::ATTR_EMULATE_PREPARES => false,
    ];
    if (($d['driver'] ?? 'mysql') === 'sqlite') {
        $dir = dirname($d['sqlite']);
        if (!is_dir($dir)) mkdir($dir, 0775, true);
        $pdo = new PDO('sqlite:' . $d['sqlite'], null, null, $opt);
        $pdo->exec('PRAGMA foreign_keys=ON');
    } else {
        $dsn = sprintf('mysql:host=%s;dbname=%s;charset=utf8mb4', $d['host'] ?? 'localhost', $d['name']);
        $pdo = new PDO($dsn, $d['user'], $d['pass'], $opt);
    }
    migrate($pdo);
    return $pdo;
}

// Обновление структуры базы для уже работающего сайта (выполняется один раз)
function migrate(PDO $pdo): void
{
    try {
        $v = (int)$pdo->query("SELECT v FROM settings WHERE k = 'schema_v'")->fetchColumn();
    } catch (Throwable $e) {
        return; // база еще не установлена
    }
    if ($v >= 2) return;
    try { $pdo->exec('ALTER TABLE products ADD COLUMN imgs TEXT NULL'); } catch (Throwable $e) { /* колонка уже есть */ }
    $st = $pdo->prepare('UPDATE products SET imgs = ? WHERE id = ?');
    foreach ($pdo->query("SELECT id, img FROM products WHERE img IS NOT NULL AND img <> '' AND imgs IS NULL")->fetchAll() as $r) {
        $st->execute([json_encode([$r['img']], JSON_UNESCAPED_SLASHES), $r['id']]);
    }
    $sql = is_sqlite()
        ? "INSERT INTO settings (k, v) VALUES ('schema_v', '2') ON CONFLICT(k) DO UPDATE SET v = excluded.v"
        : "INSERT INTO settings (k, v) VALUES ('schema_v', '2') ON DUPLICATE KEY UPDATE v = VALUES(v)";
    $pdo->exec($sql);
}

const MAX_PHOTOS = 10;

function product_imgs(array $p): array
{
    $a = json_decode((string)($p['imgs'] ?? ''), true);
    if (!is_array($a)) $a = [];
    $a = array_values(array_filter($a, 'is_string'));
    if (!$a && !empty($p['img'])) $a = [$p['img']];
    return array_slice($a, 0, MAX_PHOTOS);
}

function is_sqlite(): bool
{
    return (cfg()['db']['driver'] ?? 'mysql') === 'sqlite';
}

function schema_sql(): array
{
    $ai = is_sqlite() ? 'INTEGER PRIMARY KEY AUTOINCREMENT' : 'INT UNSIGNED NOT NULL AUTO_INCREMENT PRIMARY KEY';
    $tail = is_sqlite() ? '' : ' ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci';
    return [
        "CREATE TABLE IF NOT EXISTS products (
            id $ai,
            name_ru VARCHAR(255) NOT NULL,
            name_kz VARCHAR(255) NULL,
            name_en VARCHAR(255) NULL,
            cat VARCHAR(32) NOT NULL DEFAULT 'instr',
            unit VARCHAR(16) NOT NULL DEFAULT 'шт',
            price INT NULL,
            stock INT NOT NULL DEFAULT 0,
            is_new TINYINT NOT NULL DEFAULT 0,
            is_hit TINYINT NOT NULL DEFAULT 0,
            active TINYINT NOT NULL DEFAULT 1,
            desc_ru TEXT NULL,
            desc_kz TEXT NULL,
            desc_en TEXT NULL,
            img VARCHAR(255) NULL,
            imgs TEXT NULL,
            updated_at INT NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS settings (
            k VARCHAR(64) NOT NULL PRIMARY KEY,
            v TEXT NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS users (
            id $ai,
            login VARCHAR(64) NOT NULL UNIQUE,
            pass_hash VARCHAR(255) NOT NULL,
            created_at INT NOT NULL DEFAULT 0
        )$tail",
        "CREATE TABLE IF NOT EXISTS orders (
            id $ai,
            created_at INT NOT NULL,
            client VARCHAR(255) NULL,
            phone VARCHAR(64) NULL,
            address VARCHAR(255) NULL,
            comment TEXT NULL,
            items TEXT NOT NULL,
            total INT NOT NULL DEFAULT 0,
            monthly TINYINT NOT NULL DEFAULT 0,
            lang VARCHAR(4) NOT NULL DEFAULT 'ru',
            ip VARCHAR(64) NULL
        )$tail",
        "CREATE TABLE IF NOT EXISTS hits (
            kind VARCHAR(16) NOT NULL,
            ip VARCHAR(64) NOT NULL,
            ts INT NOT NULL
        )$tail",
    ];
}

const DEFAULT_SETTINGS = [
    'wa'          => '77779998801',
    'ig'          => 'mstom.astana',
    'phones'      => '+7 777 999 88 01, +7 777 999 88 02, +7 777 999 88 05',
    'days'        => '5',
    'from'        => '09:00',
    'to'          => '18:00',
    'free_from'   => '20000',
    'away_ru'     => 'Здравствуйте! Сейчас нерабочее время. Напишите нам, и менеджер ответит в рабочее время.',
    'away_kz'     => 'Сәлеметсіз бе! Қазір жұмыс уақыты емес. Бізге жазыңыз, менеджер жұмыс уақытында жауап береді.',
    'away_en'     => 'Hello! We are closed right now. Leave us a message and our manager will reply during working hours.',
    'company'     => 'ТОО «M Stom trade company»',
];

function settings(): array
{
    static $s = null;
    if ($s !== null) return $s;
    $s = DEFAULT_SETTINGS;
    foreach (db()->query('SELECT k, v FROM settings') as $r) {
        $s[$r['k']] = $r['v'];
    }
    return $s;
}

function set_setting(string $k, string $v): void
{
    $pdo = db();
    $sql = is_sqlite()
        ? 'INSERT INTO settings (k, v) VALUES (?, ?) ON CONFLICT(k) DO UPDATE SET v = excluded.v'
        : 'INSERT INTO settings (k, v) VALUES (?, ?) ON DUPLICATE KEY UPDATE v = VALUES(v)';
    $pdo->prepare($sql)->execute([$k, $v]);
}

function is_installed(): bool
{
    try {
        $st = db()->prepare('SELECT v FROM settings WHERE k = ?');
        $st->execute(['installed']);
        return (bool)$st->fetchColumn();
    } catch (Throwable $e) {
        return false;
    }
}
