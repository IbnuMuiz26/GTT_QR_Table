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
/* Konsep: mengikuti Instagram @gerobaktitiktemu. Krem pucat, oranye logo, huruf hitam tebal, foto produk berlatar putih seperti stiker di atas kartu. */
:root{--bg:#fbf8e4;--card:#ffffff;--ink:#1d1b16;--mute:#625d4c;--line:#e6e0b8;--band:#f6f0c0;--bandink:#1d1b16;--accent:#e2571e;--accentink:#ffffff;--price:#c4440f;--tile:#ffffff}
@@media (prefers-color-scheme:dark){:root:not([data-theme="light"]){--bg:#16140f;--card:#201d15;--ink:#f4efd2;--mute:#b9b294;--line:#363120;--band:#1f1c12;--bandink:#f4efd2;--accent:#ff7a3d;--accentink:#1d1209;--price:#ff9a68;--tile:#ffffff;color-scheme:dark}}
:root[data-theme="dark"]{--bg:#16140f;--card:#201d15;--ink:#f4efd2;--mute:#b9b294;--line:#363120;--band:#1f1c12;--bandink:#f4efd2;--accent:#ff7a3d;--accentink:#1d1209;--price:#ff9a68;--tile:#ffffff;color-scheme:dark}
*{box-sizing:border-box}
body{background:var(--bg);color:var(--ink);font:400 16px/1.5 "DM Sans",system-ui,sans-serif;padding-block:0 3rem}
body::before{content:"";position:fixed;inset:0 0 auto;height:env(safe-area-inset-top,0px);z-index:10;background:var(--band)}
.wrap{max-width:1080px;margin:0 auto;padding-left:max(16px,env(safe-area-inset-left,0px));padding-right:max(16px,env(safe-area-inset-right,0px))}
header.hero{background:var(--band);color:var(--bandink);margin-top:calc(-1 * env(safe-area-inset-top,0px));padding-top:calc(env(safe-area-inset-top,0px) + 2.25rem);padding-bottom:2.25rem}
.hero .k{font:600 .78rem/1 "DM Sans",sans-serif;letter-spacing:.16em;text-transform:uppercase;color:var(--accent)}
.hero h1{font:800 clamp(2.4rem,9vw,4.6rem)/.95 "Bricolage Grotesque",sans-serif;letter-spacing:-.02em;margin:.7rem 0 .9rem;text-wrap:balance}
.hero h1 b{color:var(--accent);font-weight:800}
.hero{border-bottom:1px solid var(--line)}
.info{display:grid;gap:.45rem;margin-top:1.3rem;font-size:.95rem}
.info a{color:var(--price);font-weight:600;text-underline-offset:3px}
.hash{display:inline-block;margin-top:1.1rem;font:700 .9rem "Bricolage Grotesque",sans-serif;color:var(--accent)}
.hero p{max-width:34rem;margin:0;color:var(--mute)}
.meta{display:flex;flex-wrap:wrap;gap:.5rem 1.25rem;margin-top:1.4rem;font-size:.92rem;color:var(--ink)}
.meta span{white-space:nowrap}
.bar{position:sticky;top:env(safe-area-inset-top,0px);z-index:5;background:var(--bg);border-bottom:1px solid var(--line)}
.bar .wrap{display:flex;flex-wrap:wrap;align-items:center;gap:.6rem .9rem;padding-block:.75rem}
.tabs{display:flex;gap:.4rem}
.tabs button{font:600 .95rem "DM Sans",sans-serif;padding:.5rem 1rem;border-radius:99px;border:1px solid var(--line);background:var(--card);color:var(--ink);cursor:pointer}
.tabs button[aria-pressed="true"]{background:var(--accent);border-color:var(--accent);color:var(--accentink)}
.tabs button:focus-visible,.q:focus-visible{outline:3px solid var(--accent);outline-offset:2px}
.q{flex:1 1 11rem;min-width:0;font:400 .95rem "DM Sans",sans-serif;padding:.55rem .9rem;border-radius:99px;border:1px solid var(--line);background:var(--card);color:var(--ink)}
.q::placeholder{color:var(--mute)}
.grp{padding-top:2rem}
.grp h2{display:flex;align-items:baseline;gap:.7rem;flex-wrap:wrap;font:700 1.55rem/1.1 "Bricolage Grotesque",sans-serif;letter-spacing:-.01em;margin:0 0 1rem}
.grp h2 span{font:600 .72rem/1 "DM Sans",sans-serif;letter-spacing:.14em;text-transform:uppercase;color:var(--accentink);background:var(--accent);padding:.32rem .55rem;border-radius:4px}
.grid{display:grid;grid-template-columns:repeat(2,minmax(0,1fr));gap:.9rem}
@@media(min-width:640px){.grid{grid-template-columns:repeat(3,minmax(0,1fr));gap:1.1rem}}
@@media(min-width:900px){.grid{grid-template-columns:repeat(4,minmax(0,1fr))}}
.card{background:var(--card);border:1px solid var(--line);border-radius:14px;overflow:hidden;display:flex;flex-direction:column;min-width:0}
.ph{position:relative;background:var(--tile);aspect-ratio:1/1}
.ph img{display:block;width:100%;height:100%;object-fit:cover}
.tag{position:absolute;left:.55rem;top:.55rem;background:var(--accent);color:var(--accentink);font:700 .7rem/1 "DM Sans",sans-serif;letter-spacing:.08em;text-transform:uppercase;padding:.35rem .5rem;border-radius:4px}
.bd{padding:.8rem .85rem .95rem;display:flex;flex-direction:column;gap:.3rem;flex:1}
.bd h3{font:700 1.02rem/1.2 "Bricolage Grotesque",sans-serif;margin:0;text-wrap:balance}
.bd p{margin:0;font-size:.86rem;line-height:1.4;color:var(--mute);display:-webkit-box;-webkit-line-clamp:3;-webkit-box-orient:vertical;overflow:hidden}
.pr{margin-top:auto;padding-top:.4rem;font:800 1.08rem/1 "Bricolage Grotesque",sans-serif;color:var(--price);font-variant-numeric:tabular-nums}
.empty{padding:3rem 0;color:var(--mute);text-align:center}
footer{padding-top:2.5rem;color:var(--mute);font-size:.88rem}
@@media(prefers-reduced-motion:no-preference){.card{transition:transform .18s ease,border-color .18s}.card:hover{transform:translateY(-3px);border-color:var(--accent)}}
body{margin:0}
:root{padding-top:env(safe-area-inset-top,0px)}
</style>
</head>
<body>
@php $rp = fn ($n) => 'Rp ' . number_format($n, 0, ',', '.'); @endphp
<header class="hero"><div class="wrap">
<div class="k">Menu</div>
<h1>{{ $judul }}</h1>
@if($tagline)<p>{{ $tagline }}</p>@endif
<div class="meta"><span>{{ $count }} menu</span>@if($min && $harga)<span>Mulai {{ $rp($min) }}</span>@endif @if($info)<span>{{ $info }}</span>@endif</div>
@if($jam || $maps || $ig || $email)
<div class="info">
  @if($jam)<div>Jam operasional {{ $jam }}</div>@endif
  @if($maps || $ig)<div>@if($maps)<a href="{{ $maps }}" target="_blank" rel="noopener">Lihat lokasi di Google Maps</a>@endif @if($maps && $ig) · @endif @if($ig)<a href="https://www.instagram.com/{{ $ig }}/" target="_blank" rel="noopener">&#64;{{ $ig }}</a>@endif</div>@endif
  @if($email)<div>{{ $email }}</div>@endif
</div>
@endif
@if($hashtag)<span class="hash">{{ $hashtag }}</span>@endif
</div></header>
<nav class="bar" aria-label="Filter menu"><div class="wrap">
<div class="tabs" role="group" aria-label="Kategori"><button type="button" data-f="all" aria-pressed="true">Semua</button>@foreach($groups as $cat => $list)<button type="button" data-f="{{ \Illuminate\Support\Str::slug($cat) }}" aria-pressed="false">{{ $cat }}</button>@endforeach</div>
<input class="q" id="q" type="search" placeholder="Cari menu" aria-label="Cari menu" autocomplete="off">
</div></nav>
<main class="wrap">
@forelse($groups as $cat => $list)
<section class="grp" data-cat="{{ \Illuminate\Support\Str::slug($cat) }}">
<h2>{{ $cat }}</h2>
<div class="grid">
@foreach($list as $m)
<article class="card" data-name="{{ strtolower($m->name . ' ' . $m->description) }}">
  <div class="ph"><img src="{{ $m->image_url ?: '/images/no-image.svg' }}" alt="{{ $m->name }}" width="480" height="480" loading="lazy" decoding="async">@if(in_array($m->id, $andalan))<span class="tag">Andalan</span>@endif</div>
  <div class="bd"><h3>{{ $m->name }}</h3>@if($m->description)<p>{{ $m->description }}</p>@endif@if($harga)<div class="pr">{{ $rp($m->price) }}</div>@endif</div>
</article>
@endforeach
</div></section>
@empty
<div class="empty">Belum ada menu.</div>
@endforelse
<div class="empty" id="empty" hidden>Menu tidak ditemukan. Coba kata lain.</div>
</main>
<footer><div class="wrap">@if($harga)Harga dalam rupiah. @endif Menu dan ketersediaan dapat berubah sewaktu-waktu.</div></footer>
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
})();
</script>
</body>
</html>
