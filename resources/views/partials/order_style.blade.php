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
.o-btn,.o-btn2{display:flex;align-items:center;justify-content:center;gap:6px;width:100%;min-height:50px;padding:12px 16px;border-radius:999px;font-weight:700;border:2px solid var(--brand-primary)}
.o-btn{background:var(--brand-primary);color:#fff}
.o-btn2{background:#fff;color:var(--brand-primary)}
.o-btn:disabled{background:#d1d5db;border-color:#d1d5db}
.o-danger{font-size:14px;color:#dc2626;text-decoration:underline;padding:8px}
.o-step{width:34px;height:34px;border-radius:999px;border:2px solid var(--brand-primary);font-size:18px;line-height:1;font-weight:700;background:#fff;color:var(--brand-primary)}
.o-step.plus{background:var(--brand-primary);color:#fff}
.o-input{width:100%;border:1px solid #fed7aa;border-radius:14px;padding:12px 14px;background:#fff}
.o-search{position:relative;margin-bottom:16px}
.o-search .o-input{display:block;padding-left:42px}
.o-search svg{position:absolute;left:14px;top:50%;transform:translateY(-50%);color:#9ca3af;pointer-events:none}
.o-pick{border:2px solid var(--brand-primary);background:#fff7ed;border-radius:16px}
</style>
