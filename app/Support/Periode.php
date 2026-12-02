<?php

namespace App\Support;

use Carbon\Carbon;
use Illuminate\Http\Request;

/**
 * Periode laporan dari query string: ?periode=hari-ini|minggu-ini|bulan-ini|custom&dari=Y-m-d&sampai=Y-m-d.
 * Default "bulan-ini" = tanggal 1 sampai hari ini.
 */
class Periode
{
    public function __construct(public Carbon $dari, public Carbon $sampai, public string $kode)
    {
    }

    public static function dari(Request $request): self
    {
        $hariIni = today();
        $kode = (string) $request->query('periode', 'bulan-ini');

        if ($kode === 'custom') {
            try {
                $d = Carbon::createFromFormat('Y-m-d', (string) $request->query('dari'))->startOfDay();
                $s = Carbon::createFromFormat('Y-m-d', (string) $request->query('sampai'))->startOfDay();
                if ($d->lte($s)) {
                    return new self($d, $s, 'custom');
                }
            } catch (\Throwable) {
                // jatuh ke default
            }
        }

        return match ($kode) {
            'hari-ini' => new self($hariIni->copy(), $hariIni->copy(), 'hari-ini'),
            'minggu-ini' => new self($hariIni->copy()->startOfWeek(), $hariIni->copy(), 'minggu-ini'),
            default => new self($hariIni->copy()->startOfMonth(), $hariIni->copy(), 'bulan-ini'),
        };
    }

    /** Contoh: "1 – 24 Nov 2026", "28 Okt – 5 Nov 2026", "24 Nov 2026". */
    public function label(): string
    {
        if ($this->dari->isSameDay($this->sampai)) {
            return $this->dari->translatedFormat('j M Y');
        }
        if ($this->dari->isSameMonth($this->sampai)) {
            return $this->dari->format('j') . ' – ' . $this->sampai->translatedFormat('j M Y');
        }
        if ($this->dari->year === $this->sampai->year) {
            return $this->dari->translatedFormat('j M') . ' – ' . $this->sampai->translatedFormat('j M Y');
        }

        return $this->dari->translatedFormat('j M Y') . ' – ' . $this->sampai->translatedFormat('j M Y');
    }

    /** Parameter query untuk mempertahankan periode pada tautan. */
    public function query(): array
    {
        return ['periode' => 'custom', 'dari' => $this->dari->toDateString(), 'sampai' => $this->sampai->toDateString()];
    }
}
