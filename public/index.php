<?php
declare(strict_types=1);
require __DIR__ . '/inc/util.php';
if (!is_installed()) { header('Location: /install.php'); exit; }

$rows = db()->query('SELECT * FROM products WHERE active = 1 ORDER BY id')->fetchAll();
$cats = [];
foreach (cats() as $k => $v) $cats[] = [$k, $v[0], $v[1], $v[2]];
$boot = ['products' => array_map('product_public', $rows), 'settings' => public_settings(), 'cats' => $cats];
$set = settings();
$url = site_url();
$phones = array_values(array_filter(array_map('trim', explode(',', $set['phones']))));
$ld = [
    '@context' => 'https://schema.org',
    '@type' => 'Store',
    'name' => 'MSTOM - стоматологический магазин',
    'url' => $url . '/',
    'image' => $url . '/assets/logo-mark.svg',
    'telephone' => $phones[0] ?? '',
    'address' => ['@type' => 'PostalAddress', 'addressLocality' => 'Астана', 'addressCountry' => 'KZ'],
    'sameAs' => ['https://instagram.com/' . $set['ig']],
];
header('Content-Type: text/html; charset=utf-8');
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<title>MSTOM - стоматологические материалы и инструменты в Астане</title>
<meta name="description" content="Стоматологический магазин MSTOM в Астане: <?= count($rows) ?> позиций - материалы, инструменты, оборудование и расходники. Доставка по Казахстану, заказ в WhatsApp.">
<link rel="canonical" href="<?= e($url) ?>/">
<link rel="alternate" hreflang="ru" href="<?= e($url) ?>/?lang=ru">
<link rel="alternate" hreflang="kk" href="<?= e($url) ?>/?lang=kz">
<link rel="alternate" hreflang="en" href="<?= e($url) ?>/?lang=en">
<meta property="og:type" content="website">
<meta property="og:title" content="MSTOM - стоматологический магазин">
<meta property="og:description" content="Материалы, инструменты и оборудование для стоматологов. Доставка по Казахстану.">
<meta property="og:url" content="<?= e($url) ?>/">
<meta name="theme-color" content="#1b2f6b">
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="preload" href="/assets/fonts/montserrat.woff2" as="font" type="font/woff2" crossorigin>
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<script>(function(){try{var t=JSON.parse(localStorage.getItem('ms_theme'));if(t)document.documentElement.dataset.mode=t}catch(e){}})();</script>
<script type="application/ld+json"><?= json_encode($ld, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) ?></script>
</head>
<body>

<header><div class="wrap">
 <div class="top">
  <a class="logo" href="#"><span style="width:52px;height:52px;border-radius:50%;background:#fff;display:grid;place-items:center;flex:none"><svg viewBox="0 0 120 112" style="width:38px;height:36px"><defs><linearGradient id="lgm" x1="0" x2="1"><stop offset="0" stop-color="#1b2f6b"/><stop offset="1" stop-color="#1e56c8"/></linearGradient></defs><path d="M4 74L36 10Q40 3 45 9L60 32L75 9Q80 3 84 10L116 74L94 74L78 42L64 62Q60 67 56 62L42 42L26 74Z" fill="url(#lgm)"/><text x="22" y="104" font-family="Montserrat" font-weight="700" font-size="30" fill="#1b2f6b">st</text><path d="M52 88C52 82 57 80 60 81C61.5 81.5 62 82 63 82C64 82 64.5 81.5 66 81C69 80 74 82 74 88C74 92 72.5 94 72 96L71 104C70.8 106 68.5 106 68 104L66 99C65.5 98 60.5 98 60 99L58 104C57.5 106 55.2 106 55 104L54 96C53.5 94 52 92 52 88Z" fill="#1e56c8"/><text x="76" y="104" font-family="Montserrat" font-weight="700" font-size="30" fill="#1b2f6b">m</text></svg></span><span>MSTOM</span></a>
  <div class="search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="11" cy="11" r="7"/><path d="m20 20-4-4"/></svg><input id="q" type="search" placeholder="Поиск: бонд, файлы K-file, клампы, Артикаин…" autocomplete="off" role="combobox" aria-expanded="false" aria-controls="sug"><div class="sug" id="sug" role="listbox" hidden></div></div>
  <div class="tg" id="langs" role="group" aria-label="Язык"><button data-lang="kz">ҚАЗ</button><button data-lang="ru">РУС</button><button data-lang="en">ENG</button></div><button class="thm" id="thm" aria-label="Дневной / ночной режим"></button>
  <button class="hbtn" id="openCart"><svg width="22" height="22" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M3 4h2l2.4 11h11L21 7H6"/><circle cx="9" cy="20" r="1.5"/><circle cx="18" cy="20" r="1.5"/></svg><span class="t">Корзина</span> <b id="cc">0</b></button>
 </div>
 <div class="sub"><span><i class="dot" id="sdot"></i><span id="stxt"></span></span><span>Бесплатная доставка от 20 000 ₸ по Астане</span><span id="hphones"></span></div>
