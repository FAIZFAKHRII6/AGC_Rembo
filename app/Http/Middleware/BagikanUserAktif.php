<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\View;

/**
 * Bagikan user yang sedang login ke semua view sebagai $currentUser. Akun yang dinonaktifkan
 * atau dikunci Owner saat sedang login langsung dikeluarkan.
 */
class BagikanUserAktif
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if ($user && (! $user->isAktif() || $user->isTerkunci())) {
            Auth::logout();
            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()->route('login')->with('pesan_error', 'Akun Anda tidak aktif. Hubungi Owner.');
        }

        View::share('currentUser', $user);

        return $next($request);
    }
}
