{{--
  Pilihan section untuk produk (hanya memilih). Section dibuat dan diatur di panel "Kelola section".
  Variabel: $sections (daftar section), $selected (nilai terpilih|null), $lama (kategori lama di luar daftar|null),
  $kelola (tampilkan pilihan "Tambah / atur section"; matikan di dalam modal edit).
--}}
@once
<script>
// Pilihan "Kelola section…" membuka panel pengelola, lalu mengembalikan pilihan sebelumnya.
function pilihSection(sel) {
    if (sel.value !== '__kelola__') { sel.dataset.sebelum = sel.value; return; }
    sel.value = sel.dataset.sebelum || '';
    var d = document.getElementById('kelola-section');
    if (!d) return;
    d.open = true;
    d.scrollIntoView({ behavior: 'smooth', block: 'start' });
    var tambah = d.querySelector('[data-add]');
    if (tambah) tambah.focus();
}
</script>
@endonce

<select name="category"
        aria-label="Section"
        data-sebelum="{{ $selected ?? '' }}"
        onchange="pilihSection(this)"
        class="w-full border rounded-lg p-2.5 text-sm bg-white"
        required>
  @unless(isset($selected) && $selected !== '')<option value="">Pilih section</option>@endunless
  @foreach($sections as $s)<option value="{{ $s }}" @selected(($selected ?? '') === $s)>{{ $s }}</option>@endforeach
  <option value="Lainnya" @selected(($selected ?? '') === 'Lainnya')>Lainnya</option>
  @if(!empty($lama))<option value="{{ $lama }}" selected>{{ $lama }} (tanpa section)</option>@endif
  @if($kelola ?? true)<option value="__kelola__">+ Tambah / atur section…</option>@endif
</select>
