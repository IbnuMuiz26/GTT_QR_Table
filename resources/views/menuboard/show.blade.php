<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width, initial-scale=1">
<title>Menu - {{ $store->name }}</title>
<meta name="theme-color" content="#F7F7D5">
<style>
:root{--cream:#F7F7D5;--cream-2:#EEEDC2;--cream-3:#E6E4AE;--paper:#FFFFF0;--orange:#CB6F30;--orange-d:#A9561F;--brown:#4E3319;--muted:#8A7A5C;--radius:18px}
*{box-sizing:border-box;margin:0}
html{-webkit-text-size-adjust:100%}
body{font-family:ui-rounded,"Poppins","Nunito","Segoe UI",system-ui,sans-serif;background:var(--paper);color:var(--brown);min-height:100vh;padding-bottom:48px}
header{position:sticky;top:0;z-index:20;background:var(--cream);display:flex;align-items:center;gap:12px;padding:10px 16px;border-bottom:1px solid var(--cream-3)}
.avatar{width:40px;height:40px;border-radius:50%;background:var(--paper);color:var(--orange);padding:7px;flex:none;box-shadow:0 0 0 2px var(--cream-3)}
.avatar svg{width:100%;height:100%;display:block}
.brand{font-weight:800;letter-spacing:.08em;font-size:13px;color:var(--orange);line-height:1.15}
.brand small{display:block;font-weight:600;letter-spacing:.04em;color:var(--muted);font-size:11px}
.spacer{flex:1}
.chip{font-size:12px;font-weight:700;color:var(--orange);border:1.5px solid var(--orange);border-radius:999px;padding:4px 12px;letter-spacing:.06em}
main{max-width:1100px;margin:0 auto}
.note{margin:16px 16px 0;background:var(--cream-2);color:var(--brown);border-radius:14px;padding:12px 16px;font-size:14px;line-height:1.5;white-space:pre-line;border-left:4px solid var(--orange)}
@media (min-width:700px){.note{margin-left:28px;margin-right:28px}}
.nopr .card h4{min-height:0}
.nopr .card .body{padding-bottom:14px}
.nopr .fcard{padding-bottom:20px}
.bar{display:flex;flex-wrap:wrap;align-items:center;justify-content:space-between;gap:12px;padding:18px 16px 6px}
h2.title{font-size:20px;font-weight:700;color:var(--orange);text-decoration:underline;text-decoration-thickness:2px;text-underline-offset:5px}
.search{position:relative;flex:1 1 220px;max-width:340px;min-width:0}
.search input{width:100%;border:0;background:var(--cream-3);border-radius:10px;padding:10px 12px 10px 38px;font:inherit;font-size:14px;color:var(--brown);outline:none}
.search input::placeholder{color:var(--orange-d);opacity:.8}
.search input:focus{box-shadow:0 0 0 2px var(--orange)}
.search svg{position:absolute;left:11px;top:50%;transform:translateY(-50%);width:18px;height:18px;color:var(--orange)}
.railwrap{position:relative}
.rail{display:flex;gap:14px;overflow-x:auto;scroll-snap-type:x mandatory;-webkit-overflow-scrolling:touch;scrollbar-width:none;padding:0 16px 8px}
.rail::-webkit-scrollbar{display:none}
.rail{scroll-padding-inline:16px}
.rail>*{scroll-snap-align:start;flex:none}
.rail.feat{gap:12px;padding-top:62px;padding-bottom:22px;align-items:flex-end}
.rail.feat>*{scroll-snap-align:center}
.rail.feat .sp{flex:none;width:calc(50% - 130px);min-width:0;height:1px}
.fcard{position:relative;width:176px;background:var(--cream-2);border-radius:var(--radius);padding:84px 12px 16px;text-align:center;transition:transform .2s ease,box-shadow .2s ease;transform-origin:50% 100%}
.fcard .ph{position:absolute;left:50%;top:-46px;width:124px;height:124px;margin-left:-62px;border-radius:22px;overflow:hidden;background:var(--cream-3);box-shadow:0 8px 18px rgba(78,51,25,.18)}
.fcard .ph img,.card .ph img{width:100%;height:100%;object-fit:cover;display:block}
.fcard h3{font-size:15px;font-weight:700;line-height:1.25}
.fcard p{font-size:11.5px;color:var(--muted);margin-top:4px;line-height:1.35;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden;min-height:2.7em}
.price{margin-top:8px;font-weight:800;color:var(--orange);font-size:15px}
.price s{font-weight:500;color:var(--muted);font-size:12px;margin-right:6px}
.cat{padding:22px 0 0}
.cat h3.head{font-size:18px;font-weight:700;padding:0 16px 10px;display:flex;align-items:baseline;gap:8px}
.cat h3.head span{font-size:12px;font-weight:600;color:var(--muted)}
.card{width:148px;background:var(--cream);border-radius:var(--radius);overflow:hidden;box-shadow:0 1px 0 var(--cream-3)}
.card .ph{width:100%;aspect-ratio:1/1;background:var(--cream-3);display:flex;align-items:center;justify-content:center}
.card .body{padding:10px 11px 13px}
/* Cutout: foto PNG transparan melayang tanpa kotak */
.fcard.cutc{padding-top:104px}
.fcard .ph.cut{top:-66px;width:156px;height:156px;margin-left:-78px;border-radius:0;overflow:visible;background:none;box-shadow:none}
.fcard .ph.cut img{object-fit:contain;filter:drop-shadow(0 12px 10px rgba(78,51,25,.30))}
.card .ph.cut{background:none;padding:8%}
.card .ph.cut img{object-fit:contain;filter:drop-shadow(0 8px 7px rgba(78,51,25,.28))}
.card h4{font-size:13.5px;font-weight:700;line-height:1.25;min-height:2.5em;display:-webkit-box;-webkit-line-clamp:2;-webkit-box-orient:vertical;overflow:hidden}
.card .price{margin-top:6px;font-size:14px}
.card .price s{display:block;margin:0 0 1px}
.ph .logo{width:46%;color:var(--orange);opacity:.55}
.ph .logo svg{width:100%;display:block}
.arrow{display:none;position:absolute;top:50%;transform:translateY(-50%);width:38px;height:38px;border-radius:50%;border:0;background:var(--paper);color:var(--orange);box-shadow:0 2px 10px rgba(78,51,25,.25);cursor:pointer;z-index:5;align-items:center;justify-content:center}
.arrow svg{width:18px;height:18px}
.arrow.l{left:6px}.arrow.r{right:6px}
@media (hover:hover) and (pointer:fine){.arrow{display:flex}.arrow[hidden]{display:none}}
.empty{text-align:center;color:var(--muted);padding:48px 16px;font-size:14px}
[hidden]{display:none!important}
@media (min-width:700px){.card{width:168px}.fcard{width:196px}.rail.feat .sp{width:calc(50% - 150px)}header{padding:12px 28px}.bar,.cat h3.head{padding-left:28px;padding-right:28px}.rail{padding-left:28px;padding-right:28px;scroll-padding-inline:28px}}
</style>
</head>
<body>
<template id="logo-tpl">@include('partials.gtt_logo')</template>

<header>
  <div class="avatar" id="hdr-logo"></div>
  <div class="brand">GEROBAK TITIKTEMU<small>#BeBetterThanCommonPlace</small></div>
  <div class="spacer"></div>
  <div class="chip">{{ $store->code }}</div>
</header>

<main>
  <div class="note" id="note" hidden></div>
  <section id="sec-feat" hidden>
    <div class="bar"><h2 class="title">Menu Spesial</h2>
      <label class="search"><svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.2" stroke-linecap="round"><circle cx="11" cy="11" r="7"/><path d="m20 20-3.500-3.500"/></svg><input id="q" type="search" placeholder="Cari menu" autocomplete="off"></label>
    </div>
    <div class="railwrap"><div class="rail feat" id="feat"></div></div>
  </section>
  <div id="sec-search-only" class="bar" hidden><h2 class="title">Menu</h2></div>
  <div id="cats"></div>
  <div class="empty" id="none" hidden>Menu tidak ditemukan.</div>
</main>

<script>
const DATA = @json($payload);
const rp = n => 'Rp ' + Number(n).toLocaleString('id-ID');
const tpl = document.getElementById('logo-tpl');
const logo = () => tpl.content.firstElementChild.cloneNode(true);
function el(tag, cls, text){const e=document.createElement(tag); if(cls) e.className=cls; if(text!=null) e.textContent=text; return e}
function photo(m, cls){
  const ph = el('div', cls + (m.cutout && m.image ? ' cut' : ''));
  const fallback = () => { ph.classList.remove('cut'); ph.replaceChildren(); const w = el('div','logo'); w.appendChild(logo()); ph.appendChild(w); };
  if (m.image) { const i = el('img'); i.src = m.image; i.alt = m.name; i.loading = 'lazy'; i.onerror = fallback; ph.appendChild(i); } else fallback();
  return ph;
}
function priceEl(m){ if (!DATA.showPrice) return null; const p = el('div','price'); if (m.promo){ p.appendChild(el('s',null,rp(m.price))); p.appendChild(document.createTextNode(rp(m.promo))); } else p.textContent = rp(m.price); return p; }

document.getElementById('hdr-logo').appendChild(logo());
if (DATA.text) { const n = document.getElementById('note'); n.textContent = DATA.text; n.hidden = false; }
if (!DATA.showPrice) document.body.classList.add('nopr');

function featCard(m){
  const c = el('div','fcard' + (m.cutout && m.image ? ' cutc' : '')); c.dataset.id = m.id;
  c.appendChild(photo(m,'ph'));
  c.appendChild(el('h3',null,m.name));
  c.appendChild(el('p',null,m.description || ''));
  const pr = priceEl(m); if (pr) c.appendChild(pr);
  return c;
}
function card(m){
  const c = el('div','card'); c.appendChild(photo(m,'ph'));
  const b = el('div','body'); b.appendChild(el('h4',null,m.name)); const pr = priceEl(m); if (pr) b.appendChild(pr); c.appendChild(b);
  return c;
}
function withArrows(rail){
  const w = el('div','railwrap'); w.appendChild(rail);
  const mk = (dir, d) => { const b = el('button','arrow '+dir); b.type='button'; b.setAttribute('aria-label', dir==='l'?'Geser kiri':'Geser kanan');
    b.innerHTML = '<svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.600" stroke-linecap="round" stroke-linejoin="round"><path d="'+(dir==='l'?'m15 5-7 7 7 7':'m9 5 7 7-7 7')+'"/></svg>';
    b.onclick = () => rail.scrollBy({left: d*rail.clientWidth*0.8, behavior:'smooth'}); return b; };
  const l = mk('l',-1), r = mk('r',1); w.append(l, r);
  const upd = () => { l.hidden = rail.scrollLeft < 8; r.hidden = rail.scrollLeft + rail.clientWidth >= rail.scrollWidth - 8; };
  rail.addEventListener('scroll', upd, {passive:true}); addEventListener('resize', upd); setTimeout(upd, 0);
  return w;
}

// Efek kartu tengah lebih besar (seperti carousel)
function focusFeat(){
  const rail = document.getElementById('feat'); const mid = rail.getBoundingClientRect(); const cx = mid.left + mid.width/2;
  rail.querySelectorAll('.fcard').forEach(c => {
    const r = c.getBoundingClientRect(); const d = Math.abs(r.left + r.width/2 - cx); const t = Math.max(0, 1 - d/(r.width*1.1));
    c.style.transform = 'scale(' + (0.92 + 0.14*t).toFixed(3) + ')'; c.style.opacity = (0.75 + 0.25*t).toFixed(2);
  });
}
let raf; document.getElementById('feat').addEventListener('scroll', () => { cancelAnimationFrame(raf); raf = requestAnimationFrame(focusFeat); }, {passive:true}); addEventListener('resize', focusFeat);

function render(term){
  const t = (term||'').trim().toLowerCase();
  const list = DATA.menus.filter(m => !t || (m.name+' '+(m.description||'')+' '+m.category).toLowerCase().includes(t));
  const feat = document.getElementById('feat'); feat.replaceChildren();
  const fm = DATA.featured.map(id => list.find(m => m.id === id)).filter(Boolean);
  const secFeat = document.getElementById('sec-feat'), only = document.getElementById('sec-search-only');
  secFeat.hidden = DATA.featured.length === 0; only.hidden = true;
  if (fm.length) {
    const sp = () => { const s = el('div','sp'); return s; };
    feat.append(sp(), ...fm.map(featCard), sp());
    // jangan beri ruang kosong terlalu lebar bila kartu sedikit
    feat.style.justifyContent = fm.length <= 2 ? 'center' : 'flex-start';
  }
  document.getElementById('feat').parentElement.hidden = fm.length === 0;
  const groups = {}; list.forEach(m => (groups[m.category] ||= []).push(m));
  const cats = document.getElementById('cats'); cats.replaceChildren();
  Object.keys(groups).forEach(name => {
    const s = el('section','cat'); const h = el('h3','head',name); h.appendChild(el('span',null,groups[name].length+' menu')); s.appendChild(h);
    const rail = el('div','rail'); groups[name].forEach(m => rail.appendChild(card(m))); s.appendChild(withArrows(rail)); cats.appendChild(s);
  });
  document.getElementById('none').hidden = list.length > 0;
  requestAnimationFrame(() => { const first = feat.querySelector('.fcard'); if (first && !t) { const mid = feat.querySelectorAll('.fcard')[Math.floor((fm.length-1)/2)]; if (mid) feat.scrollLeft = mid.offsetLeft - (feat.clientWidth - mid.offsetWidth)/2; } focusFeat(); });
}
if (!DATA.featured.length) { // tanpa menu spesial: pindahkan kolom cari ke bagian atas
  const bar = document.querySelector('#sec-feat .bar'); const only = document.getElementById('sec-search-only'); only.appendChild(bar.querySelector('.search')); only.hidden = false;
}
const q = document.getElementById('q') || document.querySelector('.search input');
q.addEventListener('input', e => render(e.target.value));
render('');
</script>
</body>
</html>
