<?php

namespace App\Http\Controllers;

use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;

class PenggunaController extends Controller
{
    public function index(Request $request)
    {
        $idEdit = (int) $request->query('edit', 0);
        $edit = $idEdit ? User::find($idEdit) : null;

        return view('owner.pengguna', [
            'daftar' => User::orderByRaw("role = 'owner' DESC")->orderBy('name')->get(),
            'edit' => $edit,
            'formTerbuka' => $request->boolean('tambah') || $edit !== null || old('username') !== null,
        ]);
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', 'unique:users,username'],
            'email' => ['required', 'email', 'max:100', 'unique:users,email'],
            'role' => ['required', Rule::in(['owner', 'kasir'])],
            'password' => ['required', 'string', 'min:8', 'max:100'],
        ], $this->pesan());

        User::create(['password' => Hash::make($data['password'])] + $data);

        return redirect()->route('pengguna.index')->with('pesan_sukses', "Pengguna {$data['name']} berhasil ditambahkan.");
    }

    public function update(Request $request, User $pengguna)
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'username' => ['required', 'string', 'max:50', 'alpha_dash', Rule::unique('users', 'username')->ignore($pengguna->id_user, 'id_user')],
            'email' => ['required', 'email', 'max:100', Rule::unique('users', 'email')->ignore($pengguna->id_user, 'id_user')],
            'role' => ['required', Rule::in(['owner', 'kasir'])],
            'password' => ['nullable', 'string', 'min:8', 'max:100'],
        ], $this->pesan());

        if ($pengguna->isOwner() && $data['role'] !== 'owner' && $this->owner_aktif_lain($pengguna) === 0) {
            return back()->withInput()->with('pesan_error', 'Minimal harus ada satu Owner aktif.');
        }

        $pengguna->fill(collect($data)->except('password')->all());
        if (! empty($data['password'])) {
            $pengguna->password = Hash::make($data['password']);
        }
        $pengguna->save();

        return redirect()->route('pengguna.index')->with('pesan_sukses', 'Data pengguna berhasil diperbarui.');
    }

    public function toggle(Request $request, User $pengguna)
    {
        if ($pengguna->is($request->user())) {
            return back()->with('pesan_error', 'Anda tidak bisa menonaktifkan akun sendiri.');
        }
        if ($pengguna->status === 'Aktif' && $pengguna->isOwner() && $this->owner_aktif_lain($pengguna) === 0) {
            return back()->with('pesan_error', 'Minimal harus ada satu Owner aktif.');
        }

        $disetujui = $pengguna->isMenunggu();
        $pengguna->update(['status' => $pengguna->status === 'Aktif' ? 'NonAktif' : 'Aktif']);

        return redirect()->route('pengguna.index')
            ->with('pesan_sukses', "Akun {$pengguna->name} " . ($disetujui ? 'disetujui dan sudah bisa login.' : ($pengguna->status === 'Aktif' ? 'diaktifkan.' : 'dinonaktifkan.')));
    }

    public function bukaKunci(User $pengguna)
    {
        $pengguna->update(['gagal_login' => 0, 'terkunci_pada' => null]);

        return redirect()->route('pengguna.index')->with('pesan_sukses', "Kunci akun {$pengguna->name} dibuka.");
    }

    private function owner_aktif_lain(User $kecuali): int
    {
        return User::where('role', 'owner')->where('status', 'Aktif')->where('id_user', '!=', $kecuali->id_user)->count();
    }

    private function pesan(): array
    {
        return [
            'username.unique' => 'Username tersebut sudah dipakai.',
            'username.alpha_dash' => 'Username hanya boleh huruf, angka, titik-strip, dan garis bawah tanpa spasi.',
            'email.unique' => 'Email tersebut sudah terdaftar.',
            'password.min' => 'Password minimal 8 karakter.',
        ];
    }
}
