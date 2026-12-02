<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

/**
 * Master Menu & Resep. Menu tidak dihapus: yang sudah pernah terjual harus tetap ada di riwayat,
 * jadi ketersediaannya diatur lewat status Tersedia / Habis.
 */
class MenuController extends Controller
{
    private const KATEGORI = ['Makanan', 'Minuman', 'Tambahan'];

    public function index(Request $request)
    {
        $cari = trim((string) $request->query('cari'));
        $kategori = in_array($request->query('kategori'), self::KATEGORI, true) ? $request->query('kategori') : null;
        $status = in_array($request->query('status'), ['Tersedia', 'Habis'], true) ? $request->query('status') : null;

        $semua = Menu::with('resep.bahanBaku')->orderBy('nama_menu')->get()->map(fn ($m) => $this->hitung($m));

        $daftarMenu = $semua
            ->when($cari !== '', fn ($c) => $c->filter(fn ($m) => str_contains(mb_strtolower($m->nama_menu), mb_strtolower($cari))))
            ->when($kategori, fn ($c) => $c->where('kategori_menu', $kategori))
            ->when($status, fn ($c) => $c->where('status', $status))
            ->values();

        return view('master.menu', [
            'daftarMenu' => $daftarMenu,
            'totalMenu' => $semua->count(),
            'tanpaResep' => $semua->where('tanpa_resep', true)->count(),
            'cari' => $cari, 'kategori' => $kategori, 'status' => $status,
        ]);
    }

    public function create()
    {
        return view('master.menu-form', ['menuEdit' => null, 'daftarBahan' => BahanBaku::orderBy('nama_bahan_baku')->get()]);
    }

    public function show(Menu $menu)
    {
        return view('master.menu-show', ['menu' => $this->hitung($menu->load('resep.bahanBaku'))]);
    }

    public function edit(Menu $menu)
    {
        return view('master.menu-form', [
            'menuEdit' => $menu->load('resep.bahanBaku'),
            'daftarBahan' => BahanBaku::orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $request->validate($this->aturan());

        DB::transaction(function () use ($validated) {
            $menu = Menu::create($this->dataMenu($validated));
            $this->simpanResep($menu, $validated['resep'] ?? []);
        });

        return redirect()->route('master.menu')->with('pesan_sukses', 'Menu & Resep berhasil disimpan.');
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $request->validate($this->aturan($menu));

        DB::transaction(function () use ($menu, $validated) {
            $menu->update($this->dataMenu($validated));
            $this->simpanResep($menu, $validated['resep'] ?? []);
        });

        return redirect()->route('master.menu')->with('pesan_sukses', 'Menu & Resep berhasil diperbarui.');
    }

    /** Ganti cepat Tersedia ⇄ Habis (menu Habis tidak muncul di form penjualan). */
    public function ubahStatus(Menu $menu)
    {
        $menu->update(['status' => $menu->status === 'Tersedia' ? 'Habis' : 'Tersedia']);

        return back()->with('pesan_sukses', "Menu {$menu->nama_menu} ditandai {$menu->status}.");
    }

    private function aturan(?Menu $menu = null): array
    {
        return [
            'nama_menu' => ['required', 'string', 'max:100', Rule::unique('menu', 'nama_menu')->ignore($menu?->id_menu, 'id_menu')],
            'kategori_menu' => ['required', Rule::in(self::KATEGORI)],
            'harga_jual' => ['required', 'numeric', 'min:0'],
            'status' => ['required', Rule::in(['Tersedia', 'Habis'])],
            'resep' => ['nullable', 'array'],
            'resep.*.id_bahan_baku' => ['required', 'exists:bahan_baku,id_bahan_baku'],
            'resep.*.jumlah_pakai' => ['required', 'numeric', 'min:0.001'],
        ];
    }

    private function dataMenu(array $v): array
    {
        return array_intersect_key($v, array_flip(['nama_menu', 'kategori_menu', 'harga_jual', 'status']));
    }

    /** Ganti seluruh komposisi resep; bahan yang sama di beberapa baris dijumlahkan (unik per menu+bahan). */
    private function simpanResep(Menu $menu, array $baris): void
    {
        $gabung = [];
        foreach ($baris as $r) {
            $gabung[(int) $r['id_bahan_baku']] = ($gabung[(int) $r['id_bahan_baku']] ?? 0) + (float) $r['jumlah_pakai'];
        }

        Resep::where('id_menu', $menu->id_menu)->delete();
        foreach ($gabung as $idBahan => $jumlah) {
            Resep::create(['id_menu' => $menu->id_menu, 'id_bahan_baku' => $idBahan, 'jumlah_pakai' => $jumlah]);
        }
    }

    /** HPP per porsi dari resep (harga rata-rata bahan saat ini) beserta margin. */
    private function hitung(Menu $menu): Menu
    {
        $hpp = $menu->resep->sum(fn ($r) => (float) $r->jumlah_pakai * (float) ($r->bahanBaku->harga_rata_rata ?? 0));
        $harga = (float) $menu->harga_jual;
        $margin = max(0, $harga - $hpp);

        $menu->hpp = $hpp;
        $menu->margin_rp = $margin;
        $menu->margin_persen = $harga > 0 ? round($margin / $harga * 100, 1) : 0;
        $menu->tanpa_resep = $menu->resep->isEmpty();

        return $menu;
    }
}
