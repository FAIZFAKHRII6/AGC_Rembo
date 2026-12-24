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
    public function diTempat(Request $request)
    {
        $status = $request->query('status');
        if (! in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
            $status = null;
        }

        return view('penjualan.di-tempat', [
            'penjualan' => Penjualan::channelOnline(false)->with(['pelanggan', 'user'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('tanggal_penjualan')->latest('id_penjualan')
                ->paginate(15)->withQueryString(),
            'status' => $status,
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
    public function online(Request $request)
    {
        $status = $request->query('status');
        if (! in_array($status, ['menunggu', 'terverifikasi', 'ditolak'], true)) {
            $status = null;
        }

        return view('penjualan.online', [
            'penjualan' => Penjualan::channelOnline()->with(['user', 'channel'])
                ->when($status, fn ($q) => $q->where('status', $status))
                ->latest('tanggal_penjualan')->latest('id_penjualan')
                ->paginate(15)->withQueryString(),
            'status' => $status,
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
        $penjualan->load(['channel', 'pelanggan', 'user', 'verifikator', 'detail.menu', 'pemakaian.bahanBaku', 'jurnal']);

        return view('penjualan.show', ['penjualan' => $penjualan, 'online' => $penjualan->isOnline()]);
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
            if ($e->kolom) {
                return back()->withInput()->withErrors([$e->kolom => $e->getMessage()]);
            }

            return back()->withInput()->with('pesan_error', $e->getMessage());
        }

        return redirect()->route($online ? 'penjualan.online' : 'penjualan.di-tempat')
            ->with('pesan_sukses', "Nota {$penjualan->no_nota} tersimpan. Menunggu verifikasi Owner.");
    }
}
