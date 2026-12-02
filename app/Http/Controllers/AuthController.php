<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function showLogin()
    {
        return view('auth.login');
    }

    /** Login memakai username ATAU email + password. */
    public function login(Request $request)
    {
        $data = $request->validate([
            'identifier' => ['required', 'string'],
            'password' => ['required', 'string'],
        ]);

        $kolom = filter_var($data['identifier'], FILTER_VALIDATE_EMAIL) ? 'email' : 'username';
        $user = User::where($kolom, $data['identifier'])->first();
        $kembali = fn (string $pesan) => back()->withInput($request->only('identifier'))->with('pesan_error', $pesan);

        if ($user && $user->isMenunggu()) {
            return $kembali('Akun Anda masih menunggu persetujuan Owner.');
        }
        if ($user && ! $user->isAktif()) {
            return $kembali('Akun Anda dinonaktifkan. Hubungi Owner.');
        }
        if ($user && $user->isTerkunci()) {
            return $kembali('Akun terkunci setelah ' . User::MAKS_GAGAL_LOGIN . ' kali gagal login. Hubungi Owner untuk membuka kunci.');
        }

        if (! Auth::attempt([$kolom => $data['identifier'], 'password' => $data['password']], $request->boolean('remember'))) {
            if ($user) {
                $user->gagal_login++;
                if ($user->gagal_login >= User::MAKS_GAGAL_LOGIN) {
                    $user->terkunci_pada = now();
                }
                $user->save();

                if ($user->isTerkunci()) {
                    return $kembali('Akun terkunci setelah ' . User::MAKS_GAGAL_LOGIN . ' kali gagal login. Hubungi Owner untuk membuka kunci.');
                }
            }

            return $kembali('Username, email, atau password salah. Silakan coba kembali.');
        }

        $user->update(['gagal_login' => 0]);
        $request->session()->regenerate();

        return redirect()->intended(route('home'))
            ->with('pesan_sukses', 'Selamat datang kembali, ' . Auth::user()->name . '!');
    }

    public function showRegister()
    {
        return view('auth.register');
    }

    /**
     * Pendaftaran mandiri: selalu menjadi Kasir berstatus Menunggu. Role tidak bisa dipilih;
     * Owner menyetujui akun di halaman Pengguna.
     */
    public function register(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'min:3', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8', 'max:100', 'confirmed'],
        ], [
            'username.unique' => 'Username tersebut sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, titik-strip, dan garis bawah tanpa spasi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
            'password.confirmed' => 'Konfirmasi password tidak sama.',
        ]);

        User::create([
            'name' => $data['name'], 'username' => $data['username'], 'email' => $data['email'],
            'password' => Hash::make($data['password']), 'role' => 'kasir', 'status' => 'Menunggu',
        ]);

        return redirect()->route('login')
            ->with('pesan_sukses', 'Pendaftaran berhasil. Akun Anda menunggu persetujuan Owner sebelum bisa dipakai login.');
    }

    public function logout(Request $request)
    {
        Auth::logout();
        $request->session()->invalidate();
        $request->session()->regenerateToken();

        return redirect()->route('login')->with('pesan_sukses', 'Anda telah berhasil keluar dari akun.');
    }
}
