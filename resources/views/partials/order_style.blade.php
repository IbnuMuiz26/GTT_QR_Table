{{-- Gaya halaman pesan pelanggan (menu, ringkasan, bayar, selesai) --}}
<style>
body{background:#fff7ed !important}
.o-card{background:#fff;border-radius:20px;box-shadow:0 10px 24px -18px rgba(124,45,18,.45)}
.o-hero{border-radius:24px;padding:18px 20px;color:#4e2a10;background:radial-gradient(120% 120% at 100% 0,#fed7aa,#fef3c7 70%)}
.o-chips{position:sticky;top:-16px;z-index:20;display:flex;gap:8px;overflow-x:auto;padding:10px 0;background:#fff7ed;scrollbar-width:none}
.o-chips button{flex:none;border:1px solid #fed7aa;background:#fff;border-radius:999px;padding:8px 14px;font-size:13px;font-weight:600}
.o-kat{scroll-margin-top:56px}
.o-prod{display:flex;flex-direction:column;overflow:hidden;cursor:pointer}
.o-prod img{width:100%;aspect-ratio:1/1;object-fit:cover;background:#ffedd5}
.o-steps{display:flex;gap:6px;margin-bottom:14px;font-size:11px;font-weight:600;color:#9ca3af;text-align:center}
.o-steps span{flex:1;border-top:4px solid #fed7aa;padding-top:5px}
.o-steps span.on{border-color:var(--brand-primary);color:#4e2a10}
.o-gal{display:flex;overflow-x:auto;scroll-snap-type:x mandatory;scrollbar-width:none}
.o-gal img{flex:0 0 100%;width:100%;aspect-ratio:1/1;object-fit:cover;scroll-snap-align:center;background:#ffedd5}
</style>
