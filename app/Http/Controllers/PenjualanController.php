<?php

namespace App\Http\Controllers;

use App\Exceptions\TransaksiGagal;
use App\Models\ChannelPenjualan;
use App\Models\Menu;
use App\Models\Pelanggan;
use App\Models\Penjualan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class PenjualanController extends Controller
{
    /** Riwayat penjualan di tempat. */
    public function diTempat()
    {
        return view('penjualan.di-tempat', [
            'penjualan' => Penjualan::channelOnline(false)->with(['pelanggan', 'user'])
                ->latest('tanggal_penjualan')->latest('id_penjualan')->paginate(15),
        ]);
    }

    public function tambahDiTempat()
    {
        return view('penjualan.di-tempat-tambah', [
            'channel' => ChannelPenjualan::where('nama_channel', ChannelPenjualan::DI_TEMPAT)->firstOrFail(),
            'daftarMenu' => Menu::tersedia()->orderBy('nama_menu')->get(),
            'daftarPelanggan' => Pelanggan::orderBy('nama_pelanggan')->get(),
        ]);
    }

    /** Riwayat penjualan online (GoFood/GrabFood/ShopeeFood); form OCR ada di halaman tambah. */
    public function online()
    {
        return view('penjualan.online', [
            'penjualan' => Penjualan::channelOnline()->with(['user', 'channel'])
                ->latest('tanggal_penjualan')->latest('id_penjualan')->paginate(15),
        ]);
    }

    public function tambahOnline()
    {
        return view('penjualan.online-tambah', [
            'daftarChannel' => ChannelPenjualan::aktif()->online()->orderBy('id_channel')->get(),
            'daftarMenu' => Menu::tersedia()->orderBy('nama_menu')->get(),
        ]);
    }

    public function show(Penjualan $penjualan)
    {
        $penjualan->load(['channel', 'pelanggan', 'user', 'detail.menu', 'pemakaian.bahanBaku', 'jurnal']);

        return view('penjualan.show', ['penjualan' => $penjualan, 'online' => $penjualan->isOnline()]);
    }

    public function edit(Penjualan $penjualan)
    {
        $penjualan->load(['channel', 'detail']);
        $idMenu = $penjualan->detail->pluck('id_menu');
        // Menu yang sudah ada di nota tetap bisa dipilih walau statusnya kini Habis.
        $daftarMenu = Menu::where(fn ($q) => $q->where('status', 'Tersedia')->orWhereIn('id_menu', $idMenu))->orderBy('nama_menu')->get();

        if ($penjualan->isOnline()) {
            return view('penjualan.online-tambah', [
                'penjualan' => $penjualan,
                'daftarChannel' => ChannelPenjualan::online()->where(fn ($q) => $q->where('status', 'Aktif')->orWhere('id_channel', $penjualan->id_channel))->orderBy('id_channel')->get(),
                'daftarMenu' => $daftarMenu,
            ]);
        }

        return view('penjualan.di-tempat-tambah', [
            'penjualan' => $penjualan,
            'channel' => $penjualan->channel,
            'daftarMenu' => $daftarMenu,
            'daftarPelanggan' => Pelanggan::orderBy('nama_pelanggan')->get(),
        ]);
    }

    public function update(Request $request, Penjualan $penjualan)
    {
        $penjualan->load('channel');
        $online = $penjualan->isOnline();
        $request->merge(['tipe_channel' => $online ? 'online' : 'di_tempat']);
        $data = $this->validasi($request, $online);

        try {
            Penjualan::catat($data, $request->user(), $penjualan);
        } catch (TransaksiGagal $e) {
            return back()->withInput()->with('pesan_error', $e->getMessage());
        }

        return redirect()->route('penjualan.show', $penjualan)
            ->with('pesan_sukses', "Nota {$penjualan->no_nota} berhasil diperbarui. Stok dan jurnal dihitung ulang otomatis.");
    }

    private function validasi(Request $request, bool $online): array
    {
        return $request->validate([
            'tipe_channel' => ['required', Rule::in(['di_tempat', 'online'])],
            'id_channel' => ['required', 'integer', 'exists:channel_penjualan,id_channel'],
            'id_pelanggan' => ['nullable', 'integer', 'exists:pelanggan,id_pelanggan'],
            'metode_pembayaran' => ['required', Rule::in(array_keys(Penjualan::AKUN_PENERIMAAN))],
            'no_pesanan_channel' => [$online ? 'required' : 'nullable', 'string', 'max:50'],
            'nilai_bersih' => ['nullable', 'numeric', 'min:0'],
            'ocr_teks' => ['nullable', 'string'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.id_menu' => ['required', 'integer', 'exists:menu,id_menu'],
            'items.*.qty' => ['required', 'integer', 'min:1'],
            'items.*.harga_satuan' => ['nullable', 'numeric', 'min:0'],
        ], [
            'items.required' => 'Wajib memilih minimal satu menu pesanan.',
        ]);
    }

    public function store(Request $request)
    {
        $online = $request->input('tipe_channel') === 'online';
        $data = $this->validasi($request, $online);

        try {
            $penjualan = Penjualan::catat($data, $request->user());
        } catch (TransaksiGagal $e) {
            return back()->with('pesan_error', $e->getMessage());
        }

        return redirect()->route($online ? 'penjualan.online' : 'penjualan.di-tempat')
            ->with('pesan_sukses', "Nota {$penjualan->no_nota} berhasil disimpan dan otomatis dijurnal seimbang.");
    }
}