</div></header>

<main id="shop">
<section class="hero"><div class="wrap">
 <div>
  <h1>Стоматологические материалы и инструменты в Астане</h1>
  <p class="lead">Более 750 позиций: терапия, эндодонтия, хирургия, ортопедия, расходники. Доставка по всему Казахстану. Соберите корзину - заказ уйдет менеджеру в WhatsApp одним сообщением.</p>
  <div class="perks"><span class="perk">Доставка по городу за день</span><span class="perk">Бесплатно от 20 000 ₸</span><span class="perk">Протоколы лечения</span><span class="perk">Подбор по VITA</span><span class="perk" id="pnew"></span></div>
 </div>
 <div class="scene">
 <div class="render">
 <svg class="tray s0" id="tooth" viewBox="20 0 480 400" role="img" aria-label="Анимация: этапы лечения зуба">
  <defs>
   <path id="tp" d="M170 120C170 70 200 55 230 62C245 66 252 72 260 72C268 72 275 66 290 62C320 55 350 70 350 120C350 150 340 170 335 180L330 290C328 312 300 312 296 290L280 200C275 190 245 190 240 200L224 290C220 312 192 312 190 290L185 180C180 170 170 150 170 120Z"/>
   <clipPath id="tclip"><use href="#tp"/></clipPath>
   <clipPath id="cv"><ellipse cx="305" cy="80" rx="21" ry="15"/></clipPath>
   <linearGradient id="gEn" x1="0" y1="0" x2="1" y2="1"><stop offset="0" stop-color="#ffffff"/><stop offset=".55" stop-color="#e9eff6"/><stop offset="1" stop-color="#b9c8da"/></linearGradient>
   <radialGradient id="gDen" cx=".45" cy=".3" r=".8"><stop offset="0" stop-color="#f8ecd2"/><stop offset="1" stop-color="#dcbd8c"/></radialGradient>
   <linearGradient id="gPulp" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#ff8f98"/><stop offset="1" stop-color="#b3283f"/></linearGradient>
   <linearGradient id="gGum" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#f7aab2"/><stop offset="1" stop-color="#c95468"/></linearGradient>
   <linearGradient id="gBone" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#efe2cc"/><stop offset="1" stop-color="#bfa47c"/></linearGradient>
   <pattern id="trab" width="16" height="14" patternUnits="userSpaceOnUse"><circle cx="4" cy="4" r="2.2" fill="none" stroke="#a88d66" stroke-width="1" opacity=".45"/><circle cx="12" cy="10" r="1.4" fill="#a88d66" opacity=".35"/></pattern>
   <linearGradient id="gMet" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#7d8d9e"/><stop offset=".45" stop-color="#f4f7fa"/><stop offset=".7" stop-color="#c3ced9"/><stop offset="1" stop-color="#5e6e80"/></linearGradient>
   <linearGradient id="gGold" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#a7791d"/><stop offset=".5" stop-color="#ffe08a"/><stop offset="1" stop-color="#b8861f"/></linearGradient>
   <linearGradient id="gCav" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#b98d58"/><stop offset="1" stop-color="#e5c99b"/></linearGradient>
   <radialGradient id="gCar" cx=".5" cy=".5" r=".6"><stop offset="0" stop-color="#2e1a0c"/><stop offset="1" stop-color="#7a5130"/></radialGradient>
   <linearGradient id="gBeam" x1="0" y1="0" x2="0" y2="1"><stop offset="0" stop-color="#8fdcff" stop-opacity=".95"/><stop offset="1" stop-color="#3f7cf0" stop-opacity="0"/></linearGradient>
   <linearGradient id="gSweep" x1="0" y1="0" x2="1" y2="0"><stop offset="0" stop-color="#fff" stop-opacity="0"/><stop offset=".5" stop-color="#fff" stop-opacity=".85"/><stop offset="1" stop-color="#fff" stop-opacity="0"/></linearGradient>
   <filter id="fSh" x="-30%" y="-30%" width="160%" height="160%"><feDropShadow dx="0" dy="10" stdDeviation="10" flood-color="#000" flood-opacity=".35"/></filter>
   <filter id="fGlow" x="-50%" y="-50%" width="200%" height="200%"><feGaussianBlur stdDeviation="6" result="b"/><feMerge><feMergeNode in="b"/><feMergeNode in="SourceGraphic"/></feMerge></filter>
   <filter id="fBlur"><feGaussianBlur stdDeviation="3"/></filter>
  </defs>
  <g class="amb" fill="#8fb6ff"><circle cx="60" cy="60" r="2"/><circle cx="460" cy="90" r="1.5"/><circle cx="110" cy="170" r="1.2"/><circle cx="430" cy="210" r="2"/><circle cx="80" cy="300" r="1.5"/></g>
  <g transform="translate(0 28)">
   <path d="M100 226Q180 210 222 216Q260 222 298 216Q340 210 420 226L420 344Q420 372 392 372L128 372Q100 372 100 344Z" fill="url(#gBone)"/>
   <path d="M100 226Q180 210 222 216Q260 222 298 216Q340 210 420 226L420 344Q420 372 392 372L128 372Q100 372 100 344Z" fill="url(#trab)"/>
   <g filter="url(#fSh)">
    <use href="#tp" fill="url(#gEn)" stroke="#9fb3c9" stroke-width="1.5"/>
   </g>
   <use href="#tp" fill="url(#gDen)" transform="translate(260 160) scale(.84) translate(-260 -160)"/>
   <path class="pulp" d="M236 112C236 96 284 96 284 112L284 166L274 272L268 272L262 186L258 186L252 272L246 272L236 166Z" fill="url(#gPulp)"/>
   <g class="nerve" fill="none" stroke="#ffd1d6" stroke-width="1.2" stroke-linecap="round"><path d="M250 120C246 170 252 220 249 268"/><path d="M270 120C274 170 268 220 271 268"/><path d="M260 110L260 180"/></g>
   <g clip-path="url(#tclip)"><ellipse cx="215" cy="100" rx="22" ry="44" fill="#fff" opacity=".55" filter="url(#fBlur)" transform="rotate(-20 215 100)"/><rect class="sweep" x="120" y="40" width="70" height="160" fill="url(#gSweep)" transform="skewX(-20)"/></g>
   <path d="M92 212Q170 176 216 186Q260 198 304 186Q350 176 428 212Q434 236 428 258Q260 246 92 258Q86 236 92 212Z" fill="url(#gGum)" opacity=".93"/>
   <path d="M92 212Q170 176 216 186Q260 198 304 186Q350 176 428 212" fill="none" stroke="#ffc9cf" stroke-width="2.5"/>
   <g class="cav"><ellipse cx="305" cy="80" rx="21" ry="15" fill="url(#gCav)"/><ellipse cx="305" cy="75" rx="15" ry="7" fill="#9c7444" opacity=".7"/></g>
   <ellipse class="gloss" cx="300" cy="76" rx="13" ry="5" fill="#dfefff"/>
   <path class="caries" d="M286 74c4-11 24-13 34-5 7 6 3 17-6 19-6 2-10-2-17 0-8 2-15-6-11-14z" fill="url(#gCar)"/>
   <g clip-path="url(#cv)"><ellipse class="fill" cx="305" cy="82" rx="23" ry="17" fill="#f6f1e6"/></g>
   <ellipse class="halo" cx="305" cy="80" rx="30" ry="20" fill="#7fd1ff" opacity="0" filter="url(#fGlow)"/>
   <g class="spark" fill="#fff"><path d="M332 44l3 9 9 3-9 3-3 9-3-9-9-3 9-3z"/><path d="M214 58l2 6 6 2-6 2-2 6-2-6-6-2 6-2z"/><path d="M358 98l2 5 5 2-5 2-2 5-2-5-5-2 5-2z"/></g>
   <g class="hud" fill-rule="nonzero" font-family="Montserrat,sans-serif" font-size="11" font-weight="600" fill="#cfe0ff">
    <g><circle cx="345" cy="130" r="3" fill="#8fb6ff"/><path d="M345 130H420" fill="none" stroke="#8fb6ff" stroke-width="1" opacity=".7"/><text x="424" y="134">Эмаль</text></g>
    <g><circle cx="318" cy="168" r="3" fill="#8fb6ff"/><path d="M318 168H420" fill="none" stroke="#8fb6ff" stroke-width="1" opacity=".7"/><text x="424" y="172">Дентин</text></g>
    <g><circle cx="262" cy="140" r="3" fill="#8fb6ff"/><path d="M262 140L200 120H100" fill="none" stroke="#8fb6ff" stroke-width="1" opacity=".7"/><text x="40" y="124">Пульпа</text></g>
    <g><circle cx="140" cy="300" r="3" fill="#8fb6ff"/><path d="M140 300H90" fill="none" stroke="#8fb6ff" stroke-width="1" opacity=".7"/><text x="40" y="304">Кость</text></g>
    <g><circle cx="414" cy="222" r="3" fill="#8fb6ff"/><path d="M414 222L432 208H499" fill="none" stroke="#8fb6ff" stroke-width="1" opacity=".7"/><text x="499" y="202" text-anchor="end">Десна</text></g>
   </g>
   <g class="tl t0"><g class="ripple" fill="none" stroke="#8fdcff" stroke-width="2"><circle cx="212" cy="214" r="10"/><circle cx="212" cy="214" r="10" style="animation-delay:.6s"/></g>
    <g transform="translate(212 214) rotate(-58)" filter="url(#fSh)"><rect x="-1.2" y="-48" width="2.4" height="48" fill="url(#gMet)"/><rect x="-12" y="-128" width="24" height="80" rx="5" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.5"/><rect x="-7" y="-118" width="14" height="60" rx="3" fill="#dff3ff" opacity=".9"/><rect class="liq" x="-6" y="-112" width="12" height="52" rx="2" fill="#5fb3ff"/><rect x="-16" y="-140" width="32" height="12" rx="4" fill="#2a3a52"/><circle cx="0" cy="-152" r="10" fill="none" stroke="url(#gMet)" stroke-width="5"/></g></g>
   <g class="tl t1"><g transform="translate(305 70) rotate(32)" filter="url(#fSh)"><rect x="-2.2" y="-24" width="4.4" height="24" fill="url(#gGold)"/><g class="bur"><rect x="-3.5" y="-9" width="7" height="9" rx="2" fill="url(#gGold)"/><path d="M-3 -7L3 -5M-3 -4L3 -2" stroke="#7a5512" stroke-width="1"/></g><rect x="-14" y="-46" width="28" height="22" rx="8" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.5"/><path d="M-9 -46L-11 -80L11 -80L9 -46Z" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.2"/><rect x="-12" y="-210" width="24" height="132" rx="11" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.5"/><rect x="-12" y="-150" width="24" height="6" fill="#1e56c8"/><rect x="-12" y="-138" width="24" height="2" fill="#1e56c8"/></g>
    <g class="spray" fill="#bfe6ff"><circle cx="300" cy="66" r="2"/><circle cx="312" cy="62" r="1.6"/><circle cx="292" cy="72" r="1.4"/><circle cx="318" cy="70" r="1.8"/><circle cx="296" cy="60" r="1.2"/><circle cx="324" cy="64" r="1.3"/></g>
    <g class="chips" fill="#e6d3b3"><circle cx="290" cy="64" r="2.4"/><circle cx="322" cy="60" r="2"/><circle cx="284" cy="74" r="1.6"/></g></g>
   <g class="tl t2"><g transform="translate(305 76) rotate(-28)" filter="url(#fSh)"><path d="M-1.5 -10C-3 -40 2 -60 0 -125" stroke="#1e56c8" stroke-width="5" fill="none" stroke-linecap="round"/><circle cx="0" cy="-6" r="7" fill="#f2f7ff"/><circle cx="-2" cy="-8" r="2" fill="#bcd6ff"/><circle cx="3" cy="-4" r="1.6" fill="#bcd6ff"/></g></g>
   <g class="tl t3"><g transform="translate(306 72) rotate(24)" filter="url(#fSh)"><path d="M-3 0L3 0L6 -28L-6 -28Z" fill="#f4f1e8" stroke="#bdb6a6"/><rect x="-14" y="-60" width="28" height="32" rx="6" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.5"/><rect x="-6" y="-170" width="12" height="112" rx="5" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.2"/><path d="M6 -110L40 -130L44 -122L10 -100Z" fill="url(#gMet)" stroke="#4f5f72"/><rect x="-10" y="-176" width="20" height="10" rx="3" fill="#1e56c8"/></g></g>
   <g class="tl t4"><path class="beam" d="M286 18L324 18L350 92L260 92Z" fill="url(#gBeam)" filter="url(#fGlow)"/><g transform="translate(305 16) rotate(-70)" filter="url(#fSh)"><rect x="-10" y="-11" width="190" height="24" rx="12" fill="#eef2f7" stroke="#7d8d9e" stroke-width="1.5"/><rect x="60" y="-11" width="26" height="24" fill="#1b2f6b"/><circle cx="0" cy="1" r="15" fill="#5fc7ff" stroke="#1b2f6b" stroke-width="3" filter="url(#fGlow)"/></g></g>
   <g class="tl t5"><g transform="translate(305 64)"><g class="disc"><circle r="18" fill="#cfe0ff"/><circle r="18" fill="none" stroke="#1e56c8" stroke-width="2" stroke-dasharray="5 5"/><circle r="6" fill="#1e56c8"/></g></g><g transform="translate(305 64) rotate(40)" filter="url(#fSh)"><rect x="-8" y="-180" width="16" height="164" rx="8" fill="url(#gMet)" stroke="#4f5f72" stroke-width="1.5"/><rect x="-8" y="-120" width="16" height="5" fill="#1e56c8"/></g></g>
  </g>
 </svg>
 <span class="rlab" id="rlab"></span>
 </div>
 <div class="stg" id="stg"></div>
 <div class="stcap"><span id="stx"></span><button id="stgo">Товары для этого шага →</button></div>
 </div>
