<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title') — RemboKas</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#1F1F1F', muted: '#757575', line: '#E8E2DA', surface: '#FFFFFF', page: '#FFFBF5',
                        primary: { 50: '#FFF3E6', 100: '#FFE0BF', 500: '#F57C00', 600: '#E06A00' },
                        success: { 50: '#E8F5E9', 700: '#2E7D32' },
                        danger: { 50: '#FDECEC', 700: '#D32F2F' },
                    },
                    borderRadius: { btn: '8px' }
                }
            }
        }
    </script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #FFFBF5; color: #1F1F1F; }
    </style>
</head>
{{-- Tinggi tepat satu layar (tanpa scroll halaman); bila layar sangat pendek, kartu bisa di-scroll sendiri. --}}
<body class="h-screen overflow-hidden bg-page">
    <div class="h-screen grid grid-cols-1 lg:grid-cols-[44%_56%]">

        {{-- Panel brand (kiri) --}}
        <aside class="relative hidden lg:flex flex-col justify-center px-12 xl:px-20 py-8 bg-gradient-to-br from-[#F57C00] via-[#FB9A0B] to-[#FFC107] text-white overflow-hidden">
            <div class="w-28 h-28 [@media(min-height:820px)]:w-40 [@media(min-height:820px)]:h-40">
                <img src="{{ asset('logo-transparan.png') }}" alt="Logo AGC Rembo" class="w-full h-full object-contain drop-shadow-[0_6px_16px_rgba(0,0,0,0.18)]">
            </div>

            <h1 class="mt-5 text-[40px] font-bold leading-tight tracking-tight">RemboKas</h1>
            <p class="mt-4 max-w-lg text-[20px] leading-relaxed text-white/95">
                Catat penjualan, stok bahan, dan laporan keuangan usaha kamu dalam satu aplikasi.
            </p>

            <ul class="mt-7 space-y-4 text-[16px]">
                @foreach (['Input penjualan cepat dengan OCR foto nota', 'Jurnal & laporan keuangan otomatis', 'Pantau stok bahan baku setiap hari'] as $fitur)
                    <li class="flex items-center gap-3">
                        <i data-lucide="circle-check" class="w-5 h-5 shrink-0"></i>
                        <span>{{ $fitur }}</span>
                    </li>
                @endforeach
            </ul>
        </aside>

        {{-- Kartu (kanan) --}}
        <main class="flex items-center justify-center px-4 py-4 sm:px-8 overflow-y-auto">
            <div class="w-full max-w-[520px] bg-surface border border-line rounded-[20px] shadow-[0_12px_40px_-12px_rgba(31,31,31,0.18)] px-6 py-7 sm:px-10">
                <div class="flex items-center gap-3">
                    <img src="{{ asset('logo-transparan.png') }}" alt="" class="w-11 h-11 object-contain">
                    <div>
                        <p class="text-[19px] font-semibold text-primary-500 leading-tight">RemboKas</p>
                        <p class="text-[13px] text-muted">Akuntansi UMKM</p>
                    </div>
                </div>

                @yield('kartu')

                <p class="mt-5 text-[13px] text-muted">&copy; {{ now()->year }} RemboKas &middot; Versi 1.0</p>
            </div>
        </main>
    </div>
    <script>lucide.createIcons();</script>
</body>
</html>
