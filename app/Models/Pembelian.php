<?php

namespace App\Models;

use App\Exceptions\TransaksiGagal;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Pembelian extends Model
{
    protected $table = 'pembelian';
    protected $primaryKey = 'id_pembelian';

    protected $fillable = ['no_nota', 'tanggal_pembelian', 'total_pembelian', 'id_supplier', 'id_user'];

    protected $casts = ['tanggal_pembelian' => 'date'];

    public function supplier()
    {
        return $this->belongsTo(Supplier::class, 'id_supplier');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'id_user');
    }

    public function detail()
    {
        return $this->hasMany(DetailPembelian::class, 'id_pembelian');
    }

    public function jurnal()
    {
        return $this->hasMany(JurnalPembelian::class, 'id_pembelian');
    }

    /**
     * Catat pembelian bahan baku: simpan nota & detail, tambah stok (harga rata-rata
     * bergerak), lalu buat jurnal Persediaan (D) / Kas (K).
     *
     * @param array{id_supplier:int,no_nota:string,tanggal_pembelian:string,items:array} $data
     */
    public static function catat(array $data, User $user, ?self $lama = null): self
    {
        $sudahAda = self::where('id_supplier', $data['id_supplier'])
            ->where('no_nota', $data['no_nota'])
            ->when($lama, fn ($q) => $q->where('id_pembelian', '!=', $lama->id_pembelian))->exists();
        if ($sudahAda) {
            throw new TransaksiGagal("Nota {$data['no_nota']} sudah pernah dicatat untuk supplier tersebut.");
        }

        return DB::transaction(function () use ($data, $user, $lama) {
            // Edit: tarik kembali stok dari pembelian lama, hapus detail dan jurnalnya, lalu catat ulang.
            if ($lama) {
                foreach ($lama->detail as $d) {
                    BahanBaku::lockForUpdate()->findOrFail($d->id_bahan_baku)->kurangiStok((float) $d->qty, (float) $d->harga_beli);
                }
                $lama->detail()->delete();
                JurnalPembelian::where('id_pembelian', $lama->id_pembelian)->delete();
            }

            $total = collect($data['items'])->sum(fn ($it) => (float) $it['qty'] * (float) $it['harga_beli']);

            $atribut = [
                'no_nota' => $data['no_nota'],
                'tanggal_pembelian' => $data['tanggal_pembelian'],
                'total_pembelian' => $total,
                'id_supplier' => $data['id_supplier'],
            ];

            if ($lama) {
                $lama->update($atribut);
                $pembelian = $lama;
            } else {
                $pembelian = self::create($atribut + ['id_user' => $user->id_user]);
            }

            foreach ($data['items'] as $it) {
                $qty = (float) $it['qty'];
                $harga = (float) $it['harga_beli'];

                $pembelian->detail()->create([
                    'id_bahan_baku' => $it['id_bahan_baku'],
                    'qty' => $qty,
                    'harga_beli' => $harga,
                    'subtotal' => $qty * $harga,
                ]);

                BahanBaku::lockForUpdate()->findOrFail($it['id_bahan_baku'])->tambahStok($qty, $harga);
            }

            JurnalPembelian::create(['id_pembelian' => $pembelian->id_pembelian, 'kode_akun' => Coa::PERSEDIAAN, 'debit' => $total, 'kredit' => 0]);
            JurnalPembelian::create(['id_pembelian' => $pembelian->id_pembelian, 'kode_akun' => Coa::KAS, 'debit' => 0, 'kredit' => $total]);

            return $pembelian;
        });
    }
}
