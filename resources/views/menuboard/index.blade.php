<!doctype html>
<html lang="id"><head><meta charset="utf-8"><meta name="viewport" content="width=device-width, initial-scale=1"><title>Pilih Toko</title>
<style>body{margin:0;font-family:ui-rounded,"Segoe UI",system-ui,sans-serif;background:#FFFFF0;color:#4E3319}header{background:#F7F7D5;padding:14px 16px;font-weight:800;letter-spacing:.08em;color:#CB6F30;font-size:13px}main{max-width:520px;margin:0 auto;padding:20px 16px}h1{font-size:20px;color:#CB6F30;margin:0 0 14px}a{display:flex;justify-content:space-between;align-items:center;background:#F7F7D5;border-radius:14px;padding:14px 16px;margin-bottom:10px;text-decoration:none;color:inherit;font-weight:700}a span{color:#CB6F30;font-size:12px;border:1.5px solid #CB6F30;border-radius:999px;padding:3px 10px;letter-spacing:.06em}</style></head>
<body><header>GEROBAK TITIKTEMU</header><main><h1>Pilih toko</h1>
@forelse($stores as $s)<a href="{{ route('menuboard.show', $s->code) }}">{{ $s->name }}<span>{{ $s->code }}</span></a>@empty<p>Belum ada toko aktif.</p>@endforelse
</main></body></html>