</div></section>

<section class="tools"><div class="wrap">
 <h2>Инструменты для врача и клиники</h2>
 <p class="note" style="margin:0">Собирайте заказ так, как вы работаете: по протоколу, оттенку, размеру файла или по загрузке кабинета.</p>
 <div class="ttabs" id="ttabs">
  <button class="tt on" data-tool="proto"><b>Протоколы лечения</b><span>Все для процедуры одной кнопкой</span></button>
  <button class="tt" data-tool="vita"><b>Подбор по шкале VITA</b><span>Композиты нужного оттенка</span></button>
  <button class="tt" data-tool="iso"><b>Эндо-файлы по ISO</b><span>Цветовая кодировка размеров</span></button>
  <button class="tt" data-tool="calc"><b>Расходники на месяц</b><span>Расчет по креслам и приемам</span></button>
 </div>
 <div class="tpanel" id="tpanel"></div>
</div></section>

<div class="wrap">
 <nav class="cats" id="cats" aria-label="Категории"></nav>
 <div class="bar">
  <label><input type="checkbox" id="fin"> Только в наличии</label>
  <label><input type="checkbox" id="fnew"> Новинки</label>
  <select id="sort" aria-label="Сортировка"><option value="pop">По популярности</option><option value="asc">Сначала дешевле</option><option value="desc">Сначала дороже</option><option value="az">По названию</option></select>
  <span class="cnt" id="cnt"></span>
 </div>
 <p class="snote" id="snote" hidden></p>
 <div class="grid" id="grid"></div>
 <button class="more" id="more">Показать еще</button>
