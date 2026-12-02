<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;

class AkunController extends Controller
{
    /** Arahkan ke dashboard sesuai role user yang login. */
    public function home(Request $request)
    {
        return redirect()->route($request->user()->isOwner() ? 'owner.dashboard' : 'dashboard');
    }
}
