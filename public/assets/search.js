/* Умный поиск M Stom: опечатки, раскладка, транслит, синонимы, родственные товары.
   MSearch.build(items, textsOf) -> индекс; idx.search(q) -> {items:[{it,score,full}], fixed}; idx.related(it, n) */
(function () {
  const KZ = { 'ә': 'а', 'і': 'и', 'ң': 'н', 'ғ': 'г', 'ү': 'у', 'ұ': 'у', 'қ': 'к', 'ө': 'о', 'һ': 'х', 'ё': 'е' };
  const TR = { 'а': 'a', 'б': 'b', 'в': 'v', 'г': 'g', 'д': 'd', 'е': 'e', 'ж': 'zh', 'з': 'z', 'и': 'i', 'й': 'i', 'к': 'k', 'л': 'l', 'м': 'm', 'н': 'n', 'о': 'o', 'п': 'p', 'р': 'r', 'с': 's', 'т': 't', 'у': 'u', 'ф': 'f', 'х': 'h', 'ц': 'ts', 'ч': 'ch', 'ш': 'sh', 'щ': 'sh', 'ъ': '', 'ы': 'i', 'ь': '', 'э': 'e', 'ю': 'u', 'я': 'a' };
  const EN = "qwertyuiop[]asdfghjkl;'zxcvbnm,.`", RU = 'йцукенгшщзхъфывапролджэячсмитьбюё';
  const swap = (s, a, b) => [...s].map(c => { const i = a.indexOf(c); return i < 0 ? c : b[i]; }).join('');

  // Слова, которые стоматолог может искать иначе, чем написано в прайсе
  const SYN = [
    ['пломба', 'пломбировочный', 'композит', 'composite', 'estelite', 'эстелайт', 'спектра', 'spectrum', 'гармонайз', 'filtek', 'филтек'],
    ['текучий', 'флоу', 'flow', 'жидкотекучий'],
    ['бонд', 'bond', 'адгезив', 'adhesive', 'праймер', 'primer'],
    ['протравка', 'травление', 'etch', 'гель для травления', 'кислота'],
    ['анестезия', 'анестетик', 'обезболивание', 'артикаин', 'articaine', 'ультракаин', 'убистезин', 'септанест', 'мепивастезин', 'карпула'],
    ['шовный', 'шов', 'нить', 'кетгут', 'викрил', 'пролен', 'ультрасорб', 'мононить', 'шелк'],
    ['файл', 'файлы', 'file', 'k-file', 'h-file', 'протейпер', 'protaper', 'эндоинструмент', 'римеры', 'reamer'],
    ['обтурация', 'каналы', 'гуттаперча', 'gutta', 'percha', 'штифт', 'силер', 'sealer', 'adseal', 'эндофил', 'каналонаполнитель'],
    ['бумажные штифты', 'absorber', 'paper', 'points', 'абсорбер'],
    ['коффердам', 'кофердам', 'раббердам', 'rubber', 'dam', 'клампы', 'кламп', 'оптрагейт', 'optragate', 'изоляция', 'ретрактор'],
    ['оттиск', 'слепок', 'слепочный', 'оттискной', 'альгинат', 'силикон', 'упен', 'силлагум', 'зета', 'zeta', 'спидекс', 'speedex'],
    ['гипс', 'супергипс', 'модель'],
    ['цемент', 'фиксация', 'cement', 'relyx', 'фуджи', 'fuji', 'кетак', 'ketac', 'максцем'],
    ['временная коронка', 'временные', 'protemp', 'протемп', 'temp', 'темп'],
    ['ретракция', 'ретракционная', 'нить', 'гемостатик', 'viscostat', 'вискостат', 'кровоостанавливающий', 'губка'],
    ['отбеливание', 'отбеливающий', 'opalescence', 'опалесценс', 'boost'],
    ['профгигиена', 'гигиена', 'чистка', 'полировка', 'паста', 'air flow', 'airflow', 'аэрфлоу', 'порошок', 'скалинг', 'скалер'],
    ['фторирование', 'фтор', 'фторлак', 'реминерализация', 'герметик', 'фиссурит', 'фиссулайт'],
    ['бор', 'боры', 'борик', 'фреза', 'алмазный', 'твердосплавный'],
    ['полир', 'полиры', 'полировочный', 'диски', 'диск', 'полоски', 'штрипсы', 'финишный', 'soflex', 'sof-lex'],
    ['матрица', 'матрицы', 'матричный', 'клинья', 'клин', 'кольцо', 'палодент', 'palodent'],
    ['перчатки', 'gloves', 'нитриловые', 'латексные'],
    ['маска', 'маски', 'защита', 'очки', 'экран', 'шапочка', 'бахилы', 'халат'],
    ['дезинфекция', 'антисептик', 'хлоргексидин', 'стерилизация', 'гипохлорит', 'эдта', 'edta'],
    ['наконечник', 'турбина', 'угловой', 'прямой', 'микромотор'],
    ['лампа', 'фотополимеризатор', 'полимеризационная', 'led', 'curing'],
    ['удаление', 'щипцы', 'элеватор', 'люксатор', 'хирургия'],
    ['зеркало', 'зонд', 'пинцет', 'гладилка', 'штопфер', 'экскаватор'],
    ['девитализация', 'девит', 'мышьяк', 'арсеник', 'пульпит'],
    ['прокладка', 'кальций', 'кальципульпин', 'biocal', 'ultracal', 'изолирующая', 'стеклоиономер', 'сиц'],
    ['слюноотсос', 'слюноотсосы', 'аспиратор', 'сакшен', 'канюли'],
    ['артикуляционная', 'окклюзия', 'копирка', 'бумага'],
    ['имплант', 'импланты', 'имплантация', 'implant'],
    ['ортодонтия', 'брекеты', 'ortho', 'ортосоло', 'orthosolo']
  ];

  function canon(s) {
    s = String(s || '').toLowerCase().replace(/[әіңғүұқөһё]/g, c => KZ[c]);
    s = s.replace(/[а-я]/g, c => TR[c] ?? c);
    return s.replace(/ph/g, 'f').replace(/th/g, 't').replace(/ck/g, 'k').replace(/c(?!h)/g, 'k').replace(/q/g, 'k')
      .replace(/w/g, 'v').replace(/y/g, 'i').replace(/x/g, 'ks').replace(/([a-z])\1+/g, '$1');
  }
  function toks(s) {
    return canon(s).replace(/(\d)([a-z])/g, '$1 $2').replace(/([a-z])(\d)/g, '$1 $2').split(/[^a-z0-9]+/).filter(Boolean);
  }
  // Расстояние Дамерау-Левенштейна (с ограничением)
  function dist(a, b, max) {
    if (Math.abs(a.length - b.length) > max) return max + 1;
    const n = a.length, m = b.length; let p2 = [], p = [], c = [];
    for (let j = 0; j <= m; j++) p[j] = j;
    for (let i = 1; i <= n; i++) {
      c = [i]; let low = i;
      for (let j = 1; j <= m; j++) {
        const k = a[i - 1] === b[j - 1] ? 0 : 1;
        let v = Math.min(p[j] + 1, c[j - 1] + 1, p[j - 1] + k);
        if (i > 1 && j > 1 && a[i - 1] === b[j - 2] && a[i - 2] === b[j - 1]) v = Math.min(v, p2[j - 2] + 1);
        c[j] = v; if (v < low) low = v;
      }
      if (low > max) return max + 1;
      p2 = p; p = c;
    }
    return p[m];
  }
  const allow = n => n <= 3 ? 0 : n <= 5 ? 1 : n <= 10 ? 2 : 3;

  // Насколько слово запроса t похоже на слово товара w (0..1)
  function tokScore(t, w) {
    if (w === t) return 1;
    if (/^\d+$/.test(t)) return w.startsWith(t) ? 0.85 : 0;
    if (w.startsWith(t)) return t.length === 1 ? 0.6 : 0.95;
    if (t.length >= 4 && t.startsWith(w) && w.length >= 4 && t.length - w.length <= 2) return 0.85;
    if (t.length >= 3 && w.includes(t)) return t.length >= 4 ? 0.8 : 0.7;
    // Разные окончания одного слова: матрица / матрицы / матриц
    let l = 0; while (l < t.length && l < w.length && t[l] === w[l]) l++;
    if (l >= 4 && l >= Math.min(t.length, w.length) - 2 && l >= Math.max(t.length, w.length) - 2) return 0.9;
    const a = allow(t.length); if (!a || t[0] !== w[0]) return 0;
    const d = dist(t, w, a);
    if (d <= a) return 0.85 - 0.1 * d;
    const dp = w.length > t.length ? dist(t, w.slice(0, t.length), a) : a + 1;
    if (dp <= a) return 0.8 - 0.1 * dp;
    // Ошибки в гласных: эстилайт / estelite
    if (t.length >= 5) { const cs = x => x.replace(/[aeiou]/g, ''); const ct = cs(t), cw = cs(w); if (ct.length >= 3 && (cw === ct || (cw.length > ct.length && cw.startsWith(ct)))) return 0.8; }
    return 0;
  }

  const SYNT = SYN.map(g => [...new Set(g.flatMap(toks))].filter(w => w.length >= 3));
  function expand(t) {
    const out = [[t, 1]];
    if (t.length < 3 || /^\d+$/.test(t)) return out;
    for (const g of SYNT) {
      if (g.some(w => tokScore(t, w) >= 0.75)) g.forEach(w => { if (w !== t) out.push([w, 0.72]); });
    }
    return out;
  }

  function build(items, textsOf) {
    const rows = items.map(it => {
      const [main, extra] = textsOf(it);
      const m = toks(main), j = [];
      for (let i = 0; i < m.length - 1; i++) if (!/^\d/.test(m[i]) && !/^\d/.test(m[i + 1])) j.push(m[i] + m[i + 1]);
      return { it, main: [...new Set(m)], join: j, extra: [...new Set(toks(extra || ''))] };
    });
    function scoreRow(r, q) {
      let sum = 0, hit = 0;
      for (const variants of q) {
        let best = 0;
        for (const [t, k] of variants) {
          for (const w of r.main) { const s = tokScore(t, w) * k; if (s > best) best = s; if (best === 1) break; }
          for (const w of r.join) { const s = tokScore(t, w) * k * 0.95; if (s > best) best = s; }
          if (best < 0.9) for (const w of r.extra) { const s = tokScore(t, w) * k * 0.6; if (s > best) best = s; }
          if (best === 1) break;
        }
        if (best >= 0.7) { hit++; sum += best; }
      }
      return { score: sum / q.length, full: hit === q.length, hit };
    }
    function run(text) {
      const qt = toks(text); if (!qt.length) return null;
      const q = qt.map(expand);
      const res = [];
      for (const r of rows) {
        const s = scoreRow(r, q);
        if (s.hit) res.push({ it: r.it, score: s.score, full: s.full, hit: s.hit });
      }
      return { res, n: qt.length };
    }
    function search(text) {
      text = String(text || '').trim();
      let best = run(text); if (!best) return null;
      let fixed = null;
      // Набрали не в той раскладке: «,jyl» -> «бонд», «гкщк» -> «urok»
      const lat = /[a-z]/i.test(text), cyr = /[а-яё]/i.test(text);
      const alt = lat && !cyr ? swap(text.toLowerCase(), EN, RU) : cyr && !lat ? swap(text.toLowerCase(), RU, EN) : null;
      const good = r => r.res.filter(x => x.full && x.score >= 0.8).length;
      if (alt) {
        const r2 = run(alt);
        if (r2 && good(r2) > good(best) * 2 + 1) { best = r2; fixed = alt; }
      }
      const full = best.res.filter(x => x.full).sort((a, b) => b.score - a.score);
      const part = full.length ? [] : best.res.filter(x => x.hit >= Math.ceil(best.n / 2)).sort((a, b) => b.hit - a.hit || b.score - a.score);
      return { items: full.length ? full : part, exact: full.length > 0, fixed };
    }
    // Родственные товары: похожее название, тот же размерный ряд или линейка
    function related(it, n, same) {
      const r0 = rows.find(r => r.it === it); if (!r0) return [];
      const key = r0.main.filter(w => !/^\d+$/.test(w) && w.length >= 3).slice(0, 3);
      if (!key.length) return [];
      const out = [];
      for (const r of rows) {
        if (r === r0) continue;
        let s = 0;
        key.forEach((t, i) => { let b = 0; for (const w of r.main) { const v = tokScore(t, w); if (v > b) b = v; } s += b * (i === 0 ? 1.5 : 1); });
        if (same && same(r.it, it)) s += 0.3;
        if (s >= 1.2) out.push([r.it, s]);
      }
      return out.sort((a, b) => b[1] - a[1]).slice(0, n).map(x => x[0]);
    }
    return { search, related };
  }
  window.MSearch = { build, toks };
})();
