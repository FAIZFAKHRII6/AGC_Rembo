# Product Requirements Document (PRD) — RemboKas

## Identitas Dokumen

| Atribut | Keterangan |
|---|---|
| Nama sistem | RemboKas |
| Studi kasus | AGC Rembo, usaha ayam goreng crispy |
| Kelompok | [isi nama kelompok dan anggota] |
| Dosen pengampu | [isi nama dosen pengampu] |
| Versi dokumen | 1.2 |
| Tanggal | 2026-12-25 |
| Platform | Aplikasi web, https://rembokas.proyekterapansia.com |
| Teknologi | Laravel 10 (`^10.10`), PHP 8.1+, Blade, Alpine.js, Tailwind CSS, MySQL, Tesseract.js (OCR) |

## Daftar Isi

- [1. Overview & Purpose](#1-overview--purpose)
- [2. User Roles](#2-user-roles)
- [3. Core Features & User Stories](#3-core-features--user-stories)
- [4. Alur Proses](#4-alur-proses)
- [5. Panduan UI/UX](#5-panduan-uiux)
- [6. Desain Database](#6-desain-database)
- [7. Kebutuhan Non-Fungsional](#7-kebutuhan-non-fungsional)
- [8. Batasan & Out of Scope](#8-batasan--out-of-scope)
- [9. Kriteria Penerimaan](#9-kriteria-penerimaan)
- [10. Daftar Istilah](#10-daftar-istilah)

---

## 1. Overview & Purpose

### 1.1 Latar Belakang & Masalah

AGC Rembo adalah usaha kuliner ayam goreng crispy yang melayani penjualan langsung di tempat (tunai dan QRIS) serta penjualan melalui platform pesan-antar daring (GoFood, GrabFood, dan ShopeeFood). Sebelum menggunakan sistem terpadu, pencatatan transaksi harian, pemotongan stok bahan baku berdasarkan resep, perhitungan Harga Pokok Penjualan (HPP), dan penyusunan laporan akuntansi berisiko mengalami selisih karena perbedaan satuan beli dan satuan resep, perubahan data tanpa jejak verifikasi, serta belum tersedianya pemisahan peran antara pencatat transaksi dan pemeriksa laporan.

> Catatan bukti lapangan (hasil wawancara/observasi langsung mitra): [isi hasil wawancara, tanggal, dan narasumber dari AGC Rembo]

### 1.2 Tujuan

RemboKas dibangun untuk membantu AGC Rembo:
1. Mencatat transaksi penjualan di tempat, penjualan online (termasuk bantuan pemindaian struk via *Optical Character Recognition* / OCR), pembelian bahan baku, dan pengeluaran beban operasional dalam satu sistem web.
2. Menghitung pemakaian bahan baku (berdasarkan resep / *Bill of Materials* atau BOM), konversi satuan otomatis, harga rata-rata bergerak (*moving average*), dan HPP per porsi secara konsisten.
3. Menerapkan kontrol internal melalui alur verifikasi oleh Owner sebelum transaksi memengaruhi stok, harga rata-rata bahan, dan jurnal akuntansi.
4. Menyajikan laporan operasional dan laporan akuntansi (Jurnal Umum, Buku Besar, dan Laba Rugi beserta Analisis HPP & Marjin) hanya dari transaksi yang berstatus **Terverifikasi**.

### 1.3 Sifat Sistem

RemboKas adalah **sistem pencatatan** (bukan aplikasi kasir / *Point of Sale* atau POS). Sistem tidak mengelola laci kas, uang diterima dari pelanggan, kembalian, ataupun pencetakan struk belanja pelanggan.

---

## 2. User Roles

Sistem hanya memiliki **dua peran** pengguna: **Kasir** dan **Owner**.

### 2.1 Tanggung Jawab Peran

| Peran | Tanggung Jawab Utama |
|---|---|
| **Kasir** | Mencatat transaksi harian (penjualan di tempat, penjualan online, pembelian bahan baku, pengeluaran beban operasional), melihat detail transaksi dan status verifikasinya (termasuk alasan penolakan), serta mengelola data master (Menu & Resep, Bahan Baku, Pelanggan, Supplier, dan Channel Penjualan). |
| **Owner** | Memantau dashboard eksekutif, memverifikasi (menyetujui atau menolak dengan alasan) setiap transaksi yang dicatat Kasir, mengelola *Chart of Accounts* (COA) termasuk saldo awal dan status aktif akun, mengelola akun pengguna (menambah, mengubah, menyetujui pendaftar baru, menonaktifkan, dan membuka kunci akun terkunci), serta memeriksa seluruh laporan operasional dan keuangan. |

### 2.2 Matriks Hak Akses per Modul

| Modul / Rute | Kasir | Owner | Keterangan Akses |
|---|---|---|---|
| Autentikasi (`/login`, `/register`, `/logout`) | Tamu / Masuk | Tamu / Masuk | Daftar mandiri selalu menjadi peran `kasir` berstatus `Menunggu`. |
| Dashboard Kasir (`/dashboard`) | Lihat | — | Hanya menghitung transaksi berstatus `terverifikasi`. |
| Penjualan Di Tempat (`/penjualan/di-tempat`, `/penjualan/di-tempat/tambah`, `/penjualan/{id}`) | Tambah, Lihat | — | Tidak ada Edit dan tidak ada Hapus. |
| Penjualan Online (`/penjualan/online`, `/penjualan/online/tambah`, `/penjualan/{id}`) | Tambah, Lihat | — | Mendukung OCR struk via Tesseract.js; tidak ada Edit dan Hapus. |
| Pembelian Bahan (`/pembelian`, `/pembelian/create`, `/pembelian/{id}`) | Tambah, Lihat | — | Mendukung pilihan satuan konversi; tidak ada Edit dan Hapus. |
| Pengeluaran Beban (`/beban`, `/beban/create`, `/beban/{id}`) | Tambah, Lihat | — | Memilih akun COA beban aktif; tidak ada Edit dan Hapus. |
| Master Menu & Resep (`/master/menu*`) | Tambah, Lihat, Edit, Ubah Status | — | Tidak ada Hapus; status satu klik `Tersedia` / `Habis`. |
| Master Bahan Baku (`/master/bahan*`) | Tambah, Lihat, Edit | — | Tidak ada Hapus; saat Edit, kolom `satuan`, `stok`, dan `harga_rata_rata` terkunci. |
| Master Pelanggan (`/pelanggan`), Supplier (`/supplier`), Channel (`/channel`) | Tambah, Lihat, Edit | — | Tidak ada Hapus; semua baris channel punya aksi Lihat dan Edit. |
| Dashboard Owner (`/owner/dashboard`) | — | Lihat | Menampilkan KPI, grafik, stok kritis, dan kartu `Transaksi Dibatalkan` (ditolak). |
| Verifikasi Transaksi (`/owner/verifikasi*`) | — | Lihat, Setujui, Tolak | Menyetujui memicu pemotongan/penambahan stok & pembuatan jurnal; menolak wajib alasan. |
| Chart of Accounts (`/owner/coa*`) | — | Tambah, Lihat, Edit, Toggle Aktif | Saldo awal dapat diisi untuk akun Aset, Kewajiban, dan Ekuitas. |
| Pengaturan Pengguna (`/owner/pengguna*`) | — | Tambah, Lihat, Edit, Toggle Aktif, Buka Kunci | Hanya Owner yang dapat menyetujui pendaftar atau membuka akun terkunci. |
| Laporan Operasional & Akuntansi (`/owner/laporan/*`) | — | Lihat, Cetak/Unduh PDF | Mencakup Penjualan, Pembelian, Persediaan & Kartu Stok, Jurnal Umum, Buku Besar, Laba Rugi. |

### 2.3 Aturan Akun Pengguna

1. Pengguna yang mendaftar sendiri melalui `/register` otomatis memiliki peran `kasir` dengan status `Menunggu` dan belum bisa login sebelum disetujui (diaktifkan) oleh Owner di `/owner/pengguna`.
2. Akun berstatus `Menunggu` atau `NonAktif` ditolak saat login dan dialihkan keluar jika statusnya dinonaktifkan oleh middleware `user.aktif`.
3. Kegagalan login berturut-turut sebanyak **5 kali** mengunci akun (`terkunci_pada` terisi), selain pembatasan laju permintaan `throttle:5,1` pada rute `POST /login` dan `POST /register`. Hanya Owner yang dapat membuka kunci akun tersebut melalui tombol **Buka Kunci** (`POST /owner/pengguna/{pengguna}/buka-kunci`).

---

## 3. Core Features & User Stories

### 3.1 Daftar Fitur

| Kode | Fitur | Fungsi Utama | Peran |
|---|---|---|---|
| **F-01** | Autentikasi & Manajemen Akun | Login, registrasi Kasir (`Menunggu`), penguncian 5x gagal login, logout, persetujuan & buka kunci akun oleh Owner. | Tamu, Kasir, Owner |
| **F-02** | Dashboard Kasir | Ringkasan penjualan, pembelian, beban terverifikasi, daftar transaksi terakhir, dan peringatan bahan menipis. | Kasir |
| **F-03** | Pencatatan Penjualan Di Tempat | Mencatat penjualan tunai atau QRIS tanpa diskon, dengan baris awal kosong, berstatus `menunggu`. | Kasir |
| **F-04** | Pencatatan Penjualan Online + OCR | Mencatat penjualan platform online, memindai struk dengan Tesseract.js, menghitung komisi & selisih komisi (> Rp100 wajib centang konfirmasi). | Kasir |
| **F-05** | Pencatatan Pembelian Bahan | Mencatat pembelian bahan dari supplier dengan pilihan satuan konversi dan cek nomor nota unik per supplier. | Kasir |
| **F-06** | Pencatatan Pengeluaran Beban | Mencatat pengeluaran operasional dengan memilih akun beban aktif dari COA (61xx). | Kasir |
| **F-07** | Master Menu & Resep (BOM) | Mengelola menu, harga jual, komposisi resep beserta pilihan satuan konversi, HPP otomatis, dan ubah status `Tersedia`/`Habis`. | Kasir |
| **F-08** | Master Bahan Baku | Mengelola daftar bahan baku dan stok minimum; mengunci `satuan`, `stok`, dan `harga_rata_rata` setelah bahan dibuat. | Kasir |
| **F-09** | Master Pelanggan, Supplier & Channel | Mengelola data pelanggan, supplier, dan saluran penjualan beserta persentase komisinya (Lihat & Edit tanpa Hapus). | Kasir |
| **F-10** | Dashboard Owner | Menampilkan KPI terverifikasi, grafik penjualan, menu terlaris, stok kritis, dan panel `Transaksi Dibatalkan` (ditolak). | Owner |
| **F-11** | Verifikasi Transaksi | Memeriksa nota detail (`/owner/verifikasi/{jenis}/{id}`), menyetujui (ubah stok, harga rata-rata, & buat jurnal secara atomik), atau menolak dengan alasan wajib. | Owner |
| **F-12** | Chart of Accounts (COA) | Mengelola daftar akun, saldo awal (Aset/Kewajiban/Ekuitas) beserta total debit/kredit saldo awal, dan status aktif akun. | Owner |
| **F-13** | Laporan Penjualan & Pembelian | Rekap penjualan (per transaksi, menu, channel) dan pembelian per periode hanya untuk transaksi `terverifikasi`. | Owner |
| **F-14** | Laporan Persediaan & Kartu Stok | Memantau stok akhir, nilai persediaan, dan kartu mutasi masuk/keluar per bahan baku. | Owner |
| **F-15** | Jurnal Umum & Buku Besar | Menyajikan Jurnal Umum 5 kolom berpasangan (tanpa rincian HPP) dan Buku Besar saldo berjalan dengan akun lawan yang akurat. | Owner |
| **F-16** | Laba Rugi & Analisis HPP | Menyajikan Laporan Laba Rugi dan tab `Analisis HPP & Marjin` per menu dari transaksi terverifikasi. | Owner |

### 3.2 User Stories & Kriteria Penerimaan

- **US-01 (F-01):** Sebagai pendaftar baru, saya ingin mendaftar akun Kasir dan menunggu persetujuan Owner, agar hanya staf yang berwenang yang dapat mengakses pencatatan.
  - **Kriteria Penerimaan 1:** Pendaftaran melalui `/register` membuat user dengan `role = kasir` dan `status = Menunggu`, lalu gagal login sebelum diaktifkan Owner.
  - **Kriteria Penerimaan 2:** Setelah 5 kali salah password di `/login`, kolom `terkunci_pada` terisi dan login ditolak hingga Owner menekan tombol **Buka Kunci**.
- **US-02 (F-02):** Sebagai Kasir, saya ingin melihat ringkasan transaksi terverifikasi dan bahan menipis di dashboard, agar saya tahu kondisi harian tanpa tercampur transaksi yang belum disetujui.
  - **Kriteria Penerimaan 1:** Total penjualan, pembelian, dan beban di `/dashboard` hanya menjumlahkan transaksi berstatus `terverifikasi`.
  - **Kriteria Penerimaan 2:** Bahan dengan `stok <= stok_minimum` tampil di panel `Stok Menipis`.
- **US-03 (F-03):** Sebagai Kasir, saya ingin mencatat penjualan di tempat (Tunai/QRIS) dengan baris menu awal kosong, agar saya tidak salah memasukkan menu bawaan dan data langsung menunggu verifikasi Owner.
  - **Kriteria Penerimaan 1:** Saat membuka `/penjualan/di-tempat/tambah`, baris pertama menu kosong (`-- Pilih Menu --`) dan tidak ada field diskon.
  - **Kriteria Penerimaan 2:** Setelah disimpan, status penjualan menjadi `menunggu`, stok bahan belum berkurang, dan isian lama tetap tampil jika validasi gagal.
- **US-04 (F-04):** Sebagai Kasir, saya ingin mencatat penjualan online dengan bantuan pemindaian struk OCR dan pengecekan selisih komisi, agar input lebih akurat dan selisih komisi platform terkonfirmasi.
  - **Kriteria Penerimaan 1:** Nomor pesanan yang sama pada `id_channel` yang sama ditolak dengan pesan error dan isian form (`old()`) tidak hilang.
  - **Kriteria Penerimaan 2:** Jika selisih antara komisi standar dan komisi aktual dari `nilai_bersih` lebih dari Rp100, kotak centang konfirmasi wajib dicentang sebelum form dapat dikirim.
- **US-05 (F-05):** Sebagai Kasir, saya ingin mencatat pembelian bahan baku sesuai satuan pada nota supplier (misalnya `kg` atau `liter`), agar konversi stok ke satuan dasar bahan dihitung otomatis saat disetujui.
  - **Kriteria Penerimaan 1:** Pada `/pembelian/create`, baris pertama bahan kosong (`-- Pilih Bahan --`), mengganti bahan mengosongkan harga beli, dan dropdown satuan menampilkan pilihan konversi yang sesuai.
  - **Kriteria Penerimaan 2:** Nomor nota yang sama pada `id_supplier` yang sama ditolak dan isian form tetap terjaga.
- **US-06 (F-06):** Sebagai Kasir, saya ingin mencatat pengeluaran beban operasional dengan memilih akun COA beban aktif, agar pengelompokan biaya di jurnal dan laba rugi sesuai akunnya.
  - **Kriteria Penerimaan 1:** Dropdown `Akun COA` di `/beban/create` hanya menampilkan akun aktif berkategori `Beban` (selain `5101` dan `6101`).
  - **Kriteria Penerimaan 2:** Beban tersimpan dengan status `menunggu` dan belum membuat baris di `jurnal_umum_beban`.
- **US-07 (F-07):** Sebagai Kasir, saya ingin mengelola menu dan komposisi resep beserta satuan konversinya serta mengubah status `Tersedia`/`Habis`, agar HPP per porsi selalu akurat.
  - **Kriteria Penerimaan 1:** Input resep `200 gram` pada bahan bersatuan `kg` menyimpan `jumlah_input = 200` dan `jumlah_pakai = 0.200`.
  - **Kriteria Penerimaan 2:** Tombol ubah status pada daftar menu mengubah status `Tersedia` ↔ `Habis` tanpa membuka halaman edit.
- **US-08 (F-08):** Sebagai Kasir, saya ingin menambahkan bahan baku baru beserta stok dan harga awal, lalu mengunci kolom satuan, stok, dan harga pada saat edit, agar perubahan stok/harga hanya terjadi lewat transaksi terverifikasi.
  - **Kriteria Penerimaan 1:** Pada halaman edit bahan (`/master/bahan/{id}/ubah`), `satuan` (`disabled`), `stok`, dan `harga_rata_rata` (`readonly`) tidak dapat diubah melalui form maupun request `PUT`.
  - **Kriteria Penerimaan 2:** Bahan baru bersatuan `kg`, `liter`, `gram`, atau `ml` otomatis memiliki pasangan konversi di `konversi_satuan`.
- **US-09 (F-09):** Sebagai Kasir, saya ingin melihat dan memperbarui data pelanggan, supplier, dan channel penjualan tanpa opsi hapus, agar riwayat transaksi lama tetap utuh.
  - **Kriteria Penerimaan 1:** Tidak ada tombol atau rute `DELETE` pada `/pelanggan`, `/supplier`, dan `/channel`.
  - **Kriteria Penerimaan 2:** Semua baris di `/channel` (termasuk `Di Tempat`) memiliki tombol `Lihat` dan `Edit`, serta tidak ada label `Bawaan sistem`.
- **US-10 (F-10):** Sebagai Owner, saya ingin memantau KPI terverifikasi dan daftar transaksi yang ditolak di dashboard, agar saya mengetahui kondisi keuangan yang valid.
  - **Kriteria Penerimaan 1:** Pendapatan, laba bersih, dan total pembelian di `/owner/dashboard` hanya menghitung transaksi `terverifikasi`.
  - **Kriteria Penerimaan 2:** Kartu `Transaksi Dibatalkan` menampilkan maksimal 5 transaksi terbaru berstatus `ditolak` beserta alasannya.
- **US-11 (F-11):** Sebagai Owner, saya ingin memeriksa detail nota di `/owner/verifikasi/{jenis}/{id}` lalu menyetujui atau menolak dengan alasan wajib, agar hanya transaksi sah yang memengaruhi stok dan jurnal.
  - **Kriteria Penerimaan 1:** Menyetujui penjualan mengurangi stok bahan, mencatat `pemakaian_bahan`, dan membuat jurnal seimbang secara atomik (dan idempoten jika diklik ulang); jika salah satu bahan kurang, persetujuan gagal dan seluruh stok tetap utuh (`menunggu`).
  - **Kriteria Penerimaan 2:** Menolak transaksi tanpa mengisi `alasan_ditolak` ditolak validasi; penolakan yang valid mengubah status menjadi `ditolak` tanpa menyentuh stok maupun jurnal, dan alasannya tampil di halaman Lihat Kasir.
- **US-12 (F-12):** Sebagai Owner, saya ingin mengelola akun COA termasuk saldo awal Aset/Kewajiban/Ekuitas, agar saldo awal Buku Besar seimbang.
  - **Kriteria Penerimaan 1:** Halaman `/owner/coa` menampilkan total debit dan total kredit saldo awal seluruh akun.
  - **Kriteria Penerimaan 2:** Menonaktifkan akun beban menyembunyikannya dari pilihan form beban baru tanpa menghapus riwayat jurnal lama.
- **US-13 (F-13):** Sebagai Owner, saya ingin melihat laporan penjualan dan pembelian terverifikasi per periode dan mencetaknya ke PDF via browser, agar evaluasi omzet dan belanja bahan akurat.
  - **Kriteria Penerimaan 1:** Transaksi berstatus `menunggu` dan `ditolak` tidak muncul di `/owner/laporan/penjualan` dan `/owner/laporan/pembelian`.
  - **Kriteria Penerimaan 2:** Tombol `Unduh PDF` dan `Cetak` memanggil `window.print()` dengan menyembunyikan sidebar dan form filter (`.no-print`).
- **US-14 (F-14):** Sebagai Owner, saya ingin melihat nilai persediaan dan kartu stok per bahan baku, agar pergerakan masuk-keluar bahan dapat ditelusuri.
  - **Kriteria Penerimaan 1:** `/owner/laporan/persediaan/{id}` menampilkan kartu mutasi masuk dari pembelian terverifikasi dan keluar dari pemakaian penjualan terverifikasi.
  - **Kriteria Penerimaan 2:** Nilai persediaan dihitung dari `stok × harga_rata_rata`.
- **US-15 (F-15):** Sebagai Owner, saya ingin melihat Jurnal Umum 5 kolom yang berpasangan dan Buku Besar dengan akun lawan yang tepat, agar laporan akuntansi siap diaudit.
  - **Kriteria Penerimaan 1:** `/owner/laporan/jurnal` menampilkan 5 kolom (`Tanggal | Akun | Ref | Debit | Kredit`), tanggal `dd/mm/yyyy`, akun kredit menjorok ke kanan, badge `Balance`, dan tidak menampilkan rincian HPP.
  - **Kriteria Penerimaan 2:** Di `/owner/laporan/buku-besar`, akun lawan penjualan untuk `1301` adalah `Harga Pokok Penjualan` (`5101`), sedangkan untuk `4101` adalah akun penerimaan (`1101`/`1102`/`1103`) dan `6101` (bila ada komisi).
- **US-16 (F-16):** Sebagai Owner, saya ingin melihat Laporan Laba Rugi dan tab Analisis HPP & Marjin, agar saya tahu sumber angka HPP dan profitabilitas tiap menu.
  - **Kriteria Penerimaan 1:** `/owner/laporan/laba-rugi` hanya menjumlahkan pendapatan, HPP, dan beban dari transaksi `terverifikasi`.
  - **Kriteria Penerimaan 2:** Tab `Analisis HPP & Marjin` (`?tab=hpp`) merinci HPP per porsi dan marjin tiap menu dari komposisi resepnya.

### 3.3 Aturan Bisnis

#### A. Konversi Satuan (Seragam untuk Resep dan Pembelian)

| Satuan Stok Bahan | Pilihan Satuan di Resep dan Pembelian |
|---|---|
| `kg` | `kg` (faktor `1`), `gram` (faktor `0,001`) |
| `liter` | `liter` (faktor `1`), `ml` (faktor `0,001`) |
| `gram` | `gram` (faktor `1`), `kg` (faktor `1.000`) |
| `ml` | `ml` (faktor `1`), `liter` (faktor `1.000`) |
| `pcs` | `pcs` saja (faktor `1`) |

#### B. Rumus Perhitungan

- `jumlah pakai = jumlah di resep × faktor`
- `HPP per porsi = jumlah dari (jumlah pakai × harga rata-rata bahan)`
- `stok keluar = jumlah pakai × porsi terjual`
- `stok masuk = jumlah beli × faktor`
- `harga per satuan stok = harga beli ÷ faktor`
- `harga rata-rata baru = (stok lama × harga lama + total harga beli) ÷ (stok lama + stok masuk)`

**Contoh perhitungan resep:** Resep memakai `200 gram` ayam untuk bahan bersatuan stok `kg` (faktor `0,001`) dengan harga rata-rata Rp35.000/kg → jumlah pakai = `200 × 0,001 = 0,2 kg` → HPP = `0,2 × Rp35.000 = Rp7.000` per porsi.

**Contoh perhitungan pembelian:** Pembelian `3 kg` beras seharga `Rp30.000/kg` untuk bahan bersatuan stok `gram` (faktor `1.000`) → stok masuk = `3 × 1.000 = 3.000 gram`, harga per satuan stok = `Rp30.000 ÷ 1.000 = Rp30/gram`, total pembelian = `3 × Rp30.000 = Rp90.000`.

#### C. Jurnal Otomatis & Asal Angka HPP

| Transaksi | Debit | Kredit |
|---|---|---|
| Penjualan tunai | `1101` Kas | `4101` Pendapatan Penjualan |
| Penjualan QRIS | `1102` Bank & QRIS | `4101` Pendapatan Penjualan |
| Penjualan online | `1103` Saldo Platform Online (nilai bersih) dan `6101` Beban Komisi Platform (komisi) | `4101` Pendapatan Penjualan (nilai kotor) |
| HPP setiap penjualan | `5101` Harga Pokok Penjualan | `1301` Persediaan Bahan Baku |
| Pembelian bahan | `1301` Persediaan Bahan Baku | `1101` Kas |
| Beban operasional | Akun beban yang dipilih (`61xx`) | `1101` Kas |

**Penjelasan Asal Angka HPP:** Halaman **Jurnal Umum** sengaja tidak menampilkan rincian HPP agar tabel akuntansi ringkas. Asal angka HPP dapat ditelusuri langsung pada:
1. Tabel **Pemakaian Bahan Baku (HPP)** di halaman detail penjualan (`/penjualan/{id}` untuk Kasir dan `/owner/verifikasi/penjualan/{id}` untuk Owner).
2. Tab **Analisis HPP & Marjin** di halaman **Laba Rugi** (`/owner/laporan/laba-rugi?tab=hpp`).

#### D. Daftar Akun (COA) & Channel Penjualan Baku

**Daftar Akun (COA) Baku (`16 akun`):**
- `1101` Kas (*Aset*, Debit)
- `1102` Bank & QRIS (*Aset*, Debit)
- `1103` Saldo Platform Online (*Aset*, Debit)
- `1301` Persediaan Bahan Baku (*Aset*, Debit)
- `1501` Peralatan (*Aset*, Debit)
- `2101` Utang Usaha (*Kewajiban*, Kredit)
- `3101` Modal Pemilik (*Ekuitas*, Kredit)
- `4101` Pendapatan Penjualan (*Pendapatan*, Kredit)
- `4102` Potongan Penjualan (*Pendapatan*, Debit)
- `5101` Harga Pokok Penjualan (*Beban*, Debit)
- `6101` Beban Komisi Platform (*Beban*, Debit)
- `6102` Beban Gaji (*Beban*, Debit)
- `6103` Beban Listrik & Air (*Beban*, Debit)
- `6104` Beban Gas (*Beban*, Debit)
- `6105` Beban Sewa (*Beban*, Debit)
- `6199` Beban Lain-lain (*Beban*, Debit)

**Channel Penjualan Baku:** `Di Tempat` (0%), `GoFood` (20%), `GrabFood` (20%), `ShopeeFood` (20%). Persentase komisi dapat diubah oleh Kasir melalui Master Channel Penjualan.

#### E. Aturan Transaksi & Buku Besar Lainnya

- **Atomisitas Verifikasi:** Persetujuan penjualan gagal jika stok salah satu bahan kurang; tidak ada pemotongan stok sebagian dan status tetap `menunggu`.
- **Keunikan Nota & Pesanan:** Nomor nota tidak boleh ganda untuk supplier yang sama (`uk_supplier_nota`); nomor pesanan tidak boleh ganda untuk channel yang sama (`uk_channel_pesanan`).
- **Selisih Komisi Online:** Komisi dihitung dari persentase channel atau dari nilai bersih yang diisi Kasir. Bila selisihnya lebih dari **Rp100** dari komisi standar, Kasir wajib mencentang kotak konfirmasi.
- **Ketahanan Form:** Isian form tidak hilang saat penyimpanan gagal (`old()`), dan baris pertama form transaksi (penjualan di tempat, penjualan online, dan pembelian) selalu kosong.
- **Akun Lawan Buku Besar (Penjualan):** `1301` Persediaan Bahan Baku berpasangan dengan `5101` Harga Pokok Penjualan; `4101` Pendapatan Penjualan berpasangan dengan `1101`/`1102`/`1103` dan `6101` (jika ada komisi).

---

## 4. Alur Proses

### 4.1 Diagram Alur Utama Transaksi & Verifikasi

```mermaid
flowchart TD
    A[Kasir membuka form transaksi] --> B[Baris pertama kosong, isi item/nominal]
    B --> C{Validasi & keunikan nota/pesanan lolos?}
    C -- Tidak --> D[Kembali ke form dengan pesan error & old input]
    C -- Ya --> E[Simpan transaksi dengan status: menunggu]
    E --> F[Stok, harga rata-rata, & jurnal BELUM berubah]
    F --> G[Owner buka /owner/verifikasi & lihat detail]
    G --> H{Keputusan Owner}
    H -- Tolak + alasan wajib --> I[Status: ditolak, alasan tampil di Kasir]
    I --> J[Kasir buat transaksi baru jika perlu]
    H -- Setujui --> K{Stok cukup? khusus penjualan}
    K -- Tidak --> L[Gagal: transaksi tetap menunggu, stok utuh]
    K -- Ya --> M[Status: terverifikasi, stok/harga & jurnal diposting]
    M --> N[Masuk Dashboard & Laporan Owner]
```

### 4.2 Rincian Langkah & Alur Alternatif

1. **Penjualan Di Tempat (`/penjualan/di-tempat/tambah`):**
   - Kasir memilih pelanggan (opsional), metode pembayaran (`Tunai` atau `QRIS`), serta memilih menu dan kuantitas (tanpa field diskon).
   - *Alternatif gagal:* jika validasi gagal, sistem kembali ke form dengan mempertahankan isian `old()`.
2. **Penjualan Online dengan OCR (`/penjualan/online/tambah`):**
   - Kasir dapat memfoto/mengunggah screenshot struk agar Tesseract.js (`public/js/ocr-struk-online.js`) mengisi daftar menu & harga secara otomatis, atau mengisi manual.
   - Kasir memilih channel aktif, mengisi nomor pesanan platform, dan opsional mengisi nilai bersih diterima. Jika selisih komisi > Rp100, centang konfirmasi wajib diisi.
   - *Alternatif:* nomor pesanan ganda untuk channel yang sama ditolak dan kembali ke form dengan `old()`.
3. **Pembelian Bahan (`/pembelian/create`):**
   - Kasir memilih supplier, mengisi nomor nota & tanggal, memilih bahan baku, jumlah beli, satuan (sesuai tabel konversi), dan harga beli.
   - *Alternatif:* nomor nota ganda untuk supplier yang sama ditolak dan kembali ke form dengan `old()`.
4. **Pengeluaran Beban (`/beban/create`):**
   - Kasir memilih tanggal, `Akun COA` beban aktif, nama beban, dan nominal total.
5. **Verifikasi Owner (`/owner/verifikasi` & `/owner/verifikasi/{jenis}/{id}`):**
   - Owner melihat antrean `menunggu`, membuka detail nota, lalu memilih **Setujui** atau **Tolak** (wajib mengisi alasan).
   - *Alternatif:* klik ganda pada Setujui diabaikan secara idempoten; penolakan tanpa alasan ditolak validasi.
6. **Pendaftaran & Pembukaan Kunci Akun (`/register` & `/owner/pengguna`):**
   - Pendaftar mengisi nama, username, email, dan password → akun terbuat dengan status `Menunggu`.
   - Owner mengaktifkan akun tersebut di `/owner/pengguna`. Jika Kasir salah password 5 kali, akun terkunci dan Owner membukanya via tombol **Buka Kunci**.

---

## 5. Panduan UI/UX

### 5.1 Tata Letak & Responsivitas

- **Desktop:** Sidebar tetap di kiri lebar `248px` (`w-sidebar`), topbar di atas tinggi `72px` (`h-topbar`), area konten utama memakai `ml-sidebar` dan lebar maksimal `1240px`.
- **Mobile/HP (< `lg`):** Sidebar tersembunyi (`-translate-x-full`) dan dibuka melalui tombol hamburger di topbar (`sidebarBuka` Alpine.js + backdrop hitam transparan). Tabel dibungkus `overflow-x-auto`.
- **Cetak / Unduh PDF:** Elemen `aside`, `header`, dan `.no-print` disembunyikan via `@media print` saat `window.print()` dipanggil.

### 5.2 Struktur Menu Sidebar

- **Kasir:** `Dashboard` · *Transaksi*: `Penjualan Di Tempat`, `Penjualan Online`, `Pembelian Bahan`, `Pengeluaran Beban` · *Master Data*: `Menu & Resep`, `Bahan Baku`, `Pelanggan`, `Supplier`, `Channel Penjualan`.
- **Owner:** `Dashboard`, `Verifikasi Transaksi` · *Laporan Operasional*: `Laporan Penjualan`, `Laporan Pembelian`, `Persediaan Bahan Baku` · *Akuntansi*: `Chart of Accounts`, `Jurnal Umum`, `Buku Besar` · *Laporan Keuangan*: `Laba Rugi` · *Pengaturan*: `Pengguna`.

### 5.3 Gaya Visual (Konfigurasi Tailwind di `layouts/app.blade.php`)

- **Tipografi:** `Plus Jakarta Sans` (Google Fonts, bobot 400, 500, 600, 700).
- **Palet Warna:**
  - Latar halaman (`page`): `#FFFBF5`, kartu (`surface`): `#FFFFFF`, halus (`subtle`): `#F7F3EE`, garis (`line`): `#E8E2DA`.
  - Teks utama (`ink`): `#1F1F1F`, teks sekunder (`muted`): `#757575`.
  - Aksen utama (`primary`): `50: #FFF3E6`, `100: #FFE0BF`, `500: #F57C00`, `600: #E06A00`.
  - Status: `secondary` (`#FFF8E1` / `#9A6B00`), `success` (`#E8F5E9` / `#2E7D32`), `danger` (`#FDECEC` / `#D32F2F`).
- **Radius Sudut:** tombol `8px` (`btn`), kartu `12px` (`card`), ubin `10px` (`tile`).

### 5.4 Prinsip Interaksi

- Input nominal uang memakai `public/js/uang.js` (ketik tanpa titik ribuan).
- Baris pertama form transaksi selalu kosong dan wajib dipilih.
- Tidak ada tombol Hapus di seluruh sistem, dan tidak ada tombol Edit pada transaksi.

---

## 6. Desain Database

Basis data menggunakan **18 tabel** (tidak termasuk tabel `migrations` bawaan Laravel).

### 6.1 Entity Relationship Diagram (ERD)

```mermaid
erDiagram
    users ||--o{ penjualan : "mencatat"
    users ||--o{ pembelian : "mencatat"
    users ||--o{ beban : "mencatat"
    pelanggan ||--o{ penjualan : "opsional"
    channel_penjualan ||--o{ penjualan : "saluran"
    supplier ||--o{ pembelian : "pemasok"
    penjualan ||--|{ detail_penjualan : "memiliki"
    menu ||--o{ detail_penjualan : "dipesan"
    menu ||--o{ resep : "komposisi"
    bahan_baku ||--o{ resep : "dipakai"
    bahan_baku ||--o{ konversi_satuan : "konversi_app"
    pembelian ||--|{ detail_pembelian : "memiliki"
    bahan_baku ||--o{ detail_pembelian : "dibeli"
    penjualan ||--o{ pemakaian_bahan : "hpp"
    bahan_baku ||--o{ pemakaian_bahan : "keluar"
    pembelian ||--o{ jurnal_umum_pembelian : "menghasilkan"
    coa ||--o{ jurnal_umum_pembelian : "akun"
    penjualan ||--o{ jurnal_umum_penjualan : "menghasilkan"
    coa ||--o{ jurnal_umum_penjualan : "akun"
    beban ||--o{ jurnal_umum_beban : "menghasilkan"
    coa ||--o{ jurnal_umum_beban : "akun"
```

### 6.2 Skema 18 Tabel

> Catatan relasi: `konversi_satuan.bahan_baku_id`, `resep.konversi_satuan_id`, `detail_pembelian.konversi_satuan_id`, `beban.kode_akun`, serta `diverifikasi_oleh` (pada `penjualan`, `pembelian`, dan `beban`) adalah **relasi di tingkat aplikasi**, bukan *foreign key constraint* di database.

1. **`users`**: `id_user` (PK, bigint), `username` (varchar 50, unique), `name` (varchar 100), `email` (varchar 100, unique), `password` (varchar 255), `role` (enum `owner,kasir`, default `kasir`), `status` (enum `Aktif,NonAktif,Menunggu`, default `Aktif`), `gagal_login` (tinyint unsigned, default 0), `terkunci_pada` (timestamp, nullable), `remember_token`, `timestamps`.
2. **`supplier`**: `id_supplier` (PK, bigint), `nama_supplier` (varchar 100, unique), `no_hp` (varchar 15), `alamat` (text, nullable), `timestamps`.
3. **`pelanggan`**: `id_pelanggan` (PK, bigint), `nama_pelanggan` (varchar 100, indexed), `no_hp` (varchar 15, nullable), `alamat` (text, nullable), `timestamps`.
4. **`bahan_baku`**: `id_bahan_baku` (PK, bigint), `nama_bahan_baku` (varchar 100, unique), `satuan` (enum `kg,gram,liter,ml,pcs`), `stok` (decimal 12,3), `stok_minimum` (decimal 12,3), `harga_rata_rata` (decimal 15,2), `timestamps`.
5. **`konversi_satuan`**: `id` (PK, bigint), `bahan_baku_id` (bigint unsigned, indexed; relasi aplikasi ke `bahan_baku`), `nama_satuan` (varchar 50), `faktor` (decimal 14,4, default 1), `timestamps`.
6. **`menu`**: `id_menu` (PK, bigint), `nama_menu` (varchar 100, unique), `kategori_menu` (enum `Makanan,Minuman,Tambahan`), `harga_jual` (decimal 15,2), `status` (enum `Tersedia,Habis`, default `Tersedia`), `timestamps`.
7. **`resep`**: `id_resep` (PK, bigint), `id_menu` (FK → `menu`), `id_bahan_baku` (FK → `bahan_baku`), `konversi_satuan_id` (bigint unsigned, nullable; relasi aplikasi ke `konversi_satuan`), `jumlah_pakai` (decimal 12,3), `jumlah_input` (decimal 14,4, nullable; angka asli sesuai input), `timestamps`, unique `uk_menu_bahan`.
8. **`channel_penjualan`**: `id_channel` (PK, bigint), `nama_channel` (varchar 50, unique), `status` (enum `Aktif,NonAktif`), `persen_komisi` (decimal 5,2), `timestamps`.
9. **`coa`**: `kode_akun` (PK, char 4), `nama_akun` (varchar 100), `kategori` (enum `Aset,Kewajiban,Ekuitas,Pendapatan,Beban`), `saldo_normal` (enum `Debit,Kredit`), `saldo_awal` (decimal 15,2), `aktif` (boolean, default true), `timestamps`.
10. **`pembelian`**: `id_pembelian` (PK, bigint), `id_supplier` (FK → `supplier`), `id_user` (FK → `users`), `no_nota` (varchar 50), `tanggal_pembelian` (date, indexed), `total_pembelian` (decimal 15,2), `status` (varchar 20, default `menunggu`), `diverifikasi_oleh` (bigint unsigned, nullable; relasi aplikasi ke `users`), `diverifikasi_pada` (timestamp, nullable), `alasan_ditolak` (text, nullable), `timestamps`, unique `uk_supplier_nota`.
11. **`detail_pembelian`**: `id_detail_pembelian` (PK, bigint), `id_pembelian` (FK → `pembelian`), `id_bahan_baku` (FK → `bahan_baku`), `konversi_satuan_id` (bigint unsigned, nullable; relasi aplikasi ke `konversi_satuan`), `qty` (decimal 12,3), `harga_beli` (decimal 15,2), `subtotal` (decimal 15,2).
12. **`penjualan`**: `id_penjualan` (PK, bigint), `id_user` (FK → `users`), `id_pelanggan` (FK nullable → `pelanggan`), `id_channel` (FK → `channel_penjualan`), `no_nota` (varchar 20, unique), `tanggal_penjualan` (datetime, indexed), `metode_pembayaran` (enum `Tunai,QRIS,Saldo Platform`), `komisi` (decimal 15,2), `diskon` (decimal 15,2; *belum digunakan di aplikasi*), `total_penjualan` (decimal 15,2), `no_pesanan_channel` (varchar 50, nullable), `bukti_path` (varchar 255, nullable; *belum digunakan di aplikasi*), `ocr_teks` (text, nullable), `status` (varchar 20, default `menunggu`), `diverifikasi_oleh` (bigint unsigned, nullable; relasi aplikasi ke `users`), `diverifikasi_pada` (timestamp, nullable), `alasan_ditolak` (text, nullable), `timestamps`, unique `uk_channel_pesanan`.
13. **`detail_penjualan`**: `id_detail_penjualan` (PK, bigint), `id_penjualan` (FK → `penjualan`), `id_menu` (FK → `menu`), `qty` (int unsigned), `harga_satuan` (decimal 15,2), `subtotal` (decimal 15,2).
14. **`pemakaian_bahan`**: `id_pemakaian` (PK, bigint), `id_penjualan` (FK → `penjualan`), `id_bahan_baku` (FK → `bahan_baku`), `jumlah_pakai` (decimal 12,3), `harga_pokok` (decimal 15,2), `subtotal` (decimal 15,2).
15. **`beban`**: `id_beban` (PK, bigint), `id_user` (FK → `users`), `tanggal_beban` (date, indexed), `kode_akun` (char 4, nullable; relasi aplikasi ke `coa`), `nama_beban` (varchar 150), `total` (decimal 15,2), `status` (varchar 20, default `menunggu`), `diverifikasi_oleh` (bigint unsigned, nullable; relasi aplikasi ke `users`), `diverifikasi_pada` (timestamp, nullable), `alasan_ditolak` (text, nullable), `timestamps`.
16. **`jurnal_umum_pembelian`**: `id` (PK, bigint), `id_pembelian` (FK → `pembelian`), `kode_akun` (FK char 4 → `coa`), `debit` (decimal 15,2), `kredit` (decimal 15,2), `created_at` (timestamp, nullable).
17. **`jurnal_umum_penjualan`**: `id` (PK, bigint), `id_penjualan` (FK → `penjualan`), `kode_akun` (FK char 4 → `coa`), `debit` (decimal 15,2), `kredit` (decimal 15,2), `created_at` (timestamp, nullable).
18. **`jurnal_umum_beban`**: `id` (PK, bigint), `id_beban` (FK → `beban`), `kode_akun` (FK char 4 → `coa`), `debit` (decimal 15,2), `kredit` (decimal 15,2), `created_at` (timestamp, nullable).

---

## 7. Kebutuhan Non-Fungsional

1. **Keamanan & Kontrol Akses:**
   - Autentikasi berbasis session Laravel dengan proteksi CSRF (`@csrf`), pembatasan laju `throttle:5,1` pada `POST /login` dan `POST /register`, serta penguncian akun otomatis setelah 5 kali gagal login.
   - Pemisahan rute ketat melalui middleware `auth`, `user.aktif`, `role:kasir`, dan `role:owner`.
2. **Keutuhan Data:**
   - Seluruh proses verifikasi (perubahan stok, harga rata-rata, `pemakaian_bahan`, dan jurnal) dibungkus `DB::transaction` dengan `lockForUpdate()` dan bersifat idempoten.
   - Tidak ada aksi hapus data master maupun transaksi, dan transaksi yang sudah tersimpan tidak dapat diedit.
3. **Tampilan di HP (Responsif) & Cetak:**
   - Sidebar mendukung mode laci geser (*drawer*) pada layar kecil (`lg:hidden`), `overflow-x-hidden` pada body, dan `overflow-x-auto` pada tabel.
   - Mode cetak (`@media print`) menyembunyikan navigasi dan filter agar laporan siap disimpan sebagai PDF via dialog cetak browser.

---

## 8. Batasan & Out of Scope

Hal-hal berikut **tidak** termasuk dalam cakupan sistem RemboKas:
- Uang diterima dari pelanggan, kembalian, dan cetak struk belanja.
- Integrasi API langsung dengan GoFood, GrabFood, dan ShopeeFood.
- *Payment gateway* atau QRIS dinamis.
- Pembelian kredit, pencatatan utang, dan piutang.
- Diskon dan promo.
- Satuan khusus seperti potong, ekor, tray, karung, atau sendok.
- Penyusutan bahan, retur, dan stok opname.
- OCR untuk nota pembelian.
- Neraca, laporan arus kas, perpajakan, dan penggajian.
- Banyak cabang, serta aplikasi khusus Android atau iOS.

---

## 9. Kriteria Penerimaan

- [ ] Pendaftar baru berstatus `Menunggu`, gagal login sebelum disetujui Owner, dan akun terkunci setelah 5 kali salah password hingga dibuka Owner.
- [ ] Seluruh rute Kasir hanya bisa diakses peran `kasir` dan rute `/owner/*` hanya bisa diakses peran `owner`.
- [ ] Form penjualan di tempat, penjualan online, dan pembelian terbuka dengan baris pertama kosong, mempertahankan isian `old()` saat gagal simpan, dan mengetik nominal tanpa titik ribuan.
- [ ] Pemindaian struk online (OCR) mengisi daftar menu dan harga; selisih komisi > Rp100 mewajibkan centang konfirmasi.
- [ ] Transaksi baru berstatus `menunggu` dan belum mengubah stok, harga rata-rata, jurnal, maupun angka dashboard/laporan.
- [ ] Menyetujui transaksi di `/owner/verifikasi/{jenis}/{id}` memperbarui stok, harga rata-rata, dan jurnal seimbang tepat satu kali; penolakan wajib mengisi alasan yang tampil di Kasir.
- [ ] Satuan pembelian (`3,000 kg`) tampil sesuai satuan pilihan pada detail verifikasi dan detail bahan baku; kolom `satuan`, `stok`, dan `harga_rata_rata` terkunci saat edit bahan baku.
- [ ] Jurnal Umum menampilkan 5 kolom berpasangan tanpa rincian HPP; Buku Besar menampilkan akun lawan yang tepat (`1301` → `5101`, `4101` → akun penerimaan + `6101`).
- [ ] Laba Rugi dan tab Analisis HPP & Marjin hanya menghitung transaksi `terverifikasi`.
- [ ] Tidak ada aksi hapus di seluruh aplikasi dan tidak ada edit transaksi.

---

## 10. Daftar Istilah

| Istilah | Pengertian |
|---|---|
| **HPP** | Harga Pokok Penjualan, yaitu total biaya bahan baku yang terpakai untuk menghasilkan menu yang terjual. |
| **BOM** | *Bill of Materials* (resep), yaitu daftar bahan baku beserta takaran per porsi untuk satu menu. |
| **COA** | *Chart of Accounts* (bagan akun), yaitu daftar kode dan nama akun akuntansi yang digunakan dalam penjurnalan. |
| **OCR** | *Optical Character Recognition*, yaitu teknologi pembacaan teks dari gambar struk pesanan online menggunakan Tesseract.js. |
| **Jurnal Umum** | Catatan kronologis ayat debit dan kredit yang seimbang dari transaksi pembelian, penjualan, dan beban yang telah diverifikasi. |
| **Buku Besar** | Ringkasan mutasi debit, kredit, dan saldo berjalan per akun COA beserta keterangan akun lawannya. |
| **Harga Rata-Rata** | Metode penilaian persediaan (*moving average*) yang memperbarui harga satuan stok setiap kali ada pembelian disetujui. |
| **Komisi Platform** | Potongan biaya dari platform pesan-antar online (seperti GoFood, GrabFood, ShopeeFood) yang dicatat ke akun `6101`. |