</div>
</main>


<footer><div class="wrap">
 <div><b>ТОО «M Stom trade company»</b>Стоматологические материалы, инструменты и оборудование. Астана.</div>
 <div><b>Контакты</b><span id="fph"></span><br>Instagram: <a id="figl" href="#">@mstom.astana</a></div>
 <div><b>Доставка и оплата</b>Бесплатная доставка от 20 000 ₸ по городу. Оплата Kaspi, переводом или по счету для клиник.</div>
 <div><b>Для сотрудников</b><a href="/admin/" rel="nofollow">Войти в админку</a></div>
</div></footer>

<div class="drawer" id="cart"><div class="shade" data-close></div><div class="panel">
 <div class="ph2"><h2>Корзина</h2><button class="x" data-close aria-label="Закрыть">✕</button></div>
 <div class="body"><div id="prog"></div><div id="lines"></div>
  <div class="f" id="cform"><label for="cn">Имя или название клиники</label><input id="cn" placeholder="Стоматология «Улыбка»"><label for="cp">Телефон</label><input id="cp" inputmode="tel" placeholder="+7 7__ ___ __ __"><label for="ca">Адрес доставки</label><input id="ca" placeholder="ул. Кенесары, 40"><label for="cm">Комментарий</label><textarea id="cm" rows="2"></textarea><label class="sub2"><input type="checkbox" id="csub" style="width:20px;min-height:20px;accent-color:var(--acc)"> Привозить этот заказ каждый месяц</label></div><div id="last"></div>
 </div>
 <div class="foot"><div class="tot"><span>Итого</span><span id="tot">0 ₸</span></div>
  <a class="big wa" id="sendWa" target="_blank" rel="noopener">Отправить заказ в WhatsApp</a>
  <button class="big sec" id="copyOrder">Скопировать заказ</button>
  <span class="note" id="waNote"></span></div>
