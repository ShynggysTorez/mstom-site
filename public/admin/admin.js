'use strict';
{
const $ = s => document.querySelector(s), $$ = s => [...document.querySelectorAll(s)];
const esc = s => String(s ?? '').replace(/[&<>"']/g, c => ({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]));
const toast = t => { const e = $('#toast'); e.textContent = t; e.classList.add('on'); clearTimeout(e._t); e._t = setTimeout(() => e.classList.remove('on'), 2200); };
const fmt = n => n == null ? '-' : Number(n).toLocaleString('ru-RU');
let CSRF = (window.ADM || {}).csrf;

async function api(a, data, isForm) {
  const opt = { method: data ? 'POST' : 'GET', headers: {}, credentials: 'same-origin' };
  if (CSRF) opt.headers['X-CSRF'] = CSRF;
  if (data) {
    if (isForm) opt.body = data;
    else { opt.headers['Content-Type'] = 'application/json'; opt.body = JSON.stringify(data); }
  }
  const r = await fetch('/api/?a=' + a, opt);
  let j = {};
  try { j = await r.json(); } catch (e) {}
  if (r.status === 401 && a !== 'login') { location.reload(); throw new Error('auth'); }
  if (!r.ok) throw new Error(j.error === 'too_many' ? 'Слишком много попыток, подождите 15 минут' : j.error === 'bad_login' ? 'Неверный логин или пароль' : (j.error || 'Ошибка ' + r.status));
  return j;
}

/* ---------- Вход ---------- */
if ($('#loginForm')) {
  $('#loginForm').addEventListener('submit', async e => {
    e.preventDefault();
    $('#lerr').hidden = true;
    try { await api('login', { login: $('#lg').value.trim(), pass: $('#pw').value }); location.reload(); }
    catch (err) { $('#lerr').textContent = err.message; $('#lerr').hidden = false; }
  });
}

if (CSRF) {
  /* ---------- Вкладки ---------- */
  $('#tabs').addEventListener('click', e => {
    const b = e.target.closest('[data-t]'); if (!b) return;
    $$('#tabs [data-t]').forEach(x => x.classList.toggle('on', x === b));
    ['prod', 'imp', 'ord', 'set', 'pwd'].forEach(t => $('#t-' + t).hidden = t !== b.dataset.t);
    if (b.dataset.t === 'ord') loadOrders();
    if (b.dataset.t === 'set') loadSettings();
  });
  $('#logout').onclick = async () => { await api('logout', {}); location.href = '/admin/'; };

  /* ---------- Товары ---------- */
  let P = [], CATS = {}, page = 0;
  const PER = 50;
  const ICO = '<svg viewBox="0 0 24 24" width="22" height="22" fill="none" stroke="currentColor" stroke-width="1.6"><path d="M5 9c2-3 4-1 7-1s5-2 7 1-1 11-3 11-2-5-4-5-2 5-4 5S3 12 5 9z"/></svg>';

  async function loadProducts() {
    const j = await api('admin_products');
    P = j.products; CATS = j.cats;
    $('#acat').innerHTML = '<option value="">Все разделы</option>' + Object.entries(CATS).map(([k, v]) => `<option value="${k}">${esc(v[0])}</option>`).join('');
    renderList();
  }
  function filtered() {
    const q = $('#aq').value.trim().toLowerCase(), c = $('#acat').value, f = $('#aflt').value;
    return P.filter(p => (!c || p.cat === c)
      && (!q || [p.name_ru, p.name_kz, p.name_en].join(' ').toLowerCase().includes(q))
      && (!f || (f === 'nophoto' && !p.img) || (f === 'nodesc' && !p.desc_ru) || (f === 'notr' && (!p.name_kz || !p.name_en))
          || (f === 'out' && p.stock <= 0) || (f === 'new' && p.is_new) || (f === 'hidden' && !p.active)));
  }
  function renderList() {
    const r = filtered();
    const pages = Math.max(1, Math.ceil(r.length / PER));
    if (page >= pages) page = pages - 1;
    $('#acnt').textContent = `Найдено: ${r.length} из ${P.length}`;
    $('#atb').innerHTML = r.slice(page * PER, page * PER + PER).map(p => `<tr class="row${p.active ? '' : ' muted'}" data-id="${p.id}">
      <td><span class="thumb">${p.img ? `<img src="${esc(p.img)}" alt="" loading="lazy">` : ICO}</span></td>
      <td>${esc(p.name_ru)}</td>
      <td>${esc((CATS[p.cat] || [p.cat])[0])}</td>
      <td class="r"><input class="q" data-q="price" inputmode="numeric" value="${p.price ?? ''}" aria-label="Цена"></td>
      <td class="r"><input class="q" data-q="stock" inputmode="numeric" value="${p.stock}" style="width:70px" aria-label="Остаток"></td>
      <td>${p.is_new ? '<span class="tag">Новинка</span>' : ''}${p.is_hit ? '<span class="tag">Хит</span>' : ''}${p.active ? '' : '<span class="tag">Скрыт</span>'}</td></tr>`).join('')
      || '<tr><td colspan="6" class="note">Ничего не найдено</td></tr>';
    $('#pager').innerHTML = pages > 1 ? Array.from({ length: pages }, (_, i) => `<button class="${i === page ? 'on' : ''}" data-pg="${i}">${i + 1}</button>`).join('') : '';
  }
  ['#aq', '#acat', '#aflt'].forEach(s => $(s).addEventListener('input', () => { page = 0; renderList(); }));
  $('#pager').addEventListener('click', e => { const b = e.target.closest('[data-pg]'); if (b) { page = +b.dataset.pg; renderList(); scrollTo(0, 0); } });

  // Быстрая правка цены и остатка прямо в таблице
  $('#atb').addEventListener('click', e => { if (e.target.closest('input')) return; const tr = e.target.closest('tr[data-id]'); if (tr) openEd(+tr.dataset.id); });
  $('#atb').addEventListener('change', async e => {
    const inp = e.target.closest('input[data-q]'); if (!inp) return;
    const p = P.find(x => x.id === +inp.closest('tr').dataset.id);
    const v = inp.value.trim();
    p[inp.dataset.q] = inp.dataset.q === 'price' ? (v === '' ? null : Math.max(0, parseInt(v, 10) || 0)) : Math.max(0, parseInt(v, 10) || 0);
    try { await api('product_save', p); toast('Сохранено'); } catch (err) { toast(err.message); }
  });

  /* ---------- Карточка товара ---------- */
  let cur = null;
  function openEd(id) {
    cur = id ? { ...P.find(p => p.id === id) } : { id: 0, name_ru: '', cat: $('#acat').value || 'instr', unit: 'шт', price: null, stock: 0, is_new: 1, is_hit: 0, active: 1 };
    $('#edTitle').textContent = id ? 'Товар №' + id : 'Новый товар';
    $('#edDel').hidden = !id;
    const opt = Object.entries(CATS).map(([k, v]) => `<option value="${k}"${k === cur.cat ? ' selected' : ''}>${esc(v[0])}</option>`).join('');
    $('#edForm').innerHTML = `
      <div class="edpic"><span class="thumb" id="edImg">${cur.img ? `<img src="${esc(cur.img)}" alt="">` : ICO}</span>
        <div><label class="add" style="display:inline-grid;place-items:center;padding:0 16px;height:44px;cursor:pointer;color:#fff">${cur.img ? 'Заменить фото' : 'Добавить фото'}<input type="file" accept="image/*" id="edFile" hidden></label>
        ${cur.img ? '<button type="button" class="big sec" id="edPhotoDel" style="height:40px;margin-top:8px;padding:0 14px;font-size:14px">Удалить фото</button>' : ''}<p class="note">${id ? 'Фото сжимается автоматически.' : 'Фото можно добавить после первого сохранения.'}</p></div></div>
      <label for="e_ru">Название - русский *</label><input id="e_ru" name="name_ru" value="${esc(cur.name_ru)}" required>
      <div class="row2"><div><label for="e_kz">Атауы - қазақша</label><input id="e_kz" name="name_kz" value="${esc(cur.name_kz)}"></div>
      <div><label for="e_en">Name - English</label><input id="e_en" name="name_en" value="${esc(cur.name_en)}"></div></div>
      <div class="row3"><div><label for="e_cat">Раздел</label><select id="e_cat" name="cat">${opt}</select></div>
      <div><label for="e_price">Цена, ₸</label><input id="e_price" name="price" inputmode="numeric" value="${cur.price ?? ''}" placeholder="по запросу"></div>
      <div><label for="e_stock">Остаток</label><input id="e_stock" name="stock" inputmode="numeric" value="${cur.stock ?? 0}"></div></div>
      <label for="e_unit">Единица (шт, упак, флак…)</label><input id="e_unit" name="unit" value="${esc(cur.unit)}">
      <div class="chk"><label><input type="checkbox" name="is_new"${cur.is_new ? ' checked' : ''}> Новинка</label>
      <label><input type="checkbox" name="is_hit"${cur.is_hit ? ' checked' : ''}> Хит</label>
      <label><input type="checkbox" name="active"${cur.active ? ' checked' : ''}> Показывать на сайте</label></div>
      <label for="d_ru">Описание - русский</label><textarea id="d_ru" name="desc_ru">${esc(cur.desc_ru)}</textarea>
      <label for="d_kz">Сипаттама - қазақша</label><textarea id="d_kz" name="desc_kz">${esc(cur.desc_kz)}</textarea>
      <label for="d_en">Description - English</label><textarea id="d_en" name="desc_en">${esc(cur.desc_en)}</textarea>`;
    $('#ed').classList.add('open');
  }
  $('#addNew').onclick = () => openEd(0);
  $('#ed').addEventListener('click', e => { if (e.target.closest('[data-close]')) $('#ed').classList.remove('open'); });
  document.addEventListener('keydown', e => { if (e.key === 'Escape') $('#ed').classList.remove('open'); });

  $('#edSave').onclick = async () => {
    const f = $('#edForm');
    const d = { id: cur.id };
    f.querySelectorAll('[name]').forEach(i => { d[i.name] = i.type === 'checkbox' ? (i.checked ? 1 : 0) : i.value; });
    if (!d.name_ru.trim()) { toast('Укажите название на русском'); return; }
    try {
      const j = await api('product_save', d);
      toast('Товар сохранен');
      const isNew = !cur.id;
      await loadProducts();
      if (isNew) openEd(j.id); else $('#ed').classList.remove('open');
    } catch (err) { toast(err.message); }
  };
  $('#edDel').onclick = async () => {
    if (!cur.id || !confirm('Удалить товар «' + cur.name_ru + '» навсегда? Это нельзя отменить. Если нужно просто убрать с сайта - снимите галочку «Показывать на сайте».')) return;
    try { await api('product_delete', { id: cur.id }); toast('Товар удален'); $('#ed').classList.remove('open'); loadProducts(); } catch (err) { toast(err.message); }
  };

  // Удаление фото
  $('#edForm').addEventListener('click', async e => {
    if (e.target.id !== 'edPhotoDel' || !cur.id) return;
    if (!confirm('Удалить фото у товара «' + cur.name_ru + '»?')) return;
    try {
      await api('photo_delete', { id: cur.id });
      cur.img = null;
      const p = P.find(x => x.id === cur.id); if (p) p.img = null;
      renderList();
      openEd(cur.id);
      toast('Фото удалено');
    } catch (err) { toast(err.message); }
  });

  // Загрузка фото: сжимаем в браузере до 1200 px, отправляем на сервер
  $('#edForm').addEventListener('change', async e => {
    if (e.target.id !== 'edFile') return;
    const file = e.target.files[0]; if (!file || !cur.id) return;
    try {
      const blob = await shrink(file, 1200);
      const fd = new FormData();
      fd.append('id', cur.id);
      fd.append('file', blob, 'photo.' + (blob.type === 'image/webp' ? 'webp' : 'jpg'));
      const j = await api('upload', fd, true);
      cur.img = j.img;
      $('#edImg').innerHTML = `<img src="${esc(j.img)}" alt="">`;
      const p = P.find(x => x.id === cur.id); if (p) p.img = j.img;
      renderList();
      toast('Фото загружено');
    } catch (err) { toast(err.message); }
  });
  function shrink(file, max) {
    return new Promise((ok, no) => {
      const img = new Image();
      img.onload = () => {
        const k = Math.min(1, max / Math.max(img.width, img.height));
        const c = document.createElement('canvas');
        c.width = Math.round(img.width * k); c.height = Math.round(img.height * k);
        const x = c.getContext('2d'); x.fillStyle = '#fff'; x.fillRect(0, 0, c.width, c.height); x.drawImage(img, 0, 0, c.width, c.height);
        c.toBlob(b => b ? ok(b) : no(new Error('Не удалось обработать фото')), 'image/webp', 0.86);
        URL.revokeObjectURL(img.src);
      };
      img.onerror = () => no(new Error('Это не похоже на фото'));
      img.src = URL.createObjectURL(file);
    });
  }

  /* ---------- Импорт прайса 1С ---------- */
  let impRows = [];
  async function loadXLSX() {
    if (window.XLSX) return;
    await new Promise((ok, no) => { const s = document.createElement('script'); s.src = '/admin/vendor/xlsx.full.min.js'; s.onload = ok; s.onerror = () => no(new Error('Не удалось загрузить модуль Excel')); document.head.appendChild(s); });
  }
  $('#xfile').onchange = async e => {
    const fl = e.target.files[0]; if (!fl) return;
    $('#imppre').textContent = 'Читаю файл…'; $('#impGo').hidden = true; $('#impres').textContent = '';
    try {
      await loadXLSX();
      const wb = XLSX.read(await fl.arrayBuffer());
      const rows = XLSX.utils.sheet_to_json(wb.Sheets[wb.SheetNames[0]], { header: 1 });
      // Формат прайса 1С: B - №, C - наименование, E - единица, F - цена, G - остаток
      impRows = rows.filter(r => typeof r[1] === 'number' && r[2]).map(r => ({ name: String(r[2]).replace(/\s+/g, ' ').trim(), unit: r[4] || 'шт', price: typeof r[5] === 'number' ? r[5] : null, stock: typeof r[6] === 'number' ? r[6] : 0 }));
      const skip = /бензин|бытовая химия|канц|товары не на продажу|зарядное|сменных модулей|полиэтиленовый пакет/i;
      impRows = impRows.filter(r => !skip.test(r.name));
      $('#imppre').textContent = impRows.length ? `В файле найдено ${impRows.length} позиций. Нажмите «Обновить каталог».` : 'Не нашел строк с товарами. Проверьте, что это прайс из 1С (№ в столбце B, наименование в C, цена в F, остаток в G).';
      $('#impGo').hidden = !impRows.length;
    } catch (err) { $('#imppre').textContent = err.message; }
  };
  $('#impGo').onclick = async () => {
    if (!impRows.length) return;
    $('#impGo').disabled = true;
    try {
      const j = await api('import', { rows: impRows });
      $('#impres').innerHTML = `<b>Готово.</b> Обновлено: ${j.updated}, без изменений: ${j.same}, добавлено новых: ${j.added}.`;
      $('#impGo').hidden = true;
      loadProducts();
    } catch (err) { $('#impres').textContent = err.message; }
    $('#impGo').disabled = false;
  };

  /* ---------- Заказы ---------- */
  async function loadOrders() {
    const j = await api('orders');
    $('#olist').innerHTML = j.orders.length ? j.orders.map(o => `<details class="ord"><summary><b>№${o.id}</b><span>${new Date(o.created_at * 1000).toLocaleString('ru-RU')}</span><span>${esc(o.client || 'без имени')}</span>${o.phone ? `<a href="tel:${esc(o.phone)}">${esc(o.phone)}</a>` : ''}<b>${fmt(o.total)} ₸</b>${+o.monthly ? '<span class="tag">Ежемесячно</span>' : ''}</summary>
      ${o.address ? `<p class="note">Адрес: ${esc(o.address)}</p>` : ''}${o.comment ? `<p class="note">Комментарий: ${esc(o.comment)}</p>` : ''}
      <ul>${(o.items || []).map(i => `<li>${esc(i.n)} - ${i.q} ${esc(i.u)} × ${fmt(i.p)} ₸</li>`).join('')}</ul></details>`).join('') : '<p class="note">Заказов пока нет.</p>';
  }

  /* ---------- Настройки ---------- */
  async function loadSettings() {
    const s = (await api('settings')).settings;
    $$('#setForm [name]').forEach(i => { if (s[i.name] !== undefined) i.value = s[i.name]; });
  }
  $('#setForm').addEventListener('submit', async e => {
    e.preventDefault();
    const d = {}; $$('#setForm [name]').forEach(i => d[i.name] = i.value);
    try { await api('settings', d); toast('Настройки сохранены'); } catch (err) { toast(err.message); }
  });

  /* ---------- Пароль ---------- */
  $('#pwdForm').addEventListener('submit', async e => {
    e.preventDefault();
    try { await api('password', { old: $('#p_old').value, new: $('#p_new').value }); toast('Пароль изменен'); e.target.reset(); } catch (err) { toast(err.message); }
  });

  loadProducts().catch(err => toast(err.message));
}
}
