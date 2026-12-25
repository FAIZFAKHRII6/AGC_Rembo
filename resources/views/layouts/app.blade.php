<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Dashboard') — RemboKas</title>
    <link rel="icon" type="image/jpeg" href="{{ asset('logo.jpg') }}">
    <link rel="apple-touch-icon" href="{{ asset('logo.jpg') }}">
    <script src="https://cdn.tailwindcss.com"></script>
    <script>
        tailwind.config = {
            theme: {
                extend: {
                    colors: {
                        ink: '#1F1F1F',
                        muted: '#757575',
                        line: '#E8E2DA',
                        surface: '#FFFFFF',
                        page: '#FFFBF5',
                        subtle: '#F7F3EE',
                        'on-primary': '#FFFFFF',
                        primary: { 50: '#FFF3E6', 100: '#FFE0BF', 500: '#F57C00', 600: '#E06A00' },
                        secondary: { 50: '#FFF8E1', 700: '#9A6B00' },
                        success: { 50: '#E8F5E9', 700: '#2E7D32' },
                        danger: { 50: '#FDECEC', 700: '#D32F2F' },
                    },
                    borderRadius: { btn: '8px', card: '12px', tile: '10px' },
                    margin: { sidebar: '248px' },
                    width: { sidebar: '248px' },
                    height: { topbar: '72px' }
                }
            }
        }
    </script>
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.13.3/dist/cdn.min.js"></script>
    <script src="https://unpkg.com/lucide@0.460.0/dist/umd/lucide.min.js"></script>
    @stack('head')
    <style>
        @import url('https://fonts.googleapis.com/css2?family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap');
        body { font-family: 'Plus Jakarta Sans', sans-serif; background-color: #FFFBF5; color: #1F1F1F; }
        [x-cloak] { display: none !important; }
        @media print {
            aside, header, .no-print { display: none !important; }
            .ml-sidebar { margin-left: 0 !important; }
            main { padding: 0 !important; max-width: none !important; }
            body { background: #fff !important; }
        }
    </style>
    @stack('styles')
</head>
<body x-data="{ sidebarBuka: false }" class="min-h-screen flex overflow-x-hidden">

    <div x-cloak x-show="sidebarBuka" @click="sidebarBuka = false" class="fixed inset-0 bg-black/40 z-20 lg:hidden"></div>

    {{-- SIDEBAR --}}
    <aside class="w-sidebar bg-surface border-r border-line min-h-screen fixed left-0 top-0 bottom-0 z-30 flex flex-col justify-between transition-transform duration-200 -translate-x-full lg:translate-x-0" :class="sidebarBuka ? 'translate-x-0' : '-translate-x-full lg:translate-x-0'">
        <div>
            <div class="h-topbar px-5 flex items-center gap-3 border-b border-line bg-surface">
                <div class="w-11 h-11 rounded-full p-0.5 bg-gradient-to-tr from-primary-600 to-amber-400 shadow-sm shrink-0 flex items-center justify-center overflow-hidden">
                    <img src="{{ asset('logo.jpg') }}" alt="Logo AGC Rembo" class="w-full h-full object-cover rounded-full bg-white">
                </div>
                <div class="flex flex-col justify-center overflow-hidden">
                    <span class="text-[18px] font-bold text-primary-600 leading-tight tracking-tight">RemboKas</span>
                    <span class="text-[11px] text-muted font-medium leading-none mt-0.5 truncate">Ayam Goreng Crispy</span>
                </div>
            </div>

            <nav class="p-3 space-y-1">
                @if (! $currentUser->isOwner())
                    <x-nav-link route="dashboard" icon="layout-dashboard">Dashboard</x-nav-link>
                    <x-nav-heading>Transaksi</x-nav-heading>
                    <x-nav-link route="penjualan.di-tempat" aktif="penjualan.di-tempat*" icon="receipt">Penjualan Di Tempat</x-nav-link>
                    <x-nav-link route="penjualan.online" icon="tablet-smartphone">Penjualan Online</x-nav-link>
                    <x-nav-link route="pembelian.index" aktif="pembelian.*" icon="package">Pembelian Bahan</x-nav-link>
                    <x-nav-link route="beban.index" aktif="beban.*" icon="wallet">Pengeluaran Beban</x-nav-link>

                    <x-nav-heading>Master Data</x-nav-heading>
                    <x-nav-link route="master.menu" aktif="master.menu*" icon="utensils">Menu &amp; Resep</x-nav-link>
                    <x-nav-link route="master.bahan" aktif="master.bahan*" icon="archive">Bahan Baku</x-nav-link>
                    <x-nav-link route="pelanggan.index" icon="users">Pelanggan</x-nav-link>
                    <x-nav-link route="supplier.index" icon="truck">Supplier</x-nav-link>
                    <x-nav-link route="channel.index" icon="share-2">Channel Penjualan</x-nav-link>
                @else
                    <x-nav-link route="owner.dashboard" icon="house">Dashboard</x-nav-link>
                    <x-nav-link route="verifikasi.index" aktif="verifikasi.*" icon="check-circle">Verifikasi Transaksi</x-nav-link>

                    <x-nav-heading>Laporan Operasional</x-nav-heading>
                    <x-nav-link route="laporan.penjualan" icon="bar-chart-2">Laporan Penjualan</x-nav-link>
                    <x-nav-link route="laporan.pembelian" icon="package">Laporan Pembelian</x-nav-link>
                    <x-nav-link route="laporan.persediaan" aktif="laporan.persediaan,laporan.mutasi-stok" icon="archive">Persediaan Bahan Baku</x-nav-link>

                    <x-nav-heading>Akuntansi</x-nav-heading>
                    <x-nav-link route="coa.index" aktif="coa.*" icon="list">Chart of Accounts</x-nav-link>
                    <x-nav-link route="laporan.jurnal" icon="book">Jurnal Umum</x-nav-link>
                    <x-nav-link route="laporan.buku-besar" icon="book">Buku Besar</x-nav-link>

                    <x-nav-heading>Laporan Keuangan</x-nav-heading>
                    <x-nav-link route="laporan.laba-rugi" icon="trending-up">Laba Rugi</x-nav-link>

                    <x-nav-heading>Pengaturan</x-nav-heading>
                    <x-nav-link route="pengguna.index" aktif="pengguna.*" icon="users">Pengguna</x-nav-link>
                @endif
            </nav>
        </div>

        {{-- Tombol keluar di dasar sidebar hanya untuk Owner (sesuai desain); Kasir keluar lewat menu akun di kanan atas. --}}
        @if ($currentUser->isOwner())
            <div class="p-4 border-t border-line bg-surface">
                <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Apakah Anda yakin ingin keluar dari sistem RemboKas?')">
                    @csrf
                    <button type="submit" class="w-full flex items-center gap-3 px-3 h-10 rounded-btn text-[14px] font-semibold text-danger-700 hover:bg-danger-50 transition-colors">
                        <i data-lucide="log-out" class="w-5 h-5"></i>
                        <span>Keluar (Logout)</span>
                    </button>
                </form>
            </div>
        @endif
    </aside>

    {{-- KONTEN UTAMA --}}
    <div class="lg:ml-sidebar flex-1 flex flex-col min-h-screen min-w-0">
        <header class="h-topbar bg-surface border-b border-line px-4 sm:px-6 lg:px-8 flex items-center justify-between gap-3 sticky top-0 z-20">
            <div class="flex items-center gap-3 min-w-0">
                <button type="button" @click="sidebarBuka = !sidebarBuka" class="lg:hidden min-h-[44px] min-w-[44px] inline-flex items-center justify-center rounded-btn border border-line text-ink shrink-0" aria-label="Buka menu">
                    <i data-lucide="menu" class="w-5 h-5"></i>
                </button>
                <div class="min-w-0">
                    <p class="text-[12px] font-medium text-muted truncate">@hasSection('breadcrumb') @yield('breadcrumb') @else RemboKas / @yield('title') @endif</p>
                    <h1 class="text-[20px] font-bold text-ink leading-tight truncate">@yield('title')</h1>
                </div>
            </div>
            <div class="flex items-center gap-4 shrink-0" x-data="{ open: false }">
                <div class="h-9 px-3.5 bg-subtle rounded-full border border-line hidden sm:flex items-center gap-2 text-[13px] font-medium text-ink">
                    <i data-lucide="calendar" class="w-4 h-4 text-muted"></i>
                    <span>{{ now()->translatedFormat('l, d F Y') }}</span>
                </div>
                <div class="relative sm:pl-4 sm:border-l sm:border-line" @click.outside="open = false" @keydown.escape.window="open = false">
                    <button type="button" @click="open = !open" :aria-expanded="open" aria-label="Buka pengaturan akun" class="h-10 flex items-center gap-3 text-left">
                        <span class="w-10 h-10 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center font-bold text-[14px]">{{ $currentUser->inisial() }}</span>
                        <span>
                            <span class="block text-[14px] font-semibold text-ink leading-tight">{{ preg_replace('/s*([^)]*)$/', '', $currentUser->name) }}</span>
                            <span class="block text-[11px] text-muted capitalize">{{ $currentUser->role }}</span>
                        </span>
                        <i data-lucide="chevron-down" class="w-4 h-4 text-muted"></i>
                    </button>
                    <div x-cloak x-show="open" x-transition class="absolute right-0 top-full mt-2 w-80 bg-surface border border-line rounded-card shadow-lg z-50 overflow-hidden">
                        <div class="p-2.5">
                            <div class="px-3 py-2 text-[12px] text-muted">{{ $currentUser->email }}</div>
                            <div class="my-1 border-t border-line"></div>
                            <form action="{{ route('logout') }}" method="POST" onsubmit="return confirm('Yakin ingin keluar?')">
                                @csrf
                                <button type="submit" class="w-full flex items-center gap-2 px-3 py-2 rounded-btn text-[13px] font-semibold text-danger-700 hover:bg-danger-50">
                                    <i data-lucide="log-out" class="w-4 h-4"></i> Keluar dari Akun
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </header>

        <main class="p-4 sm:p-6 lg:p-8 max-w-[1240px] w-full min-w-0">
            @if (session('pesan_sukses'))
                <div class="mb-6 p-4 rounded-btn bg-success-50 border border-success-700/20 text-success-700 text-[14px] font-semibold flex items-center gap-3">
                    <i data-lucide="check-circle" class="w-5 h-5"></i>
                    <span>{{ session('pesan_sukses') }}</span>
                </div>
            @endif

            @if (session('pesan_error') || $errors->any())
                <div class="mb-6 p-4 rounded-btn bg-danger-50 border border-danger-700/20 text-danger-700 text-[14px] font-semibold flex items-start gap-3">
                    <i data-lucide="alert-circle" class="w-5 h-5 shrink-0"></i>
                    <div>
                        @if (session('pesan_error'))<p>{{ session('pesan_error') }}</p>@endif
                        @foreach ($errors->all() as $pesan)<p>{{ $pesan }}</p>@endforeach
                    </div>
                </div>
            @endif

            @yield('content')
        </main>
    </div>

    <script src="{{ asset('js/uang.js') }}"></script>
    @stack('scripts')
    <script>lucide.createIcons();</script>
</body>
</html>
