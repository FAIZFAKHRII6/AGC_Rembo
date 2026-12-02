@extends('layouts.auth')

@section('title', 'Masuk')

@section('kartu')
    <h2 class="mt-5 text-[28px] font-bold text-ink leading-tight tracking-tight">Selamat datang kembali</h2>
    <p class="mt-1.5 text-[15px] text-muted leading-relaxed">Masuk untuk melanjutkan. Menu akan menyesuaikan peran kamu (Kasir atau Owner).</p>

    @if (session('pesan_sukses'))
        <div class="mt-4 p-3 rounded-btn bg-success-50 border border-success-700/20 text-success-700 text-[13px] font-semibold flex items-center gap-2">
            <i data-lucide="check-circle" class="w-4 h-4 shrink-0"></i><span>{{ session('pesan_sukses') }}</span>
        </div>
    @endif
    @if (session('pesan_error') || $errors->any())
        <div class="mt-4 p-3 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[13px] font-semibold flex items-center gap-2" role="alert">
            <i data-lucide="alert-circle" class="w-4 h-4 shrink-0"></i><span>{{ session('pesan_error') ?? $errors->first() }}</span>
        </div>
    @endif

    <form action="{{ route('login') }}" method="POST" class="mt-5 space-y-4">
        @csrf
        <div>
            <label for="identifier" class="block text-[15px] font-medium text-ink mb-1.5">Username atau Email</label>
            <input id="identifier" type="text" name="identifier" value="{{ old('identifier') }}" required autofocus autocomplete="username"
                   placeholder="Masukkan username"
                   class="w-full h-11 px-4 rounded-[10px] border border-line bg-surface text-[15px] placeholder:text-[#8A8A8A] focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition">
        </div>

        <div>
            <label for="password" class="block text-[15px] font-medium text-ink mb-1.5">Password</label>
            <input id="password" type="password" name="password" required autocomplete="current-password"
                   placeholder="Masukkan password"
                   class="w-full h-11 px-4 rounded-[10px] border border-line bg-surface text-[15px] placeholder:text-[#8A8A8A] focus:outline-none focus:border-primary-500 focus:ring-2 focus:ring-primary-500/20 transition">
        </div>

        <div class="flex items-center justify-between">
            <label class="flex items-center gap-2.5 cursor-pointer text-[15px] text-ink">
                <input type="checkbox" name="remember" class="w-[18px] h-[18px] rounded-[5px] border-line accent-[#F57C00]">
                <span>Ingat saya</span>
            </label>
            <button type="button" onclick="alert('Silakan hubungi Owner untuk mereset kata sandi akun Anda.')"
                    class="text-[15px] font-medium text-primary-600 hover:underline">Lupa password?</button>
        </div>

        <button type="submit" class="w-full h-11 rounded-[10px] bg-primary-500 hover:bg-primary-600 text-white text-[15px] font-semibold shadow-sm transition-colors">
            Masuk
        </button>
    </form>

    <p class="mt-5 text-center text-[15px] text-muted">Belum punya akun? <a href="{{ route('register') }}" class="font-semibold text-primary-600 hover:underline">Daftar</a></p>
@endsection
