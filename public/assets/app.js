'use strict';
{
const $=s=>document.querySelector(s),$$=s=>[...document.querySelectorAll(s)];
const ls={get(k,d){try{const v=localStorage.getItem(k);return v?JSON.parse(v):d}catch(e){return d}},set(k,v){try{localStorage.setItem(k,JSON.stringify(v))}catch(e){}}};
const ICON={equip:'<path d="M6 20h12M8 20V9l4-5 4 5v11M10 13h4"/>',izol:'<path d="M4 4h16v16H4zM9 9h6v6H9z"/>',endo:'<path d="M12 2v20M9 6h6M9 10h6M9 14h6"/>',bory:'<path d="M12 2v12M8 14h8l-4 8z"/>',polish:'<circle cx="12" cy="12" r="8"/><circle cx="12" cy="12" r="3"/>',matrix:'<path d="M4 12c0-4 4-6 8-6s8 2 8 6-4 6-8 6-8-2-8-6zM8 12h8"/>',prof:'<path d="M12 3l2.5 5 5.5.8-4 3.9.9 5.5L12 15.6 7.1 18.2 8 12.7 4 8.8 9.5 8z"/>',surg:'<path d="M4 20 18 6l2 2L6 22zM14 4l6 6"/>',ortho:'<path d="M5 9c2-3 4-1 7-1s5-2 7 1-1 11-3 11-2-5-4-5-2 5-4 5S3 12 5 9z"/>',rest:'<path d="M8 3h8v6l-2 2v10h-4V11L8 9z"/>',therapy:'<path d="M10 3h4v7h7v4h-7v7h-4v-7H3v-4h7z"/>',consum:'<path d="M7 4h10l2 16H5zM9 4v3a3 3 0 0 0 6 0V4"/>',instr:'<path d="M5 19 19 5M15 5h4v4M5 15v4h4"/>'};
const ico=c=>`<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" stroke-linejoin="round">${ICON[c]||ICON.instr}</svg>`;
const B=window.BOOT||{products:[],settings:{},cats:[]};
const CATS=B.cats;let isoDots=()=>'';
const S0=B.settings;
const S={wa:S0.wa||'',ig:S0.ig||'',ph:S0.phones||'',days:S0.days||'5',from:S0.from||'09:00',to:S0.to||'18:00',free:+S0.free_from||20000};
let P=B.products.map(r=>({id:r.id,n:r.n,nk:r.nk,ne:r.ne,c:r.c,u:r.u,p:r.p,s:r.s,nw:!!r.nw,hit:!!r.h,img:r.i,g:r.g,hd:r.d}));
const PID=new Map(P.map(p=>[p.id,p]));
const SIX=window.MSearch?MSearch.build(P,p=>{const c=B.cats.find(k=>k[0]===p.c)||[];return[p.n+' '+(p.nk||'')+' '+(p.ne||''),c.slice(1).join(' ')]}):null;
let SR=null;// последний результат поиска
const pop=(a,b)=>(b.hit-a.hit)||((b.s>0)-(a.s>0))||(b.nw-a.nw)||((b.p||0)-(a.p||0));
let cart=ls.get('ms_cart',{});for(const k in cart)if(!PID.has(+k))delete cart[k];
const pn=p=>LANG==='kz'?(p.nk||p.n):LANG==='en'?(p.ne||p.n):p.n;
const catName=c=>{const x=CATS.find(k=>k[0]===c);return x?(LANG==='kz'?x[2]:LANG==='en'?x[3]:x[1]):c};
const fmt=n=>n==null?'по запросу':n.toLocaleString('ru-RU').replace(/,/g,' ')+' ₸';
const esc=s=>String(s??'').replace(/[&<>"]/g,c=>({'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;'}[c]));
const toast=t=>{const e=$('#toast');e.textContent=t;e.classList.add('on');clearTimeout(e._t);e._t=setTimeout(()=>e.classList.remove('on'),1800)};
const astana=()=>{const d=new Date(Date.now()+(d0=>d0)(0));const u=new Date(d.getTime()+d.getTimezoneOffset()*6e4+5*36e5);return u};
function isOpen(){const t=astana(),wd=(t.getDay()+6)%7,m=t.getHours()*60+t.getMinutes();const [fh,fm]=S.from.split(':').map(Number),[th,tm]=S.to.split(':').map(Number);return wd<+S.days&&m>=fh*60+fm&&m<th*60+tm}
const dlab={5:'Пн–Пт',6:'Пн–Сб',7:'ежедневно'};
function status(){const o=isOpen();$('#sdot').className='dot'+(o?'':' off');$('#stxt').textContent=o?`${tr('Открыто до')} ${S.to}`:`${tr('Сейчас закрыто')} · ${tr(dlab[S.days])} ${S.from}–${S.to}`;
 $('#chs').textContent=o?'Обычно отвечаем за 10 минут':'Нерабочее время';
 $('#chm').textContent=o?'Здравствуйте! Подскажем по наличию, аналогам и ценам для клиник. Напишите нам.':(S0['away_'+LANG]||S0.away_ru||'');
 $('#waNote').textContent=o?'Менеджер подтвердит наличие и время доставки.':tr('Сейчас нерабочее время: заказ примем, менеджер ответит')+' '+S.from+'.'}
function contacts(){const ph=S.ph.split(',').map(s=>s.trim()).filter(Boolean);$('#hphones').textContent=ph[0]||'';$('#fph').innerHTML=ph.map(esc).join('<br>');
 const wa='https://wa.me/'+S.wa.replace(/\D/g,'');$('#chWa').href=wa+'?text='+encodeURIComponent('Здравствуйте! Пишу с сайта M Stom.');$('#chIg').href='https://instagram.com/'+S.ig;$('#figl').href='https://instagram.com/'+S.ig;$('#figl').textContent='@'+S.ig;
 $('#chTel').textContent=tr('Позвонить')+': '+(ph[0]||'');$('#chTel').href='tel:'+(ph[0]||'').replace(/[^\d+]/g,'')}
let cat='all',lim=40;
function list(){const qs=$('#q').value.trim();SR=qs&&SIX?SIX.search(qs):null;const sc=new Map();if(SR)SR.items.forEach(x=>sc.set(x.it,x.score));
 const ok=p=>(cat==='all'||p.c===cat)&&(!$('#fin').checked||p.s>0)&&(!$('#fnew').checked||p.nw);
 let r=(SR?SR.items.map(x=>x.it):qs?P.filter(p=>(p.n+' '+(p.nk||'')+' '+(p.ne||'')).toLowerCase().includes(qs.toLowerCase())):P).filter(ok);
 if(SR&&$('#sort').value==='pop'){r.sort((a,b)=>(Math.round(sc.get(b)*20)-Math.round(sc.get(a)*20))||pop(a,b));return r}
 const so=$('#sort').value,pv=p=>p.p??1e12;if(so==='asc')r.sort((a,b)=>pv(a)-pv(b));else if(so==='desc')r.sort((a,b)=>(b.p??-1)-(a.p??-1));else if(so==='az')r.sort((a,b)=>a.n.localeCompare(b.n,'ru'));else r.sort(pop);return r}
function renderCats(){const c={};P.forEach(p=>c[p.c]=(c[p.c]||0)+1);$('#cats').innerHTML=[['all','Все товары',P.length],...CATS.filter(([k])=>c[k]).map(([k])=>[k,catName(k),c[k]])].map(([k,t,n])=>`<button class="chip${k===cat?' on':''}" data-c="${k}">${esc(t)} <span>${n}</span></button>`).join('');$('#pnew').textContent=cw(P.filter(p=>p.nw).length,'новинок')}
function badges(p){return `<div class="badges">${p.nw?'<span class="bd new">Новинка</span>':''}${p.hit?'<span class="bd hit">Хит</span>':''}${p.s>0&&p.s<=3?'<span class="bd low">'+tr('Осталось')+' '+p.s+'</span>':''}</div>`}
function buy(p){if(p.s<=0)return `<button class="add ghost" data-notify="${p.id}">Сообщить о поступлении</button>`;const q=cart[p.id];return q?`<div class="qty"><button data-dec="${p.id}" aria-label="Меньше">−</button><b>${q} ${esc(tr(p.u))}</b><button data-inc="${p.id}" aria-label="Больше">+</button></div>`:`<button class="add" data-inc="${p.id}">В корзину</button>`}
function card(p){return `<article class="card" data-id="${p.id}"><button class="ph" data-open="${p.id}" aria-label="${esc(pn(p))}">${p.img?`<img src="${esc(p.img)}" alt="${esc(pn(p))}" loading="lazy">`:ico(p.c)}${badges(p)}</button><button class="nm" data-open="${p.id}">${esc(pn(p))}</button>${isoDots(p)}<div class="pr">${fmt(p.p)} ${p.p!=null?'<small>/ '+esc(tr(p.u))+'</small>':''}</div><div class="st${p.s>0?'':' no'}">${p.s>0?'В наличии':'Под заказ'}</div>${buy(p)}</article>`}
function render(){const r=list();$('#cnt').textContent=cw(r.length,'товаров');
 const sn=$('#snote');if(sn){const qs=$('#q').value.trim();sn.hidden=!(SR&&r.length&&(!SR.exact||SR.fixed));sn.innerHTML=!SR?'':SR.fixed?esc(tr('Показаны результаты для'))+' <b>«'+esc(SR.fixed)+'»</b>':esc(tr('Точного совпадения нет. Похожие товары по запросу'))+' <b>«'+esc(qs)+'»</b>'}$('#grid').innerHTML=r.length?r.slice(0,lim).map(card).join(''):'<div class="empty">Ничего не нашли. Напишите менеджеру - подберем аналог.</div>';$('#more').hidden=r.length<=lim;$('#cc').textContent=Object.values(cart).reduce((a,b)=>a+b,0)}
function cartRender(){ls.set('ms_cart',cart);const ids=Object.keys(cart).filter(i=>cart[i]>0);const items=ids.map(i=>[PID.get(+i),cart[i]]).filter(x=>x[0]);const sum=items.reduce((a,[p,q])=>a+(p.p||0)*q,0);
 $('#lines').innerHTML=items.length?items.map(([p,q])=>`<div class="line"><span>${esc(pn(p))}</span><b>${fmt((p.p||0)*q)}</b><span class="q"><button data-dec="${p.id}">−</button>${q} ${esc(tr(p.u))}<button data-inc="${p.id}">+</button></span><span class="note">${fmt(p.p)} / ${esc(tr(p.u))}</span></div>`).join(''):'<p class="note">Корзина пуста. Добавьте товары из каталога.</p>';
 const left=S.free-sum;$('#prog').innerHTML=items.length?`<div class="prog">${left>0?tr('До бесплатной доставки еще')+' <b>'+fmt(left)+'</b>':'<b>Доставка по Астане бесплатно</b>'}<i><b style="width:${Math.min(100,sum/S.free*100)}%"></b></i></div>`:'';
 $('#tot').textContent=fmt(sum);const last=ls.get('ms_last',null);$('#last').innerHTML=!items.length&&last&&Object.keys(last).length?'<button class="big sec" id="rep" style="width:100%;margin-top:10px">Повторить прошлый заказ</button>':'';$('#cform').hidden=!items.length;
 const txt=orderText(items,sum);$('#sendWa').href='https://wa.me/'+S.wa.replace(/\D/g,'')+'?text='+encodeURIComponent(txt);$('#sendWa').style.pointerEvents=items.length?'':'none';$('#sendWa').style.opacity=items.length?1:.5;render()}
function orderText(items,sum,no){return `Заказ${no?' №'+no:''} с сайта M Stom\n\n`+items.map(([p,q],i)=>`${i+1}. ${p.n} (№${p.id}) - ${q} ${p.u} × ${fmt(p.p)}`).join('\n')+`\n\nИтого: ${fmt(sum)}${sum>=S.free?' (доставка бесплатно)':''}\nКлиент: ${$('#cn').value}\nТелефон: ${$('#cp').value}\nАдрес: ${$('#ca').value}\n${$('#cm').value?'Комментарий: '+$('#cm').value:''}${$('#csub').checked?'\nХочу ежемесячную поставку этого набора.':''}`}
const GI={};
function galP(p){const g=p.g||(p.img?[p.img]:[]),n=g.length,k=Math.min(GI[p.id]||0,Math.max(0,n-1));
 const main=`<div class="ph pgm" style="aspect-ratio:1">${n?`<img src="${esc(g[k])}" alt="${esc(pn(p))}">`:ico(p.c)}${badges(p)}${n>1?`<button class="garr gprev" data-gs="${p.id}" data-gd="-1" aria-label="Назад">‹</button><button class="garr gnext" data-gs="${p.id}" data-gd="1" aria-label="Дальше">›</button><span class="gcnt">${k+1} / ${n}</span>`:''}</div>`;
 return main+(n>1?`<div class="gth">${g.map((s,i)=>`<button class="${i===k?'on':''}" data-gs="${p.id}" data-gi="${i}" aria-label="Фото ${i+1}"><img src="${esc(s)}" alt="" loading="lazy"></button>`).join('')}</div>`:'')}
function galGo(id,i){const p=PID.get(+id);if(!p||!p.g)return;const n=p.g.length;GI[id]=(i+n)%n;const b=$('#pmb>div');if(b){b.innerHTML=galP(p);const o=b.querySelector('.gth .on');if(o)o.scrollIntoView({block:'nearest',inline:'center'})}}
document.addEventListener('click',e=>{const t=e.target.closest('[data-gs]');if(!t)return;e.stopPropagation();const id=t.dataset.gs;galGo(id,t.dataset.gi!=null?+t.dataset.gi:(GI[id]||0)+ +t.dataset.gd)},true);
document.addEventListener('keydown',e=>{if(!$('#pm').classList.contains('open'))return;const m=(location.hash.match(/^#p-(\d+)/)||[])[1];if(!m)return;if(e.key==='ArrowRight')galGo(m,(GI[m]||0)+1);if(e.key==='ArrowLeft')galGo(m,(GI[m]||0)-1)});
(()=>{let x0=null;document.addEventListener('touchstart',e=>{if(e.target.closest('.pgm'))x0=e.touches[0].clientX},{passive:true});document.addEventListener('touchend',e=>{if(x0==null)return;const dx=e.changedTouches[0].clientX-x0;x0=null;const m=(location.hash.match(/^#p-(\d+)/)||[])[1];if(m&&Math.abs(dx)>40)galGo(m,(GI[m]||0)+(dx<0?1:-1))},{passive:true})})();
function openP(id){const p=PID.get(+id);if(!p)return;let sim=SIX?SIX.related(p,6,(a,b)=>a.c===b.c):[];if(sim.length<4)sim=sim.concat(P.filter(x=>x.c===p.c&&x.id!==p.id&&x.s>0&&!sim.includes(x)).slice(0,4-sim.length));
 $('#pmb').innerHTML=`<button class="x" data-close aria-label="Закрыть">✕</button><div>${galP(p)}</div><div><p class="note">${esc(catName(p.c))}</p><h2>${esc(pn(p))}</h2><div class="pr" style="font-size:28px;margin:10px 0">${fmt(p.p)}</div><div class="st${p.s>0?'':' no'}">${p.s>0?tr('В наличии')+': '+p.s+' '+esc(tr(p.u)):'Нет в наличии - привезем под заказ'}</div><p id="pdesc">Описание скоро появится. Уточните характеристики у менеджера.</p><div class="card" style="border:0;padding:0" data-id="${p.id}">${buy(p)}</div>${sim.length?'<p class="note" style="margin-top:16px">'+esc(tr('Похожие и родственные товары'))+'</p>'+sim.map(s=>`<button class="nm" style="min-height:0;display:block;margin:6px 0;color:var(--pri)" data-open="${s.id}">${esc(pn(s))} - ${fmt(s.p)}</button>`).join(''):''}<p style="margin-top:14px"><a class="note" href="/p/${p.id}">${esc(tr('Код товара'))}: ${p.id}</a></p></div>`;$('#pm').classList.add('open');history.replaceState(null,'','#p-'+p.id);
 if(p.hd){fetch('/api/?a=product&id='+p.id).then(r=>r.json()).then(j=>{const d=j.d&&(j.d[LANG]||j.d.ru);if(d&&$('#pdesc'))$('#pdesc').textContent=d}).catch(()=>{})}}
document.addEventListener('click',e=>{const t=e.target.closest('[data-inc],[data-dec],[data-open],[data-notify],[data-close],[data-c]');if(!t)return;
 if(t.dataset.inc){cart[t.dataset.inc]=(cart[t.dataset.inc]||0)+1;cartRender();if($('#pm').classList.contains('open'))openP(t.dataset.inc);if(cart[t.dataset.inc]===1)toast('Добавлено в корзину')}
 else if(t.dataset.dec){cart[t.dataset.dec]--;if(cart[t.dataset.dec]<=0)delete cart[t.dataset.dec];cartRender();if($('#pm').classList.contains('open'))openP(t.dataset.dec)}
 else if(t.dataset.open)openP(t.dataset.open);
 else if(t.dataset.notify){const p=P.find(x=>x.id==t.dataset.notify);window.open('https://wa.me/'+S.wa.replace(/\D/g,'')+'?text='+encodeURIComponent('Здравствуйте! Сообщите, пожалуйста, когда поступит: '+p.n),'_blank')}
 else if(t.dataset.close!==undefined){$('#cart').classList.remove('open');$('#pm').classList.remove('open');if(location.hash.startsWith('#p-'))history.replaceState(null,'',location.pathname+location.search)}
 else if(t.dataset.c){cat=t.dataset.c;lim=40;renderCats();render()}});
let qT=0,sugI=-1;
function sugShow(on){$('#sug').hidden=!on;$('#q').setAttribute('aria-expanded',on?'true':'false')}
function sugRender(){const qs=$('#q').value.trim();if(!qs||!SR){sugShow(false);return}
 const it=SR.items.map(x=>x.it),top=it.slice(0,7);sugI=-1;
 const cc={};it.slice(0,40).forEach(p=>cc[p.c]=(cc[p.c]||0)+1);const cs=Object.entries(cc).sort((a,b)=>b[1]-a[1]).slice(0,3);
 let h=SR.fixed?`<div class="sh">${esc(tr('Показаны результаты для'))} <b>«${esc(SR.fixed)}»</b></div>`:!SR.exact&&it.length?`<div class="sh">${esc(tr('Точного совпадения нет. Похожие товары:'))}</div>`:'';
 h+=top.map(p=>`<button class="si" role="option" data-open="${p.id}"><span class="sp">${p.img?`<img src="${esc(p.img)}" alt="" loading="lazy">`:ico(p.c)}</span><span class="sn">${esc(pn(p))}<small>${esc(catName(p.c))}${p.s>0?'':' · '+esc(tr('под заказ'))}</small></span><b>${fmt(p.p)}</b></button>`).join('');
 if(cs.length)h+=`<div class="sc">${cs.map(([k,n])=>`<button class="chip" data-c="${k}" data-sugc>${esc(catName(k))} <span>${n}</span></button>`).join('')}</div>`;
 h+=it.length?`<button class="sall" data-sall>${esc(tr('Показать все'))}: ${cw(it.length,'товаров')} →</button>`:`<div class="sh">${esc(tr('Ничего не нашли. Напишите менеджеру - подберем аналог.'))}</div>`;
 $('#sug').innerHTML=h;sugShow(true)}
$('#q').addEventListener('input',()=>{clearTimeout(qT);qT=setTimeout(()=>{lim=40;render();sugRender()},120)});
$('#q').addEventListener('focus',()=>{if($('#q').value.trim()){render();sugRender()}});
$('#q').addEventListener('keydown',e=>{const o=[...$('#sug').querySelectorAll('.si,.sall')];
 if(e.key==='Escape'){sugShow(false);return}
 if($('#sug').hidden||!o.length){if(e.key==='Enter'){sugShow(false);$('#cats').scrollIntoView({behavior:'smooth'})}return}
 if(e.key==='ArrowDown'||e.key==='ArrowUp'){e.preventDefault();sugI=(sugI+(e.key==='ArrowDown'?1:-1)+o.length)%o.length;o.forEach((b,i)=>b.classList.toggle('on',i===sugI));o[sugI].scrollIntoView({block:'nearest'})}
 else if(e.key==='Enter'){e.preventDefault();clearTimeout(qT);lim=40;render();if(sugI>=0)o[sugI].click();else{sugShow(false);$('#q').blur();$('#cats').scrollIntoView({behavior:'smooth'})}}});
document.addEventListener('click',e=>{const s=e.target.closest('#sug');if(e.target.closest('[data-sall],[data-sugc],.si')||(!s&&!e.target.closest('#q')))sugShow(false);if(e.target.closest('[data-sall],[data-sugc]'))$('#cats').scrollIntoView({behavior:'smooth'})});['#fin','#fnew','#sort'].forEach(s=>$(s).addEventListener('change',()=>{lim=40;render()}));
$('#more').onclick=()=>{lim+=40;render()};$('#openCart').onclick=()=>{cartRender();$('#cart').classList.add('open')};
['#cn','#cp','#ca','#cm','#csub'].forEach(s=>$(s).addEventListener('input',cartRender));
$('#sendWa').addEventListener('click',async e=>{e.preventDefault();const ids=Object.keys(cart).filter(i=>cart[i]>0);if(!ids.length)return;
 const items=ids.map(i=>[PID.get(+i),cart[i]]).filter(x=>x[0]);const sum=items.reduce((a,[p,q])=>a+(p.p||0)*q,0);
 const w=window.open('','_blank');let no=null;
 try{const r=await fetch('/api/?a=order',{method:'POST',headers:{'Content-Type':'application/json'},body:JSON.stringify({items:items.map(([p,q])=>({id:p.id,q})),client:$('#cn').value,phone:$('#cp').value,address:$('#ca').value,comment:$('#cm').value,monthly:$('#csub').checked,lang:LANG})});const j=await r.json();no=j.id||null}catch(_){}
 const url='https://wa.me/'+S.wa.replace(/\D/g,'')+'?text='+encodeURIComponent(orderText(items,sum,no));
 ls.set('ms_last',cart);if(w&&!w.closed)w.location.href=url;else location.href=url});
$('#last').addEventListener('click',e=>{if(e.target.id==='rep'){cart=Object.assign({},ls.get('ms_last',{}));cartRender();toast('Прошлый заказ в корзине')}});
$('#copyOrder').onclick=async()=>{try{await navigator.clipboard.writeText(decodeURIComponent($('#sendWa').href.split('text=')[1]));toast('Заказ скопирован')}catch(e){toast('Не удалось скопировать')}};
$('#fabBtn').onclick=()=>$('#chat').classList.toggle('open');
document.addEventListener('keydown',e=>{if(e.key==='Escape'){$('#cart').classList.remove('open');$('#pm').classList.remove('open')}});
/* ---------- I18N + THEME ---------- */
const D=window.I18N||{};
let LANG=new URLSearchParams(location.search).get('lang')||ls.get('ms_lang','ru');if(!['ru','kz','en'].includes(LANG))LANG='ru';
const PL={ru:{'товаров':['товар','товара','товаров'],'новинок':['новинка','новинки','новинок'],'позиций':['позиция','позиции','позиций']},en:{'товаров':['product','products'],'новинок':['new item','new items'],'позиций':['item','items']}};
function cw(n,k){const f=(PL[LANG]||{})[k];if(!f)return n+' '+tr(k);if(LANG==='en')return n+' '+(n===1?f[0]:f[1]);const a=n%10,b=n%100;return n+' '+(a===1&&b!==11?f[0]:a>=2&&a<=4&&(b<12||b>14)?f[1]:f[2])}
function tr(s){return LANG==='ru'?s:((D[LANG]||{})[s]||s)}
function tx(root){if(!root||!root.ownerDocument&&root!==document)return;const w=document.createTreeWalker(root,NodeFilter.SHOW_TEXT);let n;
 while(n=w.nextNode()){const pe=n.parentElement;if(!pe||pe.closest('script,style,[data-notr]'))continue;if(n._ru===undefined){const k=n.nodeValue.trim();if(!k)continue;n._ru=k;n._raw=n.nodeValue}const nv=n._raw.replace(n._ru,tr(n._ru));if(n.nodeValue!==nv)n.nodeValue=nv}
 if(root.querySelectorAll)root.querySelectorAll('[placeholder],[aria-label],[title]').forEach(e=>{if(e.closest('[data-notr]'))return;for(const a of ['placeholder','aria-label','title']){if(!e.hasAttribute(a))continue;const k='_a_'+a;if(e[k]===undefined)e[k]=e.getAttribute(a);e.setAttribute(a,tr(e[k]))}})}
new MutationObserver(ms=>{for(const m of ms)for(const n of m.addedNodes){if(n.nodeType===1)tx(n);else if(n.nodeType===3&&n.parentNode)tx(n.parentNode)}}).observe(document.body,{childList:true,subtree:true});
function setLang(l,init){LANG=l;ls.set('ms_lang',l);document.documentElement.lang=l==='kz'?'kk':l;$$('#langs [data-lang]').forEach(b=>b.classList.toggle('on',b.dataset.lang===l));status();tx(document.body);if(l!=='ru')document.title=tr('M Stom - стоматологические материалы');else if(!init)document.title='MSTOM - стоматологические материалы и инструменты в Астане';if(!init){contacts();renderCats();render();cartRender();tpanel();stage(si)}}
$('#langs').addEventListener('click',e=>{const b=e.target.closest('[data-lang]');if(b)setLang(b.dataset.lang)});
const SUN='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><circle cx="12" cy="12" r="4"/><path d="M12 2v2M12 20v2M4.9 4.9l1.4 1.4M17.7 17.7l1.4 1.4M2 12h2M20 12h2M4.9 19.1l1.4-1.4M17.7 6.3l1.4-1.4"/></svg>',MOON='<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"><path d="M21 12.8A9 9 0 1 1 11.2 3a7 7 0 0 0 9.8 9.8z"/></svg>';
let TH=ls.get('ms_theme',null);
function setTheme(th){TH=th;const R=document.documentElement;if(th)R.dataset.mode=th;else delete R.dataset.mode;const dark=th?th==='dark':(R.dataset.theme?R.dataset.theme==='dark':matchMedia('(prefers-color-scheme: dark)').matches);$('#thm').innerHTML=dark?SUN:MOON;$('#thm').dataset.dark=dark?'1':'0';$('#thm').title=dark?tr('Дневной режим'):tr('Ночной режим')}
$('#thm').onclick=()=>{const d=$('#thm').dataset.dark==='1';setTheme(d?'light':'dark');ls.set('ms_theme',TH)};
setTheme(TH);setLang(LANG,true);
/* ---------- DENTAL TOOLS ---------- */
const byRx=(rx,cats)=>P.filter(p=>rx.test(p.n)&&(!cats||cats.includes(p.c))).sort((a,b)=>((b.s>0)-(a.s>0))||((b.p||0)-(a.p||0)));
const PROTO={
 rest:{t:'Прямая реставрация',steps:[['Изоляция',/оптра ?гейт|optragate|платки (коффер|silk|blossom)|клампы тор/i],['Протравка',/^(?!.*monobond).*(etch|протрав)/i],['Адгезив',/^(?!.*(monobond|кисточ|temp|темп)).*(bond|бонд)/i],['Композит',/estelite|palfique|спектр|каризм|гармонайз|escom|nexc|choice/i,['rest']],['Матрицы и клинья',/палодент|матриц|^клин/i],['Финишная обработка',/кагаяки|полир|enhance|optidisc|диски 1\.731/i]]},
 endo:{t:'Эндодонтическое лечение',steps:[['Изоляция',/кламп|платки|рамк/i,['izol']],['Инструментация',/k-file|h-file|протайпер|gates/i],['Ирригация',/гипохлор|edta|эдетал|шприцы эндо|для промывания/i],['Временное заполнение',/ultracal|кальсепт|metapaste|calcium|кальций/i],['Обтурация',/гуттаперч|adseal|spreader|спредер|эндометазон/i],['Восстановление',/штифт/i]]},
 surg:{t:'Удаление зуба',steps:[['Анестезия',/артикаин|ультракаин|убистезин/i],['Иглы и шприц',/иглы стомат|шприц карпул|c-k-ject/i],['Инструменты',/элеватор|люксатор|щипцы для удал/i],['Гемостаз',/альвостаз|альванес|губк|колапол|gelatamp/i],['Шовный материал',/викрил|пролен|мононить|ультрасорб|кетгут/i],['Стерильные расходники',/перчатки хирур|скальпель одноразов|простыня хирур/i]]},
 hyg:{t:'Профессиональная гигиена',steps:[['Air Flow',/air n go|аэр-клинз|air flow/i],['Полировочные пасты',/prophy|clin ?полиш|клин полиш|супер полиш|паста альфа|детатрин/i],['Щетки и чашки',/щетк|чашки для финиш/i],['Фторирование',/фтор|ложки для фтор|enamelast/i],['Индикатор налета',/индикатор зуб|mira/i]]},
 white:{t:'Отбеливание',steps:[['Ретракция',/ретрактор|cheek|оптра ?гейт/i],['Жидкий коффердам',/opaldam|charm dam|жидкий коф|dentto/i],['Отбеливающий гель',/opalescence|отбел/i],['Снижение чувствительности',/enamelast|сенситаб|фтор/i]]},
 crown:{t:'Коронка: слепок и фиксация',steps:[['Ретракционная нить',/ретракционн/i],['Слепочная масса',/zeta|perfit|перфит|ормакит|индурент|occlufast/i],['Временная коронка',/protemp|luxatemp|temp ?bond|es temp/i],['Фиксация',/cement|цемент|maxcem|максцем|вариолинк|ketac|фуджи|цемион/i],['Окклюзия',/артикуляц/i]]}
};
let tool='proto',pk='rest',sel={},shade='A2',isoS='25';
const VITA=[['A1','#f3e7cf'],['A2','#efdcbb'],['A3','#e8cfa5'],['A3.5','#dfc093'],['A4','#d2ad7c'],['B1','#f4ead6'],['B2','#efe0c0'],['B3','#e3cb9b'],['B4','#dcc08c'],['C1','#e6dcc6'],['C2','#dacdb0'],['C3','#cdbf9f'],['C4','#b9a987'],['D2','#e5d8c2'],['D3','#ddcdb1'],['D4','#d6c49f']];
const LAT={A:'[AА]',B:'[BВ]',C:'[CС]',D:'[D]'};
const shadeRx=s=>new RegExp('(^|[^A-Za-zА-Яа-я0-9.])'+LAT[s[0]]+'\\s?'+s.slice(1).replace('.','\\.')+(s.includes('.')?'':'(?![.\\d])'));
const shadeItems=s=>byRx(shadeRx(s),['rest','ortho']);
const ISO=[['06','#f3a6c8','#4a1f33'],['08','#9aa3ab','#fff'],['10','#8e5bd0','#fff'],['15','#ffffff','#111'],['20','#f4d03f','#111'],['25','#e74c3c','#fff'],['30','#3b82f6','#fff'],['35','#22a55a','#fff'],['40','#1d1d1d','#fff']];
const ISOK=ISO.map(x=>x[0]);
function isoOf(n){if(!/file|spread|протайпер|files/i.test(n))return null;const s=n.replace(/\d+\s?mm/gi,' ');const m=s.match(/(?:^|[\s(])(06|08|10|15|20|25|30|35|40)(?:\s?-\s?(40))?(?=[\s)]|$)/);if(!m)return null;if(m[2])return ISOK.slice(ISOK.indexOf(m[1]));return [m[1]]}
isoDots=p=>{const z=isoOf(p.n);return z?'<span class="dots" title="ISO '+z.join(', ')+'">'+z.map(k=>`<i style="background:${ISO.find(x=>x[0]===k)[1]}"></i>`).join('')+'<span class="note" style="margin-left:4px">ISO '+(z.length>1?z[0]+'–'+z[z.length-1]:z[0])+'</span></span>':''};
const mi=p=>`<div class="mi"><span><button class="nm" style="min-height:0" data-open="${p.id}">${esc(pn(p))}</button><br><b>${fmt(p.p)}</b> <span class="note">${p.s>0?'в наличии':'под заказ'}</span></span>${p.s>0?`<button data-inc="${p.id}">+</button>`:''}</div>`;
const CALC=[['Перчатки (врач + ассистент)',4,/перчатки mediok m/i,100],['Маски',2,/^маски 50/i,1],['Шапочки',2,/шапочка-берет/i,1],['Нагрудные салфетки',1,/салфетки ламинир/i,1],['Слюноотсосы',1,/слюноотсосы евронда/i,100],['Валики ватные',4,/валики 1000/i,1000],['Аппликаторы',1,/аппликаторы евронда/i,100],['Бахилы',2,/бахилы в коробке/i,1]];
let cv=ls.get('ms_calc',{ch:2,pt:8,d:24});
function tpanel(){$$('#ttabs .tt').forEach(b=>b.classList.toggle('on',b.dataset.tool===tool));let h='';
 if(tool==='proto'){const pr=PROTO[pk];
  h=`<div class="pick">${Object.entries(PROTO).map(([k,v])=>`<button class="chip${k===pk?' on':''}" data-pk="${k}">${v.t}</button>`).join('')}</div><div class="steps">`+pr.steps.map(([t,rx,cs],i)=>{const it=byRx(rx,cs).filter(p=>p.s>0&&p.p).sort((a,b)=>a.p-b.p).slice(0,4);if(!it.length)return '';const key=pk+i;if(!sel[key]||!it.find(p=>p.id===sel[key]))sel[key]=it[0].id;
   return `<div class="step"><i>${i+1}</i><div><h4>${t}</h4><div class="opts">${it.map(p=>`<button class="opt${sel[key]===p.id?' sel':''}" data-sk="${key}" data-sv="${p.id}">${esc(pn(p))}<small>${fmt(p.p)}</small></button>`).join('')}</div></div></div>`}).join('')+'</div>';
  const ids=pr.steps.map((s,i)=>sel[pk+i]).filter(Boolean),sum=ids.reduce((a,id)=>a+(P.find(p=>p.id===id).p||0),0);
  h+=`<div class="sum"><span>${tr('Набор')} «${tr(pr.t)}»: <b>${fmt(sum)}</b></span><button class="big wa" style="padding:0 22px" data-kit="${ids.join(',')}">Добавить весь протокол в корзину</button></div><p class="note">Выберите вариант на каждом шаге - в набор попадут отмеченные позиции.</p>`}
 if(tool==='vita'){const it=shadeItems(shade);
  h=`<p style="margin:0">Выберите оттенок по шкале VITA classical - покажем все композиты, цементы и материалы этого цвета.</p><div class="shades">${VITA.map(([s,c])=>{const n=shadeItems(s).length;return `<button class="shade${s===shade?' on':''}" style="background:${c}" data-shade="${s}" ${n?'':'disabled'} title="${n}">${s}</button>`}).join('')}</div><h4 style="margin:0 0 8px">${tr('Оттенок')} ${shade}: ${cw(it.length,'товаров')}</h4><div class="mini">${it.map(mi).join('')||'<p class="note">Нет в наличии - менеджер подберет аналог.</p>'}</div>`}
 if(tool==='iso'){const it=P.filter(p=>(isoOf(p.n)||[]).includes(isoS)).sort((a,b)=>((b.s>0)-(a.s>0)));
  h=`<p style="margin:0">Размер по ISO 3630 - цвет ручки как на вашем инструменте. Ассорти 15–40 показываем в каждом размере.</p><div class="iso">${ISO.map(([k,bg,fg])=>`<button class="isob${k===isoS?' on':''}" style="background:${bg};color:${fg}" data-iso="${k}">${k}</button>`).join('')}</div><h4 style="margin:0 0 8px">${tr('Размер')} ${isoS}: ${cw(it.length,'позиций')}</h4><div class="mini">${it.map(mi).join('')}</div>`}
 if(tool==='calc'){const N=cv.ch*cv.pt*cv.d;let total=0;const rows=CALC.map(([t,per,rx,pack])=>{const p=byRx(rx)[0];if(!p)return '';const need=N*per,q=Math.ceil(need/pack),s=q*(p.p||0);total+=s;return `<tr><td>${t}<br><span class="note">${esc(p.n)}</span></td><td class="r">${need.toLocaleString('ru-RU')} ${tr('шт')}</td><td class="r">${q} ${pack===1?tr('шт'):esc(tr(p.u))}</td><td class="r">${fmt(s)}</td></tr>`}).join('');
  h=`<div class="calc"><label>Кресел<input type="number" min="1" data-cv="ch" value="${cv.ch}"></label><label>Пациентов в день на кресло<input type="number" min="1" data-cv="pt" value="${cv.pt}"></label><label>Рабочих дней в месяц<input type="number" min="1" data-cv="d" value="${cv.d}"></label></div><p style="margin:0 0 10px">${N.toLocaleString('ru-RU')} ${tr('приемов в месяц - вот сколько уходит расходников:')}</p><div class="scroll"><table class="ctab"><thead><tr><th>Позиция</th><th class="r">Расход</th><th class="r">К заказу</th><th class="r">Сумма</th></tr></thead><tbody>${rows}</tbody></table></div><div class="sum"><span>В месяц: <b>${fmt(total)}</b></span><button class="big wa" style="padding:0 22px" id="calcAdd">Добавить в корзину</button></div><p class="note">Нормы расхода примерные; фасовку менеджер уточнит при подтверждении. В корзине можно включить ежемесячную поставку.</p>`}
 $('#tpanel').innerHTML=h}
$('#ttabs').addEventListener('click',e=>{const b=e.target.closest('[data-tool]');if(b){tool=b.dataset.tool;tpanel()}});
$('#tpanel').addEventListener('click',e=>{const t=e.target.closest('[data-pk],[data-sk],[data-kit],[data-shade],[data-iso],#calcAdd');if(!t)return;
 if(t.dataset.pk){pk=t.dataset.pk}else if(t.dataset.sk){sel[t.dataset.sk]=+t.dataset.sv}else if(t.dataset.shade){shade=t.dataset.shade}else if(t.dataset.iso){isoS=t.dataset.iso}
 else if(t.dataset.kit){t.dataset.kit.split(',').forEach(id=>cart[id]=(cart[id]||0)+1);cartRender();toast('Протокол добавлен в корзину')}
 else if(t.id==='calcAdd'){const N=cv.ch*cv.pt*cv.d;CALC.forEach(([x,per,rx,pack])=>{const p=byRx(rx)[0];if(p)cart[p.id]=(cart[p.id]||0)+Math.ceil(N*per/pack)});cartRender();toast('Расходники на месяц в корзине')}
 tpanel()});
$('#tpanel').addEventListener('change',e=>{const k=e.target.dataset.cv;if(k){cv[k]=Math.max(1,+e.target.value||1);ls.set('ms_calc',cv);tpanel()}});
tpanel();

/* ---------- TOOTH SCENE ---------- */
const STG=[['Анестезия','Карпульный шприц и Артикаин - зуб «засыпает».','surg','артикаин'],['Препарирование','Бор снимает кариес - остается чистая полость.','bory',''],['Адгезив','Протравка и бонд - материал сцепится с эмалью и дентином.','rest','bond'],['Композит','Полость заполняется композитом нужного оттенка VITA.','rest',''],['Полимеризация','Синий свет лампы отверждает материал за секунды.','equip',''],['Полировка','Диски и полиры возвращают зубу живой блеск.','polish','']];
const DUR=3400;let si=0,hold=0;const sv=$('#tooth');
function stage(i){si=i;sv.setAttribute('class','tray s'+i+' '+Array.from({length:i},(_,k)=>'p'+(k+1)).join(' '));
 $('#stg').innerHTML=STG.map((s,k)=>`<button class="${k===i?'on':''}" style="--dur:${hold?8000:DUR}ms" data-st="${k}">${k+1}. ${tr(s[0])}</button>`).join('');$('#stx').textContent=STG[i][1];$('#rlab').innerHTML='<b>0'+(i+1)+'</b> / 06 · '+esc(tr(STG[i][0]))}
$('#stg').addEventListener('click',e=>{const b=e.target.closest('[data-st]');if(b){hold=1;stage(+b.dataset.st);clearTimeout(stage._h);stage._h=setTimeout(()=>hold=0,8000)}});
$('#stgo').onclick=()=>{const s=STG[si];cat=s[2];$('#q').value=s[3];lim=40;renderCats();render();$('#cats').scrollIntoView({behavior:'smooth'})};
setInterval(()=>{if(!hold&&!document.hidden)stage((si+1)%STG.length)},DUR);stage(0);

const openHash=()=>{const m=location.hash.match(/^#p-(\d+)$/);if(m)openP(+m[1])};
status();contacts();setInterval(status,60000);renderCats();render();cartRender();openHash();window.addEventListener('hashchange',openHash);
}
