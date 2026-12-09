{{-- Logo resmi QRIS: taruh berkasnya di public/img/qris.png (atau .svg). Belum ada: tampil tulisan. --}}
@php $logo = collect(['img/qris.svg', 'img/qris.png'])->first(fn ($p) => is_file(public_path($p))); @endphp
@if($logo)
  <img src="{{ asset($logo) }}" alt="QRIS" class="mx-auto h-10 w-auto max-w-full object-contain">
@else
  <div class="mx-auto inline-block rounded-lg border-2 border-slate-800 px-4 py-1 font-extrabold tracking-widest">QRIS</div>
@endif
