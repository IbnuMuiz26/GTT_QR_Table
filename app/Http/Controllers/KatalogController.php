<?php
namespace App\Http\Controllers;

use App\Models\{Menu, MenuImage, Setting, Store};
use App\Support\{CurrentStore, Katalog};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Halaman menu publik (tanpa keranjang/checkout) dan pengaturannya untuk Staff. */
class KatalogController extends Controller
{
    private const KEYS = ['katalog_judul', 'katalog_tagline', 'katalog_jam', 'katalog_hashtag', 'katalog_info'];

    /** Data halaman menu untuk toko aktif (dipakai halaman publik dan pratinjau). */
    private function data(): array
    {
        $store = CurrentStore::store();
        $sections = Katalog::sections();
        $andalan = array_filter(array_map('intval', explode(',', (string) Setting::get('katalog_andalan', ''))));
        $menus = Menu::where('is_available', true)->with('addonGroups.options')->orderBy('category')->get()
            ->sortBy(fn ($m) => [$m->category, in_array($m->id, $andalan) ? 0 : 1, $m->name])->values();
        // Foto PNG transparan yang diunggah lewat halaman Menu (disimpan sebagai image/png) juga tampil cutout.
        $png = MenuImage::whereIn('menu_id', $menus->pluck('id'))->where('slot', 1)->where('mime', 'image/png')->pluck('menu_id')->flip();
        // Cutout otomatis (latar dihapus) dari foto utama: menu_id => waktu dibuat (untuk cache). Menu customer tidak memakainya.
        $cutouts = MenuImage::whereIn('menu_id', $menus->pluck('id'))->where('slot', MenuImage::CUTOUT)->pluck('updated_at', 'menu_id')
            ->map(fn ($t) => $t instanceof \DateTimeInterface ? $t->getTimestamp() : (int) strtotime((string) $t));
        return [
            'png' => $png,
            'cutouts' => $cutouts,
            'store' => $store,
            'judul' => Setting::raw('katalog_judul', 'Gerobak Titik Temu') ?: ($store->name ?? 'Menu'),
            'tagline' => Setting::raw('katalog_tagline', 'Coffee shop'),
            'jam' => Setting::raw('katalog_jam', '09.00 - 24.00 WIB'),
            'links' => Katalog::links(),
            'hashtag' => Setting::raw('katalog_hashtag', '#BeBetterThanCommonPlace'),
            'info' => Setting::raw('katalog_info', ''),
            'harga' => Setting::get('katalog_harga', '0') === '1',
            'andalan' => $andalan,
            // Urutan mengikuti pengaturan Kategori; menu tanpa kategori tampil paling akhir.
            'groups' => $menus->groupBy(fn ($m) => Katalog::sectionOf($m, $sections))
                ->sortBy(fn ($list, $cat) => ($i = array_search($cat, $sections, true)) === false ? count($sections) : $i),
            'count' => $menus->count(),
            'min' => $menus->min('price'),
        ];
    }

    public function show($code = null)
    {
        $store = $code
            ? Store::where('code', strtoupper($code))->where('is_active', true)->firstOrFail()
            : Store::where('is_active', true)->orderBy('id')->firstOrFail();
        CurrentStore::set((int) $store->id);
        abort_if(Setting::get('katalog_on', '1') === '0', 404);
        return view('katalog', $this->data());
    }

    public function form()
    {
        $d = $this->data();
        $d['on'] = Setting::get('katalog_on', '1') !== '0';
        $d['menusAll'] = Menu::where('is_available', true)->orderBy('category')->orderBy('name')->get();
        $d['tab'] = request('tab') === 'section' ? 'section' : 'header';
        $d['sections'] = Katalog::sections();
        $d['jumlah'] = Menu::all()->countBy(fn ($m) => Katalog::sectionOf($m, $d['sections']));
        [$d['buka'], $d['tutup']] = Katalog::hours((string) $d['jam']);
        $d['url'] = route('katalog', ['code' => CurrentStore::code()]);
        return view('admin.katalog', $d);
    }

    /** Sakelar 1 klik: tampil/sembunyikan semua harga (bawaan: disembunyikan). */
    public function toggleHarga()
    {
        $on = Setting::get('katalog_harga', '0') === '1';
        Setting::set('katalog_harga', $on ? '0' : '1');
        return back()->with('ok', $on ? 'Harga disembunyikan.' : 'Harga ditampilkan.');
    }

    public function update(Request $r)
    {
        $d = $r->validate([
            'katalog_judul' => 'nullable|string|max:80',
            'katalog_tagline' => 'nullable|string|max:200',
            'buka' => 'nullable|date_format:H:i|required_with:tutup',
            'tutup' => 'nullable|date_format:H:i|required_with:buka',
            'katalog_hashtag' => 'nullable|string|max:60',
            'katalog_info' => 'nullable|string|max:120',
            'links' => 'nullable|array|max:8',
            'links.*.label' => 'nullable|string|max:40',
            'links.*.url' => 'nullable|string|max:300',
            'andalan' => 'nullable|array',
            'andalan.*' => 'integer',
        ], [
            'buka.required_with' => 'Isi jam buka dan jam tutup (atau kosongkan keduanya).',
            'tutup.required_with' => 'Isi jam buka dan jam tutup (atau kosongkan keduanya).',
            'links.max' => 'Maksimal 8 link.',
        ]);

        $links = [];
        foreach ($d['links'] ?? [] as $row) {
            $label = trim((string) ($row['label'] ?? ''));
            $raw = trim((string) ($row['url'] ?? ''));
            if ($label === '' && $raw === '') continue;
            $url = Katalog::cleanUrl($raw);
            if ($label === '' || !$url) {
                return back()->withErrors(['links' => 'Link "' . ($label ?: $raw) . '" belum lengkap atau alamatnya tidak valid.'])->withInput();
            }
            $links[] = ['label' => $label, 'url' => $url];
        }

        $d['katalog_jam'] = empty($d['buka']) ? '' : str_replace(':', '.', $d['buka'] . ' - ' . $d['tutup']) . ' WIB';
        foreach (self::KEYS as $k) Setting::set($k, trim((string) ($d[$k] ?? '')));
        Setting::set('katalog_links', json_encode($links, JSON_UNESCAPED_UNICODE));
        Setting::set('katalog_on', $r->boolean('katalog_on') ? '1' : '0');
        $ids = Menu::whereIn('id', $d['andalan'] ?? [])->pluck('id')->all();
        Setting::set('katalog_andalan', implode(',', $ids));
        return back()->with('ok', 'Halaman menu disimpan.');
    }

    public function sections(Request $r)
    {
        $d = $r->validate([
            'sections' => 'nullable|array|max:20',
            'sections.*.lama' => 'nullable|string|max:40',
            'sections.*.nama' => 'required|string|max:40|distinct:ignore_case|not_in:' . Katalog::LAINNYA,
        ], [
            'sections.*.nama.required' => 'Nama kategori tidak boleh kosong.',
            'sections.*.nama.distinct' => 'Nama kategori tidak boleh kembar.',
            'sections.*.nama.not_in' => '"Lainnya" sudah dipakai untuk produk tanpa kategori.',
            'sections.max' => 'Maksimal 20 kategori.',
        ]);
        DB::transaction(fn () => Katalog::saveSections(array_values($d['sections'] ?? [])));
        return back()->with('ok', 'Kategori disimpan.');
    }
}