</div></div>

<div class="modal" id="pm"><div class="shade" data-close></div><div class="mbox" id="pmb"></div></div>

<div class="fab">
 <div class="chat" id="chat"><div class="hd"><b>Менеджер M Stom</b><small id="chs"></small></div><div class="msg" id="chm"></div>
  <div class="acts"><a class="wa big" id="chWa" target="_blank" rel="noopener">Написать в WhatsApp</a><a class="ig" id="chIg" target="_blank" rel="noopener">Instagram Direct</a><a class="tel" id="chTel"></a></div></div>
 <button class="main" id="fabBtn" aria-label="Связаться с менеджером"><svg viewBox="0 0 32 32"><path fill="#fff" d="M16 3a13 13 0 0 0-11.2 19.6L3 29l6.6-1.7A13 13 0 1 0 16 3zm0 23.6c-2 0-4-.6-5.7-1.6l-.4-.2-3.9 1 1-3.8-.3-.4A10.6 10.6 0 1 1 16 26.6zm5.8-7.9c-.3-.2-1.9-.9-2.2-1s-.5-.2-.7.2-.8 1-1 1.2-.4.2-.7 0a8.7 8.7 0 0 1-4.3-3.8c-.3-.6.3-.5 1-1.7.1-.2 0-.4 0-.5l-1-2.4c-.3-.6-.5-.5-.7-.5h-.6c-.2 0-.6.1-.9.4s-1.2 1.1-1.2 2.7 1.2 3.2 1.4 3.4 2.4 3.6 5.7 5c2.1.9 2.9 1 4 .8.6-.1 1.9-.8 2.2-1.5s.3-1.3.2-1.5-.3-.2-.6-.4z"/></svg></button>
</div>
<div class="toast" id="toast"></div>

<noscript><div class="wrap"><h2>Каталог</h2><ul><?php foreach ($rows as $p): ?><li><a href="/p/<?= (int)$p['id'] ?>"><?= e($p['name_ru']) ?></a></li><?php endforeach; ?></ul></div></noscript>
<script>window.BOOT=<?= json_encode($boot, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG | JSON_HEX_AMP | JSON_HEX_APOS | JSON_HEX_QUOT) ?>;</script>
<script src="<?= e(asset('assets/i18n.js')) ?>"></script>
<script src="<?= e(asset('assets/search.js')) ?>"></script>
<script src="<?= e(asset('assets/app.js')) ?>"></script>
</body>
</html>
