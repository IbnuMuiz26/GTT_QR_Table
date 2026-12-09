<!doctype html>
<html lang="id">
<head>
<meta charset="utf-8">
<meta name="viewport" content="width=device-width,initial-scale=1,viewport-fit=cover">
<title>{{ $judul }}</title>
<meta name="description" content="Menu {{ $judul }}">
<link rel="preconnect" href="https://fonts.googleapis.com"><link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
<link rel="stylesheet" href="https://fonts.googleapis.com/css2?family=Bricolage+Grotesque:opsz,wght@12..96,500;12..96,700;12..96,800&family=DM+Sans:wght@400;500;600&display=swap">
<style>
/* Konsep: kartu oranye lembut, foto produk tanpa latar keluar dari tepi atas kartu (pop up). Halaman krem-peach, aksen oranye logo. */
:root{--bg:#fff6ee;--band:#ffe2cc;--card:#ffd0aa;--card2:#ffc296;--ink:#2d1607;--mute:#7a4b2a;--line:#f3c9a6;--accent:#e2571e;--accentink:#fff;--price:#b63e0a;--shadow:rgba(110,45,0,.30)}
@@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){--bg:#1b110a;--band:#2a190d;--card:#4a2a15;--card2:#5a3319;--ink:#fff1e4;--mute:#d8b394;--line:#4a2f1d;--accent:#ff8a3d;--accentink:#2b1204;--price:#ffb27d;--shadow:rgba(0,0,0,.5);color-scheme:dark}}
:root[data-theme="dark"]{--bg:#1b110a;--band:#2a190d;--card:#4a2a15;--card2:#5a3319;--ink:#fff1e4;--mute:#d8b394;--line:#4a2f1d;--accent:#ff8a3d;--accentink:#2b1204;--price:#ffb27d;--shadow:rgba(0,0,0,.5);color-scheme:dark}
*{box-sizing:border-box}
body{background:var(--bg);color:var(--ink);font:400 16px/1.5 "DM Sans",system-ui,sans-serif;padding-block:0 3rem}
.wrap{max-width:1080px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
.hero{position:relative;overflow:hidden;text-align:center;background:radial-gradient(120% 90% at 50% 0,#fdfde8,#f5f4cc);color:#4e2a10;border-radius:0 0 32px 32px;padding:calc(1.6rem + env(safe-area-inset-top,0px)) 0 1.5rem;box-shadow:0 14px 28px -20px var(--shadow)}
.hero::before,.hero::after{content:"";position:absolute;border-radius:50%;border:22px solid rgba(201,97,31,.10);width:180px;height:180px}
.hero::before{top:-70px;left:-60px}.hero::after{bottom:-80px;right:-60px}
.hero .wrap{position:relative;z-index:1}
.logo{width:104px;height:104px;margin:0 auto .8rem;padding:17px;border-radius:50%;color:#c9611f;background:#f7f6d2;border:3px solid #fff;box-shadow:0 0 0 3px #c9611f,0 12px 22px -10px rgba(110,45,0,.5)}
.logo svg{display:block;width:100%;height:100%}
.hero h1{margin:0;font:800 clamp(1.9rem,8.5vw,3.2rem)/1 "Bricolage Grotesque",sans-serif;letter-spacing:.02em;text-transform:uppercase;color:#c9611f;text-wrap:balance}
.tagline{margin:.5rem 0 0;font-weight:500}
.hash{display:inline-block;margin-top:.7rem;padding:.35rem .9rem;border-radius:99px;background:#c9611f;color:#fff;font:700 .88rem "Bricolage Grotesque",sans-serif;transform:rotate(-2deg)}
.hours{display:flex;flex-wrap:wrap;justify-content:center;align-items:center;gap:.4rem .6rem;margin-top:1rem;font-weight:600}
.status{display:inline-flex;align-items:center;gap:.4rem;padding:.2rem .65rem;border-radius:99px;background:#fff;font-size:.82rem}
.status::before{content:"";width:.55rem;height:.55rem;border-radius:50%;background:#1f9d55}
.status.off::before{background:#b3472d}
.links{display:flex;flex-wrap:wrap;justify-content:center;gap:.5rem;margin-top:1rem}
.links a{padding:.6rem 1.05rem;border-radius:99px;border:1.5px solid #c9611f;color:#9c4510;background:#fff;font-weight:600;font-size:.9rem;text-decoration:none}
.links a.main{background:#c9611f;color:#fff}
.links a:focus-visible{outline:3px solid #4e2a10;outline-offset:2px}
.info{margin:.8rem 0 0;font-size:.9rem}
.bar{position:sticky;top:env(safe-area-inset-top,0px);z-index:5;background:var(--bg)}
.tabs{display:flex;gap:.4rem;overflow-x:auto;scrollbar-width:none;padding-block:.8rem}
.tabs::-webkit-scrollbar{display:none}
.tabs button{flex:none;font:600 .9rem "DM Sans",sans-serif;padding:.5rem 1rem;border-radius:99px;border:1px solid var(--line);background:transparent;color:var(--ink);cursor:pointer}
.tabs button:first-child{margin-left:auto}.tabs button:last-child{margin-right:auto}
.tabs button[aria-pressed="true"]{background:var(--accent);border-color:var(--accent);color:var(--accentink)}
.tabs button:focus-visible{outline:3px solid var(--accent);outline-offset:-3px}
.grp{padding-top:.6rem;scroll-margin-top:4rem}
.tabs{position:relative}
.gh{display:flex;align-items:center;justify-content:space-between;gap:.8rem;margin-bottom:.4rem}
.gh h2{display:flex;align-items:baseline;gap:.7rem;flex-wrap:wrap;font:700 1.45rem/1.1 "Bricolage Grotesque",sans-serif;margin:0;text-decoration:underline;text-decoration-color:var(--accent);text-decoration-thickness:3px;text-underline-offset:6px}
.gh h2 span{font:600 .72rem/1 "DM Sans",sans-serif;letter-spacing:.14em;text-transform:uppercase;color:var(--mute);text-decoration:none;display:inline-block}
.arr{display:none;gap:.4rem}
@@media(hover:hover) and (min-width:700px){.arr{display:flex}}
.arr button{width:2.3rem;height:2.3rem;border-radius:50%;border:1px solid var(--line);background:var(--band);color:var(--ink);font:700 1.3rem/1 "DM Sans",sans-serif;cursor:pointer}
.arr button:hover{background:var(--accent);color:var(--accentink);border-color:var(--accent)}
.arr button:focus-visible,.row:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.row{position:relative;display:flex;align-items:flex-end;gap:.9rem;overflow-x:auto;scroll-snap-type:x mandatory;padding:8rem 0 1.1rem;margin-inline:-16px;scrollbar-width:none;-webkit-overflow-scrolling:touch}
.row::-webkit-scrollbar{display:none}
.card{flex:0 0 11rem;scroll-snap-align:center;position:relative;background:var(--card);border-radius:16px;padding:0 .75rem .9rem;display:flex;flex-direction:column;align-items:center;text-align:center;min-width:0;transform-origin:50% 100%;will-change:transform}
.card.mid{background:var(--card2);box-shadow:0 12px 22px -12px var(--shadow);z-index:2}
.ph{height:6.4rem;width:100%;margin-top:-3.2rem;display:flex;align-items:flex-end;justify-content:center}
.ph img{display:block;max-height:100%;max-width:90%;width:auto;height:auto;object-fit:contain;filter:drop-shadow(0 10px 8px var(--shadow))}
.bd{display:flex;flex-direction:column;align-items:center;gap:.3rem;padding-top:.7rem;flex:1;width:100%}
.bd h3{font:700 1rem/1.2 "Bricolage Grotesque",sans-serif;margin:0;text-wrap:balance}
.bd p{margin:0;font-size:.82rem;line-height:1.4;color:var(--mute);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.tag{background:var(--accent);color:var(--accentink);font:700 .66rem/1 "DM Sans",sans-serif;letter-spacing:.08em;text-transform:uppercase;padding:.3rem .5rem;border-radius:4px}
@@media(min-width:700px){.card{flex-basis:13rem}}
.empty{padding:3rem 0;color:var(--mute);text-align:center}
footer{padding-top:2.5rem;color:var(--mute);font-size:.88rem}
.pr{margin-top:auto;padding-top:.45rem;font:800 1.05rem/1 "Bricolage Grotesque",sans-serif;color:var(--price);font-variant-numeric:tabular-nums}
[hidden]{display:none!important}
.ph.flat{height:6.4rem;margin-top:-1.2rem;align-items:center}
.ph.flat img{border-radius:14px;max-width:100%;filter:none;box-shadow:0 8px 14px -8px var(--shadow)}
body{margin:0}
.card{cursor:pointer}
.card:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
dialog.det{width:min(26rem,calc(100% - 32px));max-height:88vh;padding:0;border:0;border-radius:22px;background:var(--bg);color:var(--ink);overflow:auto}
dialog.det::backdrop{background:rgba(30,12,0,.6)}
.det-x{position:absolute;top:.6rem;right:.6rem;z-index:2;width:2.4rem;height:2.4rem;border-radius:50%;border:0;background:var(--accent);color:var(--accentink);font-size:1.4rem;line-height:1;cursor:pointer}
.det-gal{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none;background:var(--band)}
.det-gal::-webkit-scrollbar{display:none}
.det-gal img{flex:0 0 100%;width:100%;height:17rem;object-fit:contain;padding:1rem;scroll-snap-align:center}
.det-dots{display:flex;justify-content:center;gap:.3rem;padding-top:.5rem}
.det-dots button{width:1.6rem;height:1.6rem;border:0;background:transparent;padding:0;cursor:pointer}
.det-dots button::before{content:"";display:block;width:.55rem;height:.55rem;margin:auto;border-radius:50%;background:var(--line)}
.det-dots button[aria-current="true"]::before{background:var(--accent)}
.det-bd{padding:.6rem 1.2rem 1.4rem}
.det-bd h3{margin:0 0 .4rem;font:800 1.4rem/1.2 "Bricolage Grotesque",sans-serif}
.det-bd p{margin:0 0 .6rem;color:var(--mute);white-space:pre-line}
.det-bd h4{margin:.8rem 0 .2rem;font-size:.9rem}
.det-bd ul{margin:0;padding-left:1.1rem;font-size:.9rem}
.det-price{font:800 1.2rem "Bricolage Grotesque",sans-serif;color:var(--price)}
</style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<header class="hero"><div class="wrap">
<div class="logo">@include('partials.gtt_logo')</div>
<h1>{{ $judul }}</h1>
@if($tagline)<p class="tagline">{{ $tagline }}</p>@endif
@if($hashtag)<span class="hash">{{ $hashtag }}</span>@endif
@if($jam)<div class="hours"><span>Buka {{ $jam }}</span><span class="status" id="status" data-jam="{{ $jam }}" hidden></span></div>@endif
@if($links)<div class="links">
  @foreach($links as $l)
  <a @class(['main' => $loop->first]) href="{{ $l['url'] }}" target="_blank" rel="noopener">{{ $l['label'] }}</a>
  @endforeach
</div>@endif
@if($info)<p class="info">{{ $info }}</p>@endif
</div></header>
<nav class="bar" aria-label="Kategori menu"><div class="wrap">
<div class="tabs" role="group" aria-label="Kategori">@foreach($groups as $cat => $list)<button type="button" data-f="{{ \Illuminate\Support\Str::slug($cat) }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">{{ $cat }}</button>@endforeach</div>
</div></nav>
<main class="wrap" id="main">
@forelse($groups as $cat => $list)
<section class="grp" data-cat="{{ \Illuminate\Support\Str::slug($cat) }}" id="k-{{ \Illuminate\Support\Str::slug($cat) }}">
<div class="gh"><h2>{{ $cat }}</h2><div class="arr"><button type="button" data-d="-1" aria-label="Geser kiri">&#8249;</button><button type="button" data-d="1" aria-label="Geser kanan">&#8250;</button></div></div>
<div class="row" tabindex="0">
@foreach($list as $m)
@php
  $file = file_exists(public_path('img/katalog/' . $m->id . '.webp'));
  $unggah = $m->image_url && isset($png[$m->id]); // PNG transparan unggahan menggantikan foto bawaan
  $potong = $m->image_url && isset($cutouts[$m->id]); // cutout otomatis dari foto utama (menu customer tetap foto asli)
  $off = $m->hapus_latar === false; // dimatikan lewat centang "Hapus latar di Beranda"
  $cut = !$off && ($file || $unggah || $potong);
  $src = $off ? ($m->image_url ?: '/images/no-image.svg') : ($potong ? '/menu-img/' . $m->id . '/' . \App\Models\MenuImage::CUTOUT . '?v=' . $cutouts[$m->id]
      : ($file && !$unggah ? '/img/katalog/' . $m->id . '.webp' : ($m->image_url ?: '/images/no-image.svg')));
@endphp
@php
  $detail = [
    'nama' => $m->name,
    'ket' => $m->description,
    'harga' => $harga ? $rp($m->price) : null,
    'foto' => array_values(array_filter([$src, $m->image_url_2, $m->image_url_3])),
    'opsi' => $m->addonGroups->map(fn ($g) => [
      'nama' => $g->name,
      'isi' => $g->options->map(fn ($o) => $o->name . ($harga && $o->price > 0 ? ' (+' . $rp($o->price) . ')' : ''))->values(),
    ])->values(),
  ];
@endphp
<article class="card" tabindex="0" role="button" aria-haspopup="dialog" data-detail="{{ json_encode($detail) }}">
  <div class="ph{{ $cut ? '' : ' flat' }}"><img src="{{ $src }}" alt="{{ $m->name }}" loading="lazy" decoding="async"></div>
  <div class="bd">@if(in_array($m->id, $andalan))<span class="tag">Andalan</span>@endif<h3>{{ $m->name }}</h3>@if($m->description)<p>{{ $m->description }}</p>@endif @if($harga)<div class="pr">{{ $rp($m->price) }}</div>@endif</div>
</article>
@endforeach
</div></section>
@empty
<div class="empty">Belum ada menu.</div>
@endforelse
</main>
<dialog class="det" id="det" aria-labelledby="det-nama">
<button type="button" class="det-x" aria-label="Tutup">&times;</button>
<div class="det-gal"></div><div class="det-dots"></div><div class="det-bd"></div>
</dialog>
<footer><div class="wrap">Menu dan ketersediaan dapat berubah sewaktu-waktu.</div></footer>
<script>
(function(){
// Satu kategori tampil sekali waktu; barisnya berputar tanpa ujung dan kartu di tengah membesar.
var btns=document.querySelectorAll(".tabs button");
var rows=[].map.call(document.querySelectorAll(".grp"),function(g){
  var el=g.querySelector(".row");
  var r={g:g,el:el,items:[].slice.call(el.children),n:0,period:0,timer:0,raf:0};
  el.addEventListener("scroll",function(){
    cancelAnimationFrame(r.raf);r.raf=requestAnimationFrame(function(){pop(r)});
    clearTimeout(r.timer);r.timer=setTimeout(function(){wrap(r)},120);
  },{passive:true});
  return r;
});
function center(r,c){return c.offsetLeft+c.offsetWidth/2-r.el.clientWidth/2;}
function nearest(r){
  var best=0,d=Infinity;
  [].forEach.call(r.el.children,function(c,i){var x=Math.abs(center(r,c)-r.el.scrollLeft);if(x<d){d=x;best=i;}});
  return best;
}
function pop(r){
  var mid=nearest(r);
  [].forEach.call(r.el.children,function(c,i){
    var t=Math.max(0,1-Math.abs(center(r,c)-r.el.scrollLeft)/c.offsetWidth);
    c.style.transform="scale("+(0.86+0.32*t).toFixed(3)+")";
    c.classList.toggle("mid",i===mid);
  });
}
// Setelah geseran berhenti, lompat (tak terlihat) kembali ke salinan tengah.
function wrap(r){
  if(!r.period)return;
  var i=nearest(r),to=r.n+(i%r.n);
  if(i!==to){r.el.scrollLeft+=(to-i)*(r.period/r.n);pop(r);}
}
function build(r){
  var list=r.items;
  r.period=0;r.n=0;
  r.el.replaceChildren.apply(r.el,list);
  r.el.style.paddingInline="";r.el.style.justifyContent="";
  if(!list.length)return;
  list.forEach(function(c){c.style.transform="";});
  if(list.length<2){r.el.style.justifyContent="center";pop(r);return;}
  // Satu set harus lebih lebar dari layar; menu yang sedikit diulang.
  var step=list[1].offsetLeft-list[0].offsetLeft;
  var reps=Math.max(1,Math.ceil((r.el.clientWidth+step)/(step*list.length)));
  var set=[];for(var k=0;k<reps;k++)set=set.concat(list);
  var seen=[];
  var all=set.concat(set,set).map(function(c,i){
    if(i>=set.length&&i<set.length+list.length)return c;
    var d=c.cloneNode(true);d.setAttribute("aria-hidden","true");d.tabIndex=-1;return d;
  });
  r.el.replaceChildren.apply(r.el,all);
  r.n=set.length;r.period=all[r.n].offsetLeft-all[0].offsetLeft;
  r.el.scrollLeft=center(r,all[r.n]);
  pop(r);
}
function run(){
  rows.forEach(build);
}
// Status buka/tutup menurut jam WIB; dilewati bila format jam tidak dikenali.
function status(){
  var el=document.getElementById("status");if(!el)return;
  var m=el.dataset.jam.match(/(\d{1,2})[.:](\d{2})\s*[-–]\s*(\d{1,2})[.:](\d{2})/);
  if(!m||/[ap]\.?m/i.test(el.dataset.jam))return;
  var d=new Date(),now=((d.getUTCHours()+7)%24)*60+d.getUTCMinutes();
  var a=m[1]*60+ +m[2],z=m[3]*60+ +m[4];
  var open=a<z?now>=a&&now<z:now>=a||now<z;
  el.textContent=open?"Sedang buka":"Sedang tutup";el.classList.toggle("off",!open);el.hidden=false;
}
status();
btns.forEach(function(b){b.addEventListener("click",function(){pilih=b.dataset.f;ikuti();document.getElementById("k-"+b.dataset.f).scrollIntoView({behavior:"smooth"});});});
document.querySelectorAll(".arr button").forEach(function(b){b.addEventListener("click",function(){
  var el=b.closest(".grp").querySelector(".row"),c=el.children;if(c.length<2)return;
  el.scrollBy({left:(+b.dataset.d)*(c[1].offsetLeft-c[0].offsetLeft),behavior:"smooth"});
});});
var w=innerWidth;addEventListener("resize",function(){if(innerWidth!==w){w=innerWidth;run();}});
run();
// Semua kategori tersusun ke bawah; tab mengikuti bagian yang sedang dilihat.
var aktif="",pilih="";
// Pilihan tab dipertahankan sampai pengunjung menggeser sendiri (bagian bawah tak bisa naik sampai atas).
["touchstart","wheel","keydown"].forEach(function(t){addEventListener(t,function(e){if(!e.target.closest||!e.target.closest(".tabs"))pilih="";},{passive:true});});
function ikuti(){
  var cur=rows.length?rows[0].g:null;
  rows.forEach(function(r){if(r.g.getBoundingClientRect().top<innerHeight*0.4)cur=r.g;});
  if(rows.length&&innerHeight+scrollY>=document.documentElement.scrollHeight-4)cur=rows[rows.length-1].g;
  var cat=pilih||(cur&&cur.dataset.cat);
  if(!cat||cat===aktif)return;
  aktif=cat;
  btns.forEach(function(x){
    var on=x.dataset.f===aktif;x.setAttribute("aria-pressed",on?"true":"false");
    if(on)x.parentNode.scrollTo({left:x.offsetLeft-(x.parentNode.clientWidth-x.offsetWidth)/2,behavior:"smooth"});
  });
}
addEventListener("scroll",ikuti,{passive:true});ikuti();
})();
</script>
<script>
(function(){
// Ketuk kartu menu untuk melihat detail dan foto (maksimal 3, bisa digeser).
var dlg=document.getElementById("det"),gal=dlg.querySelector(".det-gal"),dots=dlg.querySelector(".det-dots"),bd=dlg.querySelector(".det-bd");
function el(t,c,x){var e=document.createElement(t);if(c)e.className=c;if(x)e.textContent=x;return e;}
function tandai(){var i=Math.round(gal.scrollLeft/(gal.clientWidth||1));[].forEach.call(dots.children,function(d,k){d.setAttribute("aria-current",k===i?"true":"false")});}
function buka(card){
  var d=JSON.parse(card.dataset.detail);
  gal.replaceChildren();dots.replaceChildren();bd.replaceChildren();
  d.foto.forEach(function(src,i){
    var im=el("img");im.src=src;im.alt=d.nama+" "+(i+1);gal.appendChild(im);
    if(d.foto.length>1){var b=el("button");b.type="button";b.setAttribute("aria-label","Foto "+(i+1));b.onclick=function(){gal.scrollTo({left:i*gal.clientWidth,behavior:"smooth"})};dots.appendChild(b);}
  });
  var h=el("h3",null,d.nama);h.id="det-nama";bd.appendChild(h);
  if(d.ket)bd.appendChild(el("p",null,d.ket));
  if(d.harga)bd.appendChild(el("div","det-price",d.harga));
  d.opsi.forEach(function(g){
    if(!g.isi.length)return;
    bd.appendChild(el("h4",null,g.nama));
    var u=el("ul");g.isi.forEach(function(o){u.appendChild(el("li",null,o))});bd.appendChild(u);
  });
  dlg.showModal();document.documentElement.style.overflow="hidden";
  dlg.scrollTop=0;gal.scrollLeft=0;tandai();
}
document.addEventListener("click",function(e){var c=e.target.closest(".card");if(c)buka(c);});
document.addEventListener("keydown",function(e){if((e.key==="Enter"||e.key===" ")&&e.target.classList.contains("card")){e.preventDefault();buka(e.target);}});
gal.addEventListener("scroll",tandai,{passive:true});
dlg.querySelector(".det-x").onclick=function(){dlg.close()};
dlg.addEventListener("click",function(e){if(e.target===dlg)dlg.close();});
dlg.addEventListener("close",function(){document.documentElement.style.overflow="";});
})();
</script>
</body>
</html>
