<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan aturan bisnis yang pesannya aman ditampilkan ke pengguna. */
class TransaksiGagal extends RuntimeException
{
    public function __construct(string $message = '', public readonly ?string $kolom = null)
    {
        parent::__construct($message);
    }
}
