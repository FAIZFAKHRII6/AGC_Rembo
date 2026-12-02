<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Isian uang boleh memakai koma ATAU titik sebagai pemisah desimal ("1500,5" atau "1500.5").
 * Aturan: ada koma → koma = desimal, titik = pemisah ribuan ("1.500,50"); titik lebih dari satu = pemisah ribuan
 * ("1.500.000"); satu titik saja = desimal ("1500.5").
 */
class NormalisasiUang
{
    public const KOLOM = ['total', 'harga_jual', 'harga_rata_rata', 'harga_beli', 'harga_satuan', 'nilai_bersih'];

    public function handle(Request $request, Closure $next)
    {
        if (in_array($request->method(), ['POST', 'PUT', 'PATCH'], true)) {
            $request->merge($this->telusuri($request->all()));
        }

        return $next($request);
    }

    private function telusuri(array $data): array
    {
        foreach ($data as $kunci => $nilai) {
            if (is_array($nilai)) {
                $data[$kunci] = $this->telusuri($nilai);
            } elseif (is_string($nilai) && in_array($kunci, self::KOLOM, true)) {
                $data[$kunci] = self::angka($nilai);
            }
        }

        return $data;
    }

    public static function angka(string $teks): string
    {
        $t = preg_replace('/(rp|\s)/i', '', $teks);
        if ($t === '' || ! preg_match('/^[\d.,]+$/', $t)) {
            return $teks;
        }

        if (str_contains($t, ',')) {
            $t = str_replace('.', '', $t);
            $t = str_replace(',', '.', $t);
        } elseif (substr_count($t, '.') > 1) {
            $t = str_replace('.', '', $t);
        }

        return $t;
    }
}
