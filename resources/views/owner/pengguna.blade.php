@extends('layouts.app')

@section('title', 'Pengguna')
@section('breadcrumb', 'Owner / Pengaturan / Pengguna')

@section('content')
    @php($terkunci = $daftar->filter->isTerkunci())

    <div class="flex items-start justify-between mb-5">
        <div>
            <h2 class="text-[26px] font-bold text-ink">Pengguna</h2>
            <p class="text-[14px] text-muted mt-1">Kelola akun Owner dan Kasir. Atribut User: Username, Email, Password, Role.</p>
        </div>
        @unless ($formTerbuka)
            <a href="{{ route('pengguna.index', ['tambah' => 1]) }}" class="h-10 px-5 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold inline-flex items-center gap-2"><i data-lucide="plus" class="w-4 h-4"></i> Tambah Pengguna</a>
        @endunless
    </div>

    @php($menunggu = $daftar->filter->isMenunggu())
    @if ($menunggu->isNotEmpty())
        <div class="mb-3 p-4 rounded-btn bg-primary-50 border border-primary-100 text-primary-600 text-[14px] flex items-center gap-3">
            <i data-lucide="user-plus" class="w-5 h-5 shrink-0"></i>
            <span><b>{{ $menunggu->count() }} akun</b> baru mendaftar dan menunggu persetujuan Anda: {{ $menunggu->pluck('name')->join(', ', ' dan ') }}.</span>
        </div>
    @endif

    @foreach ($terkunci as $u)
        <div class="mb-3 p-4 rounded-btn bg-secondary-50 border border-secondary-700/20 text-secondary-700 text-[14px] flex items-center gap-3">
            <i data-lucide="lock" class="w-5 h-5 shrink-0"></i>
            <span>Akun <b>{{ $u->name }}</b> terkunci setelah {{ \App\Models\User::MAKS_GAGAL_LOGIN }} kali gagal login pada {{ $u->terkunci_pada->translatedFormat('j M Y, H:i') }}.</span>
            <form action="{{ route('pengguna.buka-kunci', $u->id_user) }}" method="POST" class="ml-auto">@csrf
                <button class="px-3 py-1.5 rounded-btn bg-secondary-700 text-white text-[12px] font-bold">Buka Kunci</button>
            </form>
        </div>
    @endforeach

    @if ($formTerbuka)
        <form action="{{ $edit ? route('pengguna.update', $edit->id_user) : route('pengguna.store') }}" method="POST" class="bg-surface border border-line rounded-card p-6 mb-6">
            @csrf
            @if ($edit) @method('PUT') @endif
            <h3 class="text-[18px] font-bold text-ink mb-4">{{ $edit ? 'Ubah Pengguna' : 'Tambah Pengguna' }}</h3>
            <div class="grid grid-cols-3 gap-5">
                <div>
                    <label for="name" class="text-[13px] font-bold text-ink">Nama Lengkap</label>
                    <input id="name" name="name" value="{{ old('name', $edit?->name) }}" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="username" class="text-[13px] font-bold text-ink">Username</label>
                    <input id="username" name="username" value="{{ old('username', $edit?->username) }}" maxlength="50" required autocomplete="off" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="email" class="text-[13px] font-bold text-ink">Email</label>
                    <input id="email" name="email" type="email" value="{{ old('email', $edit?->email) }}" maxlength="100" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
                <div>
                    <label for="role" class="text-[13px] font-bold text-ink">Role</label>
                    <select id="role" name="role" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" disabled>
                        @foreach (['kasir' => 'Kasir', 'owner' => 'Owner'] as $k => $l)<option value="{{ $k }}" @selected(old('role', $edit?->role ?? 'kasir') === $k)>{{ $l }}</option>@endforeach
                    </select>
                </div>
                <div class="col-span-2">
                    <label for="password" class="text-[13px] font-bold text-ink">Password {{ $edit ? '(kosongkan bila tidak diganti)' : '' }}</label>
                    <input id="password" name="password" type="password" minlength="8" autocomplete="new-password" @required(! $edit) placeholder="Minimal 8 karakter" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>
            <div class="flex justify-end gap-3 mt-5">
                <a href="{{ route('pengguna.index') }}" class="px-5 h-10 inline-flex items-center rounded-btn border border-line text-[14px] font-semibold">Batal</a>
                <button type="submit" class="px-6 h-10 rounded-btn bg-primary-500 hover:bg-primary-600 text-white text-[14px] font-semibold">{{ $edit ? 'Simpan Perubahan' : 'Simpan Pengguna' }}</button>
            </div>
        </form>
    @endif

    <div class="bg-surface border border-line rounded-card overflow-hidden">
        <table class="w-full text-left">
            <thead class="bg-subtle text-[12px] font-semibold text-muted uppercase">
                <tr><th class="px-5 py-3">Nama / Username</th><th class="px-5 py-3">Email</th><th class="px-5 py-3">Role</th><th class="px-5 py-3">Status</th><th class="px-5 py-3 text-right">Aksi</th></tr>
            </thead>
            <tbody class="divide-y divide-line text-[14px]">
                @foreach ($daftar as $u)
                    @php($status = $u->labelStatus())
                    <tr class="h-[60px] hover:bg-page/50">
                        <td class="px-5">
                            <p class="font-semibold text-ink">{{ $u->name }} @if ($u->is(auth()->user()))<span class="ml-1 text-[11px] text-muted font-normal">(Anda)</span>@endif</p>
                            <p class="text-[12px] text-muted">{{ $u->username }}</p>
                        </td>
                        <td class="px-5 text-muted">{{ $u->email }}</td>
                        <td class="px-5"><span @class(['px-3 py-0.5 rounded-full text-[12px] font-semibold', 'bg-primary-50 text-primary-600' => $u->isOwner(), 'bg-subtle text-ink' => ! $u->isOwner()])>{{ $u->isOwner() ? 'Owner' : 'Kasir' }}</span></td>
                        <td class="px-5"><span @class(['px-3 py-0.5 rounded-full text-[12px] font-bold', 'bg-success-50 text-success-700' => $status === 'Aktif', 'bg-secondary-50 text-secondary-700' => $status === 'Terkunci', 'bg-primary-50 text-primary-600' => $status === 'Menunggu', 'bg-subtle text-muted' => $status === 'Non-Aktif'])>{{ $status }}</span></td>
                        <td class="px-5">
                            <div class="flex justify-end gap-2">
                                <a href="{{ route('pengguna.index', ['edit' => $u->id_user]) }}" class="px-3 py-1.5 rounded-btn border border-line text-[12px] font-bold hover:bg-subtle">Ubah</a>
                                @if ($u->isTerkunci())
                                    <form action="{{ route('pengguna.buka-kunci', $u->id_user) }}" method="POST">@csrf<button class="px-3 py-1.5 rounded-btn border border-secondary-700/30 text-secondary-700 text-[12px] font-bold hover:bg-secondary-50">Buka Kunci</button></form>
                                @endif
                                @unless ($u->is(auth()->user()))
                                    @php($aksi = $u->isMenunggu() ? 'Setujui' : ($u->isAktif() ? 'Nonaktifkan' : 'Aktifkan'))
                                    <form action="{{ route('pengguna.toggle', $u->id_user) }}" method="POST" onsubmit="return confirm('{{ $aksi }} akun {{ $u->name }}?')">@csrf
                                        <button class="px-3 py-1.5 rounded-btn border text-[12px] font-bold {{ $u->isAktif() ? 'border-danger-700/20 text-danger-700 hover:bg-danger-50' : ($u->isMenunggu() ? 'border-primary-500 bg-primary-500 text-white hover:bg-primary-600' : 'border-line hover:bg-subtle') }}">{{ $aksi }}</button>
                                    </form>
                                @endunless
                            </div>
                        </td>
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
@endsection
