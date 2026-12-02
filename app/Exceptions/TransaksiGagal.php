<?php

namespace App\Exceptions;

use RuntimeException;

/** Kesalahan aturan bisnis yang pesannya aman ditampilkan ke pengguna. */
class TransaksiGagal extends RuntimeException
{
}
