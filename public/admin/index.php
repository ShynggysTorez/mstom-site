<?php
declare(strict_types=1);
require __DIR__ . '/../inc/util.php';
if (!is_installed()) { header('Location: /install.php'); exit; }
start_session();
$logged = is_admin();
header('Content-Type: text/html; charset=utf-8');
header('X-Frame-Options: DENY');
header('Cache-Control: no-store');
?><!doctype html>
<html lang="ru">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1">
<meta name="robots" content="noindex,nofollow">
<title>Админка MSTOM</title>
<link rel="icon" href="/assets/favicon.svg" type="image/svg+xml">
<link rel="stylesheet" href="<?= e(asset('assets/app.css')) ?>">
<link rel="stylesheet" href="<?= e(asset('admin/admin.css')) ?>">
</head>
<body class="adm">
<header><div class="wrap"><div class="top">
  <a class="logo" href="/admin/"><span class="lg"><img src="/assets/logo-mark.svg" alt="" width="30" height="28"></span><span>MSTOM · админка</span></a>
  <?php if ($logged): ?>
  <nav class="atabs" id="tabs">
    <button class="on" data-t="prod">Товары</button>
    <button data-t="imp">Загрузить прайс 1С</button>
    <button data-t="ord">Заказы</button>
    <button data-t="set">Настройки</button>
    <button data-t="pwd">Пароль</button>
  </nav>
  <a class="hbtn" href="/" target="_blank">Открыть сайт</a>
  <button class="hbtn" id="logout">Выйти</button>
  <?php endif; ?>
</div></div></header>

<main class="wrap amain">
<?php if (!$logged): ?>
  <form class="box login" id="loginForm">
    <h1>Вход</h1>
    <label for="lg">Логин</label><input id="lg" autocomplete="username" required>
    <label for="pw">Пароль</label><input id="pw" type="password" autocomplete="current-password" required>
    <p class="err" id="lerr" hidden></p>
    <button class="big wa" type="submit">Войти</button>
  </form>
<?php else: ?>
  <section id="t-prod">
    <div class="tool">
      <input id="aq" type="search" placeholder="Найти товар по названию или номеру (№125)…" aria-label="Поиск товара">
      <select id="acat" aria-label="Раздел"></select>
      <select id="aflt" aria-label="Фильтр">
        <option value="">Все товары</option>
        <option value="nophoto">Без фото</option>
        <option value="nodesc">Без описания</option>
        <option value="notr">Без перевода (ҚАЗ/ENG)</option>
        <option value="out">Нет в наличии</option>
        <option value="new">Новинки</option>
        <option value="hidden">Скрытые с сайта</option>
      </select>
      <button class="add" id="addNew">+ Новый товар</button>
    </div>
    <p class="note" id="acnt"></p>
    <div class="scroll"><table class="atbl"><thead><tr><th>№</th><th>Фото</th><th>Название</th><th>Раздел</th><th class="r">Цена, ₸</th><th class="r">Остаток</th><th>Метки</th></tr></thead><tbody id="atb"></tbody></table></div>
    <div class="pager" id="pager"></div>
  </section>

  <section id="t-imp" hidden>
    <div class="box">
      <h2>Обновить цены и остатки из 1С</h2>
      <p>Выгрузите из 1С прайс в Excel (как «Прайс на 06.11.2026») и выберите файл. Сайт найдет товары по названию, обновит цены и остатки, а новые позиции добавит с меткой «Новинка» в раздел «Инструменты» - их раздел потом можно поправить.</p>
      <input type="file" id="xfile" accept=".xlsx,.xls" class="drop">
      <p id="imppre" class="note"></p>
      <button class="big wa" id="impGo" hidden>Обновить каталог</button>
      <p id="impres"></p>
    </div>
  </section>

  <section id="t-ord" hidden>
    <div class="box"><h2>Заказы с сайта</h2><p class="note">Каждый заказ также уходит менеджеру в WhatsApp. Здесь хранится история.</p><div id="olist"></div></div>
  </section>

  <section id="t-set" hidden>
    <form class="box f" id="setForm">
      <h2>Настройки</h2>
      <label for="s_wa">WhatsApp менеджера (номер, куда приходят заказы)</label><input id="s_wa" name="wa" inputmode="tel">
      <label for="s_ig">Instagram (без @)</label><input id="s_ig" name="ig">
      <label for="s_phones">Телефоны через запятую</label><input id="s_phones" name="phones">
      <label for="s_company">Название компании</label><input id="s_company" name="company">
      <div class="row3">
        <div><label for="s_days">Рабочие дни</label><select id="s_days" name="days"><option value="5">Пн–Пт</option><option value="6">Пн–Сб</option><option value="7">Без выходных</option></select></div>
        <div><label for="s_from">С</label><input id="s_from" name="from" type="time"></div>
        <div><label for="s_to">До</label><input id="s_to" name="to" type="time"></div>
      </div>
      <label for="s_free">Бесплатная доставка от, ₸</label><input id="s_free" name="free_from" inputmode="numeric">
      <label for="s_away_ru">Автоответ вне рабочего времени - русский</label><textarea id="s_away_ru" name="away_ru" rows="2"></textarea>
      <label for="s_away_kz">Автоответ - қазақша</label><textarea id="s_away_kz" name="away_kz" rows="2"></textarea>
      <label for="s_away_en">Автоответ - English</label><textarea id="s_away_en" name="away_en" rows="2"></textarea>
      <button class="big wa" type="submit">Сохранить</button>
    </form>
  </section>

  <section id="t-pwd" hidden>
    <form class="box f" id="pwdForm">
      <h2>Смена пароля</h2>
      <label for="p_old">Текущий пароль</label><input id="p_old" type="password" autocomplete="current-password" required>
      <label for="p_new">Новый пароль (не короче 10 символов)</label><input id="p_new" type="password" autocomplete="new-password" minlength="10" required>
      <button class="big wa" type="submit">Сменить пароль</button>
    </form>
  </section>

  <div class="drawer" id="ed"><div class="shade" data-close></div><div class="panel wide">
    <div class="ph2"><h2 id="edTitle">Товар</h2><button class="x" data-close aria-label="Закрыть">✕</button></div>
    <form class="body f" id="edForm"></form>
    <div class="foot"><button class="big wa" id="edSave">Сохранить</button><button class="big sec" id="edDel">Удалить товар</button></div>
  </div></div>
<?php endif; ?>
</main>
<div class="toast" id="toast"></div>
<script>window.ADM=<?= json_encode(['csrf' => $logged ? csrf_token() : null], JSON_HEX_TAG) ?>;</script>
<script src="<?= e(asset('assets/search.js')) ?>"></script>
<script src="<?= e(asset('admin/admin.js')) ?>"></script>
</body>
</html>
