@extends('layouts.auth')

@section('title', 'Daftar')

@section('kartu')
    @php
        $kelasInput = 'w-full h-11 px-4 rounded-[10px] border border-line bg-surface text-[15px] placeholder:text-[#8A8A8A] focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition';
    @endphp

    <h2 class="mt-4 text-[26px] font-bold text-ink leading-tight tracking-tight">Buat akun baru</h2>
    <p class="mt-1 text-[14px] text-muted leading-relaxed">Akun baru berperan sebagai Kasir dan aktif setelah disetujui Owner.</p>

    @if ($errors->any())
        <div class="mt-3 p-3 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[13px] font-semibold flex items-start gap-2" role="alert">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0 mt-0.5"></i>
            <div>@foreach ($errors->all() as $pesan)<p>{{ $pesan }}</p>@endforeach</div>
        </div>
    @endif

    <form action="{{ route('register') }}" method="POST" class="mt-4 space-y-3.5">
        @csrf
        <div>
            <label for="name" class="block text-[14px] font-medium text-ink mb-1">Nama Lengkap</label>
            <input id="name" type="text" name="name" value="{{ old('name') }}" required autofocus maxlength="100" autocomplete="name" placeholder="Masukkan nama lengkap" class="{{ $kelasInput }}">
        </div>
        <div class="grid sm:grid-cols-2 gap-3.5">
            <div>
                <label for="username" class="block text-[14px] font-medium text-ink mb-1">Username</label>
                <input id="username" type="text" name="username" value="{{ old('username') }}" required minlength="3" maxlength="50" autocomplete="username" placeholder="Contoh: rina.kasir" class="{{ $kelasInput }}">
            </div>
            <div>
                <label for="email" class="block text-[14px] font-medium text-ink mb-1">Email</label>
                <input id="email" type="email" name="email" value="{{ old('email') }}" required maxlength="100" autocomplete="email" placeholder="nama@email.com" class="{{ $kelasInput }}">
            </div>
        </div>
        <div class="grid sm:grid-cols-2 gap-3.5">
            <div>
                <label for="password" class="block text-[14px] font-medium text-ink mb-1">Password</label>
                <input id="password" type="password" name="password" required minlength="8" autocomplete="new-password" placeholder="Minimal 8 karakter" class="{{ $kelasInput }}">
            </div>
            <div>
                <label for="password_confirmation" class="block text-[14px] font-medium text-ink mb-1">Ulangi Password</label>
                <input id="password_confirmation" type="password" name="password_confirmation" required minlength="8" autocomplete="new-password" placeholder="Ulangi password" class="{{ $kelasInput }}">
            </div>
        </div>

        <button type="submit" class="w-full h-11 rounded-[10px] bg-primary-500 hover:bg-primary-600 text-white text-[15px] font-semibold shadow-sm transition-colors">Daftar</button>
    </form>

    <p class="mt-4 text-center text-[15px] text-muted">Sudah punya akun? <a href="{{ route('login') }}" class="font-semibold text-primary-600 hover:underline">Masuk</a></p>
@endsection
