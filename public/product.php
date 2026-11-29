<?php
declare(strict_types=1);
require __DIR__ . '/inc/util.php';

// Отдельная страница товара: ее находят Google и Яндекс, ей можно поделиться ссылкой.
$id = (int)($_GET['id'] ?? 0);
$st = db()->prepare('SELECT * FROM products WHERE id = ? AND active = 1');
$st->execute([$id]);
$p = $st->fetch();
if (!$p) {
    http_response_code(404);
    header('Content-Type: text/html; charset=utf-8');
    echo '<!doctype html><meta charset="utf-8"><title>Товар не найден</title><p style="font-family:sans-serif;padding:40px">Товар не найден. <a href="/">Вернуться в каталог</a></p>';
    exit;
}
$lang = (string)($_GET['lang'] ?? 'ru');
if (!in_array($lang, LANGS, true)) $lang = 'ru';
$name = $p['name_' . $lang] ?: $p['name_ru'];
$desc = $p['desc_' . $lang] ?: $p['desc_ru'];
$cat = cats()[$p['cat']][array_search($lang, LANGS, true)] ?? '';
$set = settings();
$url = site_url();
$price = $p['price'] === null ? null : (int)$p['price'];
$priceTxt = $price === null ? ['ru' => 'Цена по запросу', 'kz' => 'Бағасы сұраныс бойынша', 'en' => 'Price on request'][$lang] : number_format($price, 0, '', ' ') . ' ₸';
$inStock = (int)$p['stock'] > 0;
$T = [
    'ru' => ['stock' => 'В наличии', 'order' => 'Под заказ', 'wa' => 'Заказать в WhatsApp', 'back' => '← Весь каталог', 'cart' => 'Открыть в каталоге', 'nodesc' => 'Подробное описание уточняйте у менеджера.', 'hello' => 'Здравствуйте! Хочу заказать: '],
    'kz' => ['stock' => 'Қоймада бар', 'order' => 'Тапсырыспен', 'wa' => 'WhatsApp арқылы тапсырыс беру', 'back' => '← Барлық каталог', 'cart' => 'Каталогта ашу', 'nodesc' => 'Толық сипаттамасын менеджерден нақтылаңыз.', 'hello' => 'Сәлеметсіз бе! Тапсырыс бергім келеді: '],
    'en' => ['stock' => 'In stock', 'order' => 'On order', 'wa' => 'Order on WhatsApp', 'back' => '← Full catalog', 'cart' => 'Open in catalog', 'nodesc' => 'Ask our manager for full specifications.', 'hello' => 'Hello! I would like to order: '],
][$lang];
$wa = 'https://wa.me/' . preg_replace('/\D/', '', $set['wa']) . '?text=' . rawurlencode($T['hello'] . $p['name_ru'] . ' (' . $url . '/p/' . $id . ')');
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Product',
    'name' => $name,
    'category' => $cat,
    'url' => "$url/p/$id",
    'description' => $desc ?: $name,
];
$gal = product_imgs($p);
if ($gal) $ld['image'] = array_map(fn($x) => $url . $x, $gal);
if ($price !== null) {
    $ld['offers'] = [
        '@type' => 'Offer',
        'priceCurrency' => 'KZT',
        'price' => $price,
        'availability' => $inStock ? 'https://schema.org/InStock' : 'https://schema.org/BackOrder',
        'url' => "$url/p/$id",
    ];
}
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="<?= $lang === 'kz' ? 'kk' : $lang ?>">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title><?= e($name) ?> - купить в Астане | MSTOM</title>
<meta name="description" content="<?= e(mb_substr(($desc ?: $name) . '. ' . $priceTxt . '. Доставка по Казахстану.', 0, 160)) ?>">
<link rel="canonical" href="<?= e("$url/p/$id") ?>">
<meta property="og:type" content="product">
<meta property="og:title" content="<?= e($name) ?>">
<meta property="og:url" content="<?= e("$url/p/$id") ?>">
<?php if ($p['img']): ?><meta property="og:image" content="<?= e($url . $p['img']) ?>"><?php endif; ?>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<script>(function(){try{var t=JSON.parse(localStorage.getItem('ms_theme'));if(t)document.documentElement.dataset.mode=t}catch(e){}})();</script>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
<style>
.pp{max-width:1100px;margin:0 auto;padding:28px max(3vw,14px) 60px}
.pp .grid2{display:grid;grid-template-columns:minmax(0,1fr) minmax(0,1fr);gap:28px;align-items:start}
.pp .pic{aspect-ratio:1;border-radius:20px;background:var(--pri2);display:grid;place-items:center;overflow:hidden}
.pp .pic img{width:100%;height:100%;object-fit:contain}
.pth{display:flex;gap:8px;margin-top:10px;overflow-x:auto}
.pth button{flex:0 0 64px;height:64px;border-radius:10px;overflow:hidden;border:2px solid transparent;padding:0;cursor:pointer;background:#fff;opacity:.7}
.pth button.on{border-color:#1b2f6b;opacity:1}.pth img{width:100%;height:100%;object-fit:cover;display:block}
.pp .pic svg{width:40%;color:var(--pri)}
.pp h1{font-size:clamp(24px,3.4vw,36px);margin:6px 0 12px}
.pp .price{font-size:32px;font-weight:800;margin:6px 0}
.pp .desc{white-space:pre-line;color:var(--ink);line-height:1.6}
.pp .acts{display:grid;gap:10px;margin-top:18px;max-width:380px}
@media(max-width:760px){.pp .grid2{grid-template-columns:1fr}}
</style>
</head>
<body>
<header><div class="wrap"><div class="top" style="padding:12px 0">
<a class="logo" href="/"><span style="width:44px;height:44px;border-radius:50%;background:#fff;display:grid;place-items:center"><img src="/assets/logo-mark.svg" alt="" width="30" height="28"></span><span>MSTOM</span></a>
</div></div></header>
<main class="pp">
<p><a href="/?lang=<?= e($lang) ?>" class="note"><?= e($T['back']) ?></a></p>
<div class="grid2">
<div><div class="pic"><?php if ($gal): ?><img id="pmain" src="<?= e($gal[0]) ?>" alt="<?= e($name) ?>"><?php else: ?><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.4"><path d="M5 9c2-3 4-1 7-1s5-2 7 1-1 11-3 11-2-5-4-5-2 5-4 5S3 12 5 9z"/></svg><?php endif; ?></div><?php if (count($gal) > 1): ?><div class="pth"><?php foreach ($gal as $k => $g): ?><button type="button"<?= $k ? '' : ' class="on"' ?> onclick="document.getElementById('pmain').src=this.firstChild.src;document.querySelectorAll('.pth button').forEach(b=>b.classList.toggle('on',b===this))"><img src="<?= e($g) ?>" alt="" loading="lazy"></button><?php endforeach; ?></div><?php endif; ?></div>
<div>
<p class="note"><?= e($cat) ?></p>
<h1><?= e($name) ?></h1>
<div class="price"><?= e($priceTxt) ?> <?php if ($price !== null): ?><small class="note">/ <?= e($p['unit']) ?></small><?php endif; ?></div>
<div class="st<?= $inStock ? '' : ' no' ?>"><?= e($inStock ? $T['stock'] : $T['order']) ?></div>
<p class="desc"><?= e($desc ?: $T['nodesc']) ?></p>
<div class="acts">
<a class="big wa" href="<?= e($wa) ?>" target="_blank" rel="noopener"><?= e($T['wa']) ?></a>
<a class="big sec" href="/?lang=<?= e($lang) ?>#p-<?= $id ?>"><?= e($T['cart']) ?></a>
</div>
</div>
</div>
</main>
<footer><div class="wrap"><div><b><?= e($set['company']) ?></b>Астана · <?= e(explode(',', $set['phones'])[0]) ?> · @<?= e($set['ig']) ?></div></div></footer>
</body>
</html>
