{{--
  Satu-satunya tempat mengelola section: tambah, ganti nama, urutkan, hapus.
  Produk tinggal memilih section ini dari dropdown. Variabel: $sections, $jumlah (jumlah produk per section).
--}}
<details id="kelola-section" class="bg-white rounded-xl shadow mb-5" @if(request('kelola') || old('sections') !== null) open @endif>
  <summary class="cursor-pointer select-none p-4 font-semibold flex items-center justify-between gap-2">
    <span>Kelola section <span class="text-xs font-normal text-gray-500">· {{ count($sections) }} section</span></span>
    <span class="text-xs font-normal text-gray-500">tambah, urutkan, ganti nama</span>
  </summary>
  <form method="POST" action="{{ route('admin.katalog.sections') }}" class="px-4 pb-4 space-y-3" id="form-section">
    @csrf
    <p class="text-xs text-gray-500">Urutan di sini adalah urutan di halaman menu. Ganti nama ikut memindahkan produknya. Produk dari section yang dihapus tampil di "Lainnya".</p>
    <div class="space-y-2" data-list>
      @foreach(old('sections', array_map(fn ($n) => ['lama' => $n, 'nama' => $n], $sections)) as $i => $row)
        <div class="flex items-center gap-1" data-row>
          <input type="hidden" name="sections[{{ $i }}][lama]" value="{{ $row['lama'] ?? '' }}">
          <input name="sections[{{ $i }}][nama]" value="{{ $row['nama'] ?? '' }}" maxlength="40" required class="flex-1 min-w-0 border rounded p-2 text-sm">
          <span class="text-xs text-gray-400 w-8 text-right">{{ $jumlah[$row['lama'] ?? ''] ?? 0 }}</span>
          <button type="button" data-up class="border rounded px-2 py-2 text-sm" aria-label="Naikkan">&#8593;</button>
          <button type="button" data-down class="border rounded px-2 py-2 text-sm" aria-label="Turunkan">&#8595;</button>
          <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
        </div>
      @endforeach
    </div>
    <template><div class="flex items-center gap-1" data-row>
      <input name="sections[__i__][nama]" maxlength="40" required placeholder="Nama section" class="flex-1 min-w-0 border rounded p-2 text-sm">
      <span class="w-8"></span>
      <button type="button" data-up class="border rounded px-2 py-2 text-sm" aria-label="Naikkan">&#8593;</button>
      <button type="button" data-down class="border rounded px-2 py-2 text-sm" aria-label="Turunkan">&#8595;</button>
      <button type="button" data-del class="text-red-600 text-xs px-2">Hapus</button>
    </div></template>
    <button type="button" data-add class="w-full border rounded p-2 text-sm">+ Tambah section</button>
    @if($jumlah['Lainnya'] ?? 0)<p class="text-xs text-orange-700">{{ $jumlah['Lainnya'] }} produk belum punya section. Pilih section-nya di daftar produk di bawah.</p>@endif
    <button class="w-full bg-slate-800 text-white rounded p-2">Simpan section</button>
  </form>
</details>

<script>
// Daftar section: tambah, hapus, dan urutkan sebelum disimpan.
(function () {
  var box = document.getElementById('form-section'); if (!box) return;
  var list = box.querySelector('[data-list]'), tpl = box.querySelector('template'), add = box.querySelector('[data-add]');
  var max = 20, next = 1000;
  function cek() { add.hidden = list.children.length >= max; }
  // Nomor ulang nama isian supaya urutan tersimpan sesuai tampilan.
  function urut() {
    Array.prototype.forEach.call(list.children, function (row, i) {
      row.querySelectorAll('input').forEach(function (el) { el.name = el.name.replace(/\[[^\]]*\]/, '[' + i + ']'); });
    });
    cek();
  }
  add.addEventListener('click', function () {
    list.insertAdjacentHTML('beforeend', tpl.innerHTML.replace(/__i__/g, next++));
    urut(); list.lastElementChild.querySelector('input').focus();
  });
  list.addEventListener('click', function (e) {
    var b = e.target.closest('button'); if (!b) return;
    var row = b.closest('[data-row]');
    if (b.hasAttribute('data-del')) row.remove();
    else if (b.hasAttribute('data-up') && row.previousElementSibling) list.insertBefore(row, row.previousElementSibling);
    else if (b.hasAttribute('data-down') && row.nextElementSibling) list.insertBefore(row.nextElementSibling, row);
    urut();
  });
  urut();
})();
</script>
