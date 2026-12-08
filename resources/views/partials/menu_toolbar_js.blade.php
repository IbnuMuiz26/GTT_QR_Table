<script>
// Filter section + pencarian, dan buka/tutup form produk baru.
(function () {
  var chips = document.querySelectorAll('[data-filter]'), cari = document.getElementById('cari');
  var btn = document.getElementById('tambah'), form = document.getElementById('form-baru'), kosong = document.getElementById('kosong');
  var aktif = '';
  try { aktif = sessionStorage.getItem('menu-section') || ''; } catch (e) {}
  if (!Array.prototype.some.call(chips, function (c) { return c.dataset.filter === aktif; })) aktif = '';
  function saring() {
    var t = cari.value.trim().toLowerCase(), n = 0;
    document.querySelectorAll('[data-produk]').forEach(function (el) {
      var ok = (!aktif || el.dataset.section === aktif) && el.dataset.produk.indexOf(t) > -1;
      el.style.display = ok ? '' : 'none';
      if (ok) n++;
    });
    chips.forEach(function (c) { c.setAttribute('aria-pressed', c.dataset.filter === aktif ? 'true' : 'false'); });
    kosong.hidden = n > 0;
  }
  chips.forEach(function (c) {
    c.addEventListener('click', function () {
      aktif = c.dataset.filter;
      try { sessionStorage.setItem('menu-section', aktif); } catch (e) {}
      saring();
    });
  });
  cari.addEventListener('input', saring);
  btn.addEventListener('click', function () {
    form.hidden = !form.hidden;
    btn.setAttribute('aria-expanded', form.hidden ? 'false' : 'true');
    btn.textContent = form.hidden ? '+ Produk' : 'Tutup';
    // Section yang sedang dilihat langsung terpilih.
    var sel = form.querySelector('select[name=category]');
    if (!form.hidden && aktif && aktif !== 'Lainnya') sel.value = aktif;
  });
  saring();
})();
</script>
