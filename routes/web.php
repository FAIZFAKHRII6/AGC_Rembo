<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\BahanBakuController;
use App\Http\Controllers\BebanController;
use App\Http\Controllers\ChannelController;
use App\Http\Controllers\CoaController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MenuController;
use App\Http\Controllers\PelangganController;
use App\Http\Controllers\PembelianController;
use App\Http\Controllers\PenjualanController;
use App\Http\Controllers\SupplierController;
use App\Http\Controllers\VerifikasiController;
use Illuminate\Support\Facades\Route;

// ---------------- AUTENTIKASI ----------------
Route::middleware('guest')->group(function () {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');
    Route::get('/register', [AuthController::class, 'showRegister'])->name('register');
    Route::post('/register', [AuthController::class, 'register'])->middleware('throttle:5,1');
});
Route::post('/logout', [AuthController::class, 'logout'])->middleware('auth')->name('logout');

Route::middleware(['auth', 'user.aktif'])->group(function () {
    Route::get('/', [AkunController::class, 'home'])->name('home');

    // ---------------- KASIR ----------------
    Route::middleware('role:kasir')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'kasir'])->name('dashboard');

        Route::get('/penjualan/di-tempat', [PenjualanController::class, 'diTempat'])->name('penjualan.di-tempat');
        Route::get('/penjualan/di-tempat/tambah', [PenjualanController::class, 'tambahDiTempat'])->name('penjualan.di-tempat.tambah');
        Route::get('/penjualan/online', [PenjualanController::class, 'online'])->name('penjualan.online');
        Route::get('/penjualan/online/tambah', [PenjualanController::class, 'tambahOnline'])->name('penjualan.online.tambah');
        Route::post('/penjualan', [PenjualanController::class, 'store'])->name('penjualan.store');
        Route::get('/penjualan/{penjualan}', [PenjualanController::class, 'show'])->whereNumber('penjualan')->name('penjualan.show');
        Route::get('/penjualan/{penjualan}/ubah', [PenjualanController::class, 'edit'])->whereNumber('penjualan')->name('penjualan.edit');
        Route::put('/penjualan/{penjualan}', [PenjualanController::class, 'update'])->whereNumber('penjualan')->name('penjualan.update');

        Route::resource('pembelian', PembelianController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);
        Route::resource('beban', BebanController::class)->only(['index', 'create', 'store', 'show', 'edit', 'update']);

        // Data master tidak dihapus (riwayat transaksi harus utuh): hanya tambah dan ubah.
        Route::resource('pelanggan', PelangganController::class)->only(['index', 'store', 'update']);
        Route::resource('supplier', SupplierController::class)->only(['index', 'store', 'update']);
        Route::resource('channel', ChannelController::class)->only(['index', 'store', 'update']);

        // Master Menu & Resep (Menampilkan menu, harga makanan, status, & margin)
        Route::get('/master/menu', [MenuController::class, 'index'])->name('master.menu');
        Route::get('/master/menu/tambah', [MenuController::class, 'create'])->name('master.menu.create');
        Route::get('/master/menu/{menu}', [MenuController::class, 'show'])->whereNumber('menu')->name('master.menu.show');
        Route::get('/master/menu/{menu}/ubah', [MenuController::class, 'edit'])->name('master.menu.edit');
        Route::post('/master/menu', [MenuController::class, 'store'])->name('master.menu.store');
        Route::put('/master/menu/{menu}', [MenuController::class, 'update'])->name('master.menu.update');
        Route::post('/master/menu/{menu}/status', [MenuController::class, 'ubahStatus'])->name('master.menu.status');

        // Master Bahan Baku (Hanya Bahan Baku Saja)
        Route::get('/master/bahan', [BahanBakuController::class, 'index'])->name('master.bahan');
        Route::get('/master/bahan/tambah', [BahanBakuController::class, 'create'])->name('master.bahan.create');
        Route::get('/master/bahan/{bahanBaku}', [BahanBakuController::class, 'show'])->whereNumber('bahanBaku')->name('master.bahan.show');
        Route::get('/master/bahan/{bahanBaku}/ubah', [BahanBakuController::class, 'edit'])->name('master.bahan.edit');
        Route::post('/master/bahan', [BahanBakuController::class, 'store'])->name('master.bahan.store');
        Route::put('/master/bahan/{bahanBaku}', [BahanBakuController::class, 'update'])->name('master.bahan.update');    });

    // ---------------- OWNER ----------------
    Route::middleware('role:owner')->prefix('owner')->group(function () {
        Route::get('/dashboard', [DashboardController::class, 'owner'])->name('owner.dashboard');

        // Chart of Accounts
        Route::resource('coa', CoaController::class)->parameters(['coa' => 'coa'])->except(['show', 'destroy']);
        Route::post('/coa/{coa}/toggle', [CoaController::class, 'toggle'])->name('coa.toggle');

        // Pengaturan: pengguna
        Route::resource('pengguna', PenggunaController::class)->only(['index', 'store', 'update']);
        Route::post('/pengguna/{pengguna}/toggle', [PenggunaController::class, 'toggle'])->name('pengguna.toggle');
        Route::post('/pengguna/{pengguna}/buka-kunci', [PenggunaController::class, 'bukaKunci'])->name('pengguna.buka-kunci');

        Route::prefix('laporan')->name('laporan.')->group(function () {
            Route::get('/penjualan', [LaporanController::class, 'penjualan'])->name('penjualan');
            Route::get('/pembelian', [LaporanController::class, 'pembelian'])->name('pembelian');
            Route::get('/persediaan', [LaporanController::class, 'persediaan'])->name('persediaan');
            Route::get('/persediaan/{bahanBaku}', [LaporanController::class, 'mutasiStok'])->name('mutasi-stok');
            Route::get('/jurnal', [LaporanController::class, 'jurnal'])->name('jurnal');
            Route::get('/buku-besar', [LaporanController::class, 'bukuBesar'])->name('buku-besar');
            Route::get('/laba-rugi', [LaporanController::class, 'labaRugi'])->name('laba-rugi');
        });

        Route::get('/verifikasi', [VerifikasiController::class, 'index'])->name('verifikasi.index');
        Route::post('/verifikasi/{jenis}/{id}/setujui', [VerifikasiController::class, 'setujui'])->name('verifikasi.setujui');
        Route::post('/verifikasi/{jenis}/{id}/tolak', [VerifikasiController::class, 'tolak'])->name('verifikasi.tolak');
    });
});
