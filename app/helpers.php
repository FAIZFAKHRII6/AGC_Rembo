<?php

if (! function_exists('rupiah')) {
    function rupiah($nilai): string
    {
        $n = (float) ($nilai ?? 0);

        return ($n < 0 ? '-' : '') . 'Rp ' . number_format(abs($n), 0, ',', '.');
    }
}

if (! function_exists('angka')) {
    function angka($nilai, int $desimal = 1): string
    {
        return number_format((float) ($nilai ?? 0), $desimal, ',', '.');
    }
}
