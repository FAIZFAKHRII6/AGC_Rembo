<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class CekRole
{
    public function handle(Request $request, Closure $next, string $role)
    {
        if ($request->user()->role !== $role) {
            return redirect()->route('home')
                ->with('pesan_error', 'Halaman tersebut hanya untuk ' . ucfirst($role) . '.');
        }

        return $next($request);
    }
}
