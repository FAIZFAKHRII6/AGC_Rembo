<?php

namespace App\Http\Controllers;

use App\Models\ChannelPenjualan;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class ChannelController extends Controller
{
    public function index(Request $request)
    {
        $idEdit = (int) $request->query('edit', 0);
        $channelEdit = $idEdit ? ChannelPenjualan::find($idEdit) : null;

        $lihat = ($idLihat = (int) $request->query('lihat', 0)) ? ChannelPenjualan::find($idLihat) : null;

        return view('master.channel', [
            'lihat' => $lihat,
            'daftarChannel' => ChannelPenjualan::withCount('penjualan')->orderBy('id_channel')->get(),
            'channelEdit' => $channelEdit,
            'editTidakDitemukan' => $idEdit && ! $channelEdit,
        ]);
    }

    public function store(Request $request)
    {
        $data = $this->validasi($request);
        ChannelPenjualan::create($data);

        return redirect()->route('channel.index')->with('pesan_sukses', 'Channel penjualan berhasil ditambahkan.');
    }

    public function update(Request $request, ChannelPenjualan $channel)
    {
        // Channel "Di Tempat" dipakai logika sistem: namanya, statusnya, dan komisinya (0%) dikunci.
        if ($channel->isDiTempat()) {
            return redirect()->route('channel.index')
                ->with('pesan_error', 'Channel "Di Tempat" bawaan sistem dan tidak dapat diubah.');
        }

        $channel->update($this->validasi($request, $channel));

        return redirect()->route('channel.index')->with('pesan_sukses', 'Channel penjualan berhasil diperbarui.');
    }

    private function validasi(Request $request, ?ChannelPenjualan $channel = null): array
    {
        return $request->validate([
            'nama_channel' => ['required', 'string', 'max:50',
                Rule::unique('channel_penjualan', 'nama_channel')->ignore($channel?->id_channel, 'id_channel')],
            'status' => ['required', Rule::in(['Aktif', 'NonAktif'])],
            'persen_komisi' => ['required', 'numeric', 'min:0', 'max:100'],
        ], [
            'nama_channel.unique' => 'Nama channel tersebut sudah terdaftar.',
        ]);
    }
}
