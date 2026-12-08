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
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:10;background:var(--band)}
.wrap{max-width:1080px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
.bar{position:sticky;top:env(safe-area-inset-top,0px);z-index:5;background:var(--band);border-bottom:1px solid var(--line)}
.bar .wrap{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem .9rem;padding-block:.7rem}
.brand{font:800 1.05rem/1 "Bricolage Grotesque",sans-serif;letter-spacing:.01em;margin-right:auto}
.brand b{color:var(--accent)}
.tabs{display:flex;gap:.35rem;flex-wrap:wrap}
.tabs button,.hg{font:600 .9rem "DM Sans",sans-serif;padding:.45rem .95rem;border-radius:99px;border:1px solid transparent;background:transparent;color:var(--ink);cursor:pointer}
.tabs button[aria-pressed="true"]{background:var(--accent);color:var(--accentink)}
.hg{border-color:var(--line);color:var(--mute)}
.hg[aria-pressed="true"]{border-color:var(--accent);color:var(--accent)}
.tabs button:focus-visible,.q:focus-visible,.hg:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.q{flex:1 1 10rem;min-width:0;max-width:20rem;font:400 .92rem "DM Sans",sans-serif;padding:.5rem .9rem;border-radius:99px;border:1px solid var(--line);background:var(--bg);color:var(--ink)}
.q::placeholder{color:var(--mute)}
.top{padding-block:2rem 0}
.top h1{font:800 clamp(2.3rem,9vw,4rem)/.95 "Bricolage Grotesque",sans-serif;letter-spacing:-.02em;margin:0 0 .9rem;text-wrap:balance}
.top h1 b{color:var(--accent)}
.info{display:flex;flex-wrap:wrap;gap:.35rem 1.2rem;font-size:.95rem;color:var(--mute)}
.info a{color:var(--price);font-weight:600;text-underline-offset:3px}
.hash{display:inline-block;margin-top:.9rem;font:700 .9rem "Bricolage Grotesque",sans-serif;color:var(--accent)}
.grp{padding-top:1.6rem}
.gh{display:flex;align-items:center;justify-content:space-between;gap:.8rem;margin-bottom:.4rem}
.gh h2{display:flex;align-items:baseline;gap:.7rem;flex-wrap:wrap;font:700 1.45rem/1.1 "Bricolage Grotesque",sans-serif;margin:0;text-decoration:underline;text-decoration-color:var(--accent);text-decoration-thickness:3px;text-underline-offset:6px}
.gh h2 span{font:600 .72rem/1 "DM Sans",sans-serif;letter-spacing:.14em;text-transform:uppercase;color:var(--mute);text-decoration:none;display:inline-block}
.arr{display:none;gap:.4rem}
@@media(hover:hover) and (min-width:700px){.arr{display:flex}}
.arr button{width:2.3rem;height:2.3rem;border-radius:50%;border:1px solid var(--line);background:var(--band);color:var(--ink);font:700 1.3rem/1 "DM Sans",sans-serif;cursor:pointer}
.arr button:hover{background:var(--accent);color:var(--accentink);border-color:var(--accent)}
.arr button:focus-visible,.row:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.row{display:flex;align-items:flex-end;gap:.9rem;overflow-x:auto;scroll-snap-type:x mandatory;scroll-padding-inline:16px;padding:6.4rem 16px 1.1rem;margin-inline:-16px;scrollbar-width:thin;scrollbar-color:var(--accent) transparent;-webkit-overflow-scrolling:touch}
.card{flex:0 0 9.6rem;scroll-snap-align:start;position:relative;background:var(--card);border-radius:16px;padding:0 .75rem .9rem;display:flex;flex-direction:column;align-items:center;text-align:center;min-width:0}
.card.lead{flex:0 0 13.5rem;background:var(--card2);padding:0 1rem 1.1rem}
.ph{height:6.4rem;width:100%;margin-top:-3.2rem;display:flex;align-items:flex-end;justify-content:center}
.lead .ph{height:10.4rem;margin-top:-5.6rem}
.ph img{display:block;max-height:100%;max-width:90%;width:auto;height:auto;object-fit:contain;filter:drop-shadow(0 10px 8px var(--shadow))}
.bd{display:flex;flex-direction:column;align-items:center;gap:.3rem;padding-top:.7rem;flex:1;width:100%}
.bd h3{font:700 1rem/1.2 "Bricolage Grotesque",sans-serif;margin:0;text-wrap:balance}
.lead .bd h3{font-size:1.3rem}
.bd p{margin:0;font-size:.82rem;line-height:1.4;color:var(--mute);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.lead .bd p{font-size:.9rem;-webkit-line-clamp:4}
.tag{background:var(--accent);color:var(--accentink);font:700 .66rem/1 "DM Sans",sans-serif;letter-spacing:.08em;text-transform:uppercase;padding:.3rem .5rem;border-radius:4px}
@@media(min-width:700px){.card{flex-basis:11rem}.card.lead{flex-basis:16rem}}
.empty{padding:3rem 0;color:var(--mute);text-align:center}
footer{padding-top:2.5rem;color:var(--mute);font-size:.88rem}
@@media(prefers-reduced-motion:no-preference){.row{scroll-behavior:smooth}.ph img{transition:transform .25s ease}.card:hover .ph img{transform:translateY(-4px) rotate(-2deg)}}
.pr{margin-top:auto;padding-top:.45rem;font:800 1.05rem/1 "Bricolage Grotesque",sans-serif;color:var(--price);font-variant-numeric:tabular-nums}
.ph.flat{height:6.4rem;margin-top:-1.2rem;align-items:center}
.lead .ph.flat{height:10.4rem;margin-top:-1.8rem}
.ph.flat img{border-radius:14px;max-width:100%;filter:none;box-shadow:0 8px 14px -8px var(--shadow)}
body{margin:0}
</style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<nav class="bar" aria-label="Filter menu"><div class="wrap">
<div class="brand">{{ $judul }}</div>
<div class="tabs" role="group" aria-label="Kategori"><button type="button" data-f="all" aria-pressed="true">Semua</button>@foreach($groups as $cat => $list)<button type="button" data-f="{{ \Illuminate\Support\Str::slug($cat) }}" aria-pressed="false">{{ $cat }}</button>@endforeach</div>
<input class="q" id="q" type="search" placeholder="Cari menu" aria-label="Cari menu" autocomplete="off">
</div></nav>
<header class="top"><div class="wrap">
<h1>Menu</h1>
@if($tagline)<p class="info">{{ $tagline }}</p>@endif
<div class="info">
  @if($jam)<span>Jam operasional {{ $jam }}</span>@endif
  @if($maps)<a href="{{ $maps }}" target="_blank" rel="noopener">Lokasi di Google Maps</a>@endif
  @if($ig)<a href="https://www.instagram.com/{{ $ig }}/" target="_blank" rel="noopener">&#64;{{ $ig }}</a>@endif
  @if($email)<span>{{ $email }}</span>@endif
  @if($info)<span>{{ $info }}</span>@endif
</div>
@if($hashtag)<span class="hash">{{ $hashtag }}</span>@endif
</div></header>
<main class="wrap" id="main">
@forelse($groups as $cat => $list)
<section class="grp" data-cat="{{ \Illuminate\Support\Str::slug($cat) }}">
<div class="gh"><h2>{{ $cat }}</h2><div class="arr"><button type="button" data-d="-1" aria-label="Geser kiri">&#8249;</button><button type="button" data-d="1" aria-label="Geser kanan">&#8250;</button></div></div>
<div class="row" tabindex="0">
@foreach($list as $m)
@php
  $file = file_exists(public_path('img/katalog/' . $m->id . '.webp'));
  $cut = $file || ($m->image_url && isset($png[$m->id]));
  $src = $file ? '/img/katalog/' . $m->id . '.webp' : ($m->image_url ?: '/images/no-image.svg');
@endphp
<article class="card{{ $loop->first ? ' lead' : '' }}" data-name="{{ strtolower($m->name . ' ' . $m->description) }}">
  <div class="ph{{ $cut ? '' : ' flat' }}"><img src="{{ $src }}" alt="{{ $m->name }}" loading="lazy" decoding="async"></div>
  <div class="bd">@if(in_array($m->id, $andalan))<span class="tag">Andalan</span>@endif<h3>{{ $m->name }}</h3>@if($m->description)<p>{{ $m->description }}</p>@endif @if($harga)<div class="pr">{{ $rp($m->price) }}</div>@endif</div>
</article>
@endforeach
</div></section>
@empty
<div class="empty">Belum ada menu.</div>
@endforelse
<div class="empty" id="empty" hidden>Menu tidak ditemukan. Coba kata lain.</div>
</main>
<footer><div class="wrap">Menu dan ketersediaan dapat berubah sewaktu-waktu.</div></footer>
<script>
(function(){
var f="all",q=document.getElementById("q"),btns=document.querySelectorAll(".tabs button");
function run(){
  var t=q.value.trim().toLowerCase(),shown=0;
  document.querySelectorAll(".grp").forEach(function(g){
    var ok=(f==="all"||g.dataset.cat===f),n=0;
    g.querySelectorAll(".card").forEach(function(c){var m=ok&&(!t||c.dataset.name.indexOf(t)>-1);c.hidden=!m;if(m)n++;});
    g.hidden=!n;shown+=n;
  });
  document.getElementById("empty").hidden=shown>0;
}
btns.forEach(function(b){b.addEventListener("click",function(){f=b.dataset.f;btns.forEach(function(x){x.setAttribute("aria-pressed",x===b?"true":"false")});run();});});
q.addEventListener("input",run);
document.querySelectorAll(".arr button").forEach(function(b){b.addEventListener("click",function(){var r=b.closest(".grp").querySelector(".row");r.scrollBy({left:(+b.dataset.d)*r.clientWidth*.8,behavior:"smooth"});});});
})();
</script>
</body>
</html>
