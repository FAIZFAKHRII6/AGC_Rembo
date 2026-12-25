<?php

namespace App\Http\Controllers;

use App\Models\BahanBaku;
use App\Models\KonversiSatuan;
use App\Models\Menu;
use App\Models\Resep;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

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
        return view('master.menu-form', [
            'menuEdit' => null,
            'daftarBahan' => BahanBaku::with('konversiSatuan')->orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function show(Menu $menu)
    {
        return view('master.menu-show', ['menu' => $this->hitung($menu->load('resep.bahanBaku'))]);
    }

    public function edit(Menu $menu)
    {
        return view('master.menu-form', [
            'menuEdit' => $menu->load(['resep.bahanBaku', 'resep.konversi']),
            'daftarBahan' => BahanBaku::with('konversiSatuan')->orderBy('nama_bahan_baku')->get(),
        ]);
    }

    public function store(Request $request)
    {
        $validated = $this->validasi($request);

        DB::transaction(function () use ($validated) {
            $menu = Menu::create($this->dataMenu($validated));
            $this->simpanResep($menu, $validated['resep'] ?? []);
        });

        return redirect()->route('master.menu')->with('pesan_sukses', 'Menu & Resep berhasil disimpan.');
    }

    public function update(Request $request, Menu $menu)
    {
        $validated = $this->validasi($request, $menu);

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

    private function validasi(Request $request, ?Menu $menu = null): array
    {
        $validated = $request->validate($this->aturan($menu));

        foreach ($validated['resep'] ?? [] as $i => $r) {
            $kId = $r['konversi_satuan_id'] ?? null;
            if ($kId !== null && $kId !== '') {
                $cocok = KonversiSatuan::where('id', (int) $kId)
                    ->where('bahan_baku_id', (int) $r['id_bahan_baku'])
                    ->exists();
                if (! $cocok) {
                    throw ValidationException::withMessages([
                        "resep.{$i}.konversi_satuan_id" => 'Satuan konversi tidak sesuai dengan bahan baku.',
                    ]);
                }
            }
        }

        return $validated;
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
            'resep.*.konversi_satuan_id' => ['nullable', 'integer', 'exists:konversi_satuan,id'],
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
        $konversiIds = collect($baris)->pluck('konversi_satuan_id')->filter()->unique()->all();
        $konversiMap = $konversiIds ? KonversiSatuan::whereIn('id', $konversiIds)->get()->keyBy('id') : collect();

        $gabung = [];
        foreach ($baris as $r) {
            $idBahan = (int) $r['id_bahan_baku'];
            $kId = isset($r['konversi_satuan_id']) && $r['konversi_satuan_id'] !== '' ? (int) $r['konversi_satuan_id'] : null;
            $konversi = $kId ? $konversiMap->get($kId) : null;
            $faktor = (float) ($konversi?->faktor ?? 1);
            $jumlahInput = (float) $r['jumlah_pakai'];
            $jumlahDasar = round($jumlahInput * $faktor, 6);

            if (! isset($gabung[$idBahan])) {
                $gabung[$idBahan] = [
                    'jumlah_pakai' => $jumlahDasar,
                    'konversi_satuan_id' => $kId,
                    'jumlah_input' => $jumlahInput,
                ];
            } else {
                $gabung[$idBahan]['jumlah_pakai'] = round($gabung[$idBahan]['jumlah_pakai'] + $jumlahDasar, 6);
                if ($gabung[$idBahan]['konversi_satuan_id'] === $kId) {
                    $gabung[$idBahan]['jumlah_input'] = round($gabung[$idBahan]['jumlah_input'] + $jumlahInput, 4);
                } else {
                    $gabung[$idBahan]['konversi_satuan_id'] = null;
                    $gabung[$idBahan]['jumlah_input'] = $gabung[$idBahan]['jumlah_pakai'];
                }
            }
        }

        Resep::where('id_menu', $menu->id_menu)->delete();
        foreach ($gabung as $idBahan => $data) {
            Resep::create([
                'id_menu' => $menu->id_menu,
                'id_bahan_baku' => $idBahan,
                'konversi_satuan_id' => $data['konversi_satuan_id'],
                'jumlah_input' => $data['jumlah_input'],
                'jumlah_pakai' => $data['jumlah_pakai'],
            ]);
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
