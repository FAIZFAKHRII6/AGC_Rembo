@extends('layouts.app')

@section('title', 'Catat Penjualan Online')

@push('head')
    <script src="https://cdn.jsdelivr.net/npm/tesseract.js@5.1.1/dist/tesseract.min.js"></script>
@endpush

@push('styles')
    <style>
        @keyframes scanLaser {
            0% { top: 4px; opacity: 0.9; }
            50% { top: calc(100% - 6px); opacity: 1; }
            100% { top: 4px; opacity: 0.9; }
        }
        .scan-laser-line { animation: scanLaser 2.2s ease-in-out infinite; }
        .scan-grid-overlay {
            background-size: 20px 20px;
            background-image: linear-gradient(to right, rgba(245, 124, 0, 0.08) 1px, transparent 1px),
                              linear-gradient(to bottom, rgba(245, 124, 0, 0.08) 1px, transparent 1px);
        }
    </style>
@endpush

@section('content')
    <div x-data="penjualanOnline()" class="space-y-6" :class="(previewUrl || ocrRaw) ? 'xl:space-y-0 xl:grid xl:grid-cols-12 xl:gap-6 xl:items-start' : ''">
        {{-- Pemindai struk pesanan online (OCR) --}}
        <div class="bg-surface border border-line rounded-card p-6 shadow-sm" :class="(previewUrl || ocrRaw) ? 'xl:col-span-5 xl:sticky xl:top-24' : ''">
            <div class="flex flex-col sm:flex-row justify-between items-start sm:items-center gap-3 mb-4">
                <div>
                    <div class="flex items-center gap-2">
                        <span class="w-8 h-8 rounded-full bg-primary-100 text-primary-600 flex items-center justify-center font-bold">
                            <i data-lucide="scan" class="w-4 h-4"></i>
                        </span>
                        <h3 class="text-[16px] font-bold text-ink">Pindai Struk Pesanan Online (OCR)</h3>
                    </div>
                    <p class="text-[13px] text-muted mt-1">Foto atau unggah screenshot struk GoFood / GrabFood / ShopeeFood. Menu, qty, harga, dan nomor pesanan diisi otomatis ke form di bawah.</p>
                </div>
                <span x-show="isScanning" class="px-3 py-1 rounded-full text-[12px] font-bold bg-primary-50 text-primary-600 border border-primary-100 flex items-center gap-2">
                    <i data-lucide="loader-2" class="w-4 h-4 animate-spin"></i>
                    <span x-text="'Memindai: ' + progress + '%'"></span>
                </span>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-12 gap-6 items-center" :class="(previewUrl || ocrRaw) ? 'xl:grid-cols-1' : ''">
                {{-- Viewfinder kamera / pratinjau --}}
                <div class="md:col-span-5 relative w-full h-72 bg-slate-950 rounded-2xl overflow-hidden border-2 border-dashed border-slate-700 flex flex-col items-center justify-center text-center p-2 transition-all"
                     :class="[isScanning ? 'border-primary-500 shadow-md ring-2 ring-primary-500/30' : (cameraActive ? 'border-amber-500' : ''), (previewUrl || ocrRaw) ? 'xl:col-span-1' : '']">
                    <div class="absolute inset-0 scan-grid-overlay opacity-40 pointer-events-none"></div>
                    <div class="absolute top-3 left-3 w-6 h-6 border-t-2 border-l-2 border-primary-500 pointer-events-none z-30"></div>
                    <div class="absolute top-3 right-3 w-6 h-6 border-t-2 border-r-2 border-primary-500 pointer-events-none z-30"></div>
                    <div class="absolute bottom-3 left-3 w-6 h-6 border-b-2 border-l-2 border-primary-500 pointer-events-none z-30"></div>
                    <div class="absolute bottom-3 right-3 w-6 h-6 border-b-2 border-r-2 border-primary-500 pointer-events-none z-30"></div>

                    <video x-ref="videoElement" autoplay playsinline class="w-full h-full object-cover rounded-xl z-10" :class="cameraActive ? 'block' : 'hidden'"></video>
                    <canvas x-ref="canvasElement" class="hidden"></canvas>

                    <div x-show="!cameraActive && !previewUrl" class="relative z-10 space-y-2 pointer-events-none py-6">
                        <div class="w-14 h-14 mx-auto rounded-full bg-slate-800 text-primary-500 flex items-center justify-center border border-slate-700">
                            <i data-lucide="smartphone" class="w-7 h-7"></i>
                        </div>
                        <p class="text-[13px] font-semibold text-slate-200">Kamera / Pratinjau Struk</p>
                        <p class="text-[11px] text-slate-400">Buka kamera atau unggah screenshot struk</p>
                    </div>

                    <template x-if="!cameraActive && previewUrl">
                        <div class="relative w-full h-full flex items-center justify-center z-10">
                            <img :src="previewUrl" alt="Struk pesanan" class="max-h-full max-w-full object-contain rounded-lg">
                        </div>
                    </template>

                    <div x-show="isScanning || cameraActive" class="absolute left-2 right-2 h-1 bg-gradient-to-r from-transparent via-primary-500 to-transparent scan-laser-line shadow-[0_0_15px_#F57C00] z-20 pointer-events-none"></div>
                    <div x-show="isScanning" class="absolute inset-0 bg-primary-500/10 pointer-events-none z-10"></div>
                </div>

                {{-- Kontrol & hasil --}}
                <div class="md:col-span-7 space-y-4" :class="(previewUrl || ocrRaw) ? 'xl:col-span-1' : ''">
                    <details class="bg-subtle border border-line rounded-xl p-4" :open="!(previewUrl || ocrRaw)">
                        <summary class="cursor-pointer text-[13px] font-bold text-ink flex items-center gap-1.5">
                            <i data-lucide="info" class="w-4 h-4 text-primary-600"></i> Tips pemindaian akurat
                        </summary>
                        <ul class="text-[12px] text-muted space-y-1 list-disc list-inside mt-2">
                            <li>Screenshot langsung dari aplikasi merchant lebih akurat daripada foto layar.</li>
                            <li>Pastikan nama menu, qty, harga, dan nomor pesanan terlihat utuh.</li>
                            <li>Selalu cek ulang hasil di tabel sebelum menyimpan; baris yang tidak dikenali ditampilkan di bawah.</li>
                        </ul>
                    </details>

                    <div class="flex flex-wrap items-center gap-3">
                        <template x-if="!cameraActive">
                            <button type="button" @click="bukaKamera()" :disabled="isScanning"
                                    class="inline-flex items-center gap-2 px-5 py-2.5 bg-primary-600 hover:bg-primary-500 disabled:opacity-40 text-white rounded-btn text-[14px] font-bold shadow-md">
                                <i data-lucide="camera" class="w-4 h-4"></i>
                                <span x-text="previewUrl ? 'Foto Ulang' : 'Buka Kamera'"></span>
                            </button>
                        </template>
                        <template x-if="cameraActive">
                            <div class="flex items-center gap-2.5">
                                <button type="button" @click="jepretDanOcr()" class="inline-flex items-center gap-2 px-5 py-2.5 bg-success-700 hover:opacity-90 text-white rounded-btn text-[14px] font-bold shadow-md">
                                    <i data-lucide="camera" class="w-4 h-4"></i> Jepret &amp; Pindai
                                </button>
                                <button type="button" @click="tutupKamera()" class="px-3 py-2.5 bg-slate-200 hover:bg-slate-300 rounded-btn text-[13px] font-semibold text-slate-700">Batal</button>
                            </div>
                        </template>

                        <label x-show="!cameraActive" class="cursor-pointer inline-flex items-center gap-2 px-4 py-2.5 bg-subtle hover:bg-slate-200 border border-line rounded-btn text-[13px] font-semibold text-ink">
                            <i data-lucide="upload" class="w-4 h-4 text-muted"></i>
                            <span>Unggah Screenshot</span>
                            <input type="file" @change="unggahDanScan($event)" accept="image/*" class="hidden">
                        </label>

                        <button type="button" x-show="previewUrl && !cameraActive && !isScanning" @click="mulaiOcr()" class="text-[13px] font-semibold text-primary-600 hover:underline">Pindai Ulang</button>
                        <button type="button" x-show="previewUrl && !cameraActive && !isScanning" @click="batalFoto()" class="text-[13px] font-semibold text-danger-700 hover:underline">Reset</button>
                    </div>

                    <div x-show="isScanning" class="space-y-1.5">
                        <div class="flex justify-between text-[12px] font-semibold text-primary-600">
                            <span>Membaca teks struk...</span><span x-text="progress + '%'"></span>
                        </div>
                        <div class="w-full bg-line rounded-full h-2 overflow-hidden">
                            <div class="bg-primary-500 h-2 rounded-full transition-all duration-200" :style="'width: ' + progress + '%'"></div>
                        </div>
                    </div>

                    <div x-show="pesanOcr || ocrRaw" x-cloak class="p-3 rounded-lg border text-[12px]"
                         :class="hasilOcrOk ? 'bg-success-50 border-success-700/20 text-success-700' : 'bg-secondary-50 border-secondary-700/20 text-secondary-700'">
                        <div class="flex items-start justify-between gap-3">
                            <span class="font-semibold" x-text="pesanOcr"></span>
                            <button type="button" x-show="ocrRaw" @click="tampilkanTeks = !tampilkanTeks" class="font-bold underline text-[11px] shrink-0" x-text="tampilkanTeks ? 'Sembunyikan teks' : 'Lihat teks terbaca'"></button>
                        </div>
                        <template x-if="barisTakDikenal.length">
                            <div class="mt-2">
                                <p class="font-bold">Baris yang tidak dikenali (cek manual):</p>
                                <ul class="list-disc list-inside">
                                    <template x-for="b in barisTakDikenal"><li x-text="b"></li></template>
                                </ul>
                            </div>
                        </template>
                        <pre x-show="tampilkanTeks" class="mt-2 p-2 bg-white/70 rounded text-[11px] text-ink whitespace-pre-wrap max-h-48 overflow-auto" x-text="ocrRaw"></pre>
                    </div>
                </div>
            </div>
        </div>

        <form action="{{ route('penjualan.store') }}" method="POST" x-data="{ sedangSimpan: false }" @submit="if (sedangSimpan) { $event.preventDefault(); } else { sedangSimpan = true; }" class="bg-surface border border-line rounded-card p-6 space-y-6" :class="(previewUrl || ocrRaw) ? 'xl:col-span-7' : ''">
            @csrf
            <input type="hidden" name="tipe_channel" value="online">
            <input type="hidden" name="metode_pembayaran" value="Saldo Platform">
            <input type="hidden" name="ocr_teks" value="{{ old('ocr_teks', '') }}" :value="ocrRaw">

            <div class="grid grid-cols-1 md:grid-cols-3 gap-5">
                <div>
                    <label for="id_channel" class="text-[13px] font-bold text-ink">Channel Penjualan</label>
                    <select id="id_channel" name="id_channel" x-model.number="idChannel" @change="revisiKomisi()" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]" required>
                        <option value=""></option>
                        @foreach ($daftarChannel as $dc)
                            <option value="{{ $dc->id_channel }}" @selected((string) old('id_channel') === (string) $dc->id_channel)>{{ $dc->nama_channel }} ({{ $dc->persen_komisi }}%)</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="no_pesanan_channel" class="text-[13px] font-bold text-ink">Nomor Pesanan Platform</label>
                    <input id="no_pesanan_channel" type="text" name="no_pesanan_channel" value="{{ old('no_pesanan_channel', '') }}" x-model="noPesanan" placeholder="Contoh: GF-9821092" maxlength="50" required class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                    @error('no_pesanan_channel')<p class="mt-1 text-[12px] font-semibold text-danger-700">{{ $message }}</p>@enderror
                </div>
                <div>
                    <label for="nilai_bersih" class="text-[13px] font-bold text-ink">Nilai Bersih Diterima (Rp)</label>
                    <input id="nilai_bersih" type="text" inputmode="decimal" data-uang autocomplete="off" name="nilai_bersih" value="{{ old('nilai_bersih', '') }}" x-model="nilaiBersih" @input="revisiKomisi()" placeholder="Opsional" class="w-full h-10 px-3 mt-1 rounded-btn border border-line text-[14px]">
                </div>
            </div>

            {{-- Status Komisi --}}
            <div class="p-4 rounded-btn border" :class="selisih <= 100 ? 'bg-success-50 border-success-700/20 text-success-700' : 'bg-secondary-50 border-secondary-700/20 text-secondary-700'">
                <div class="flex flex-wrap justify-between items-center gap-2">
                    <div>
                        <span class="font-bold text-[14px]">Kalkulasi Komisi Platform:</span>
                        <p class="text-[13px] mt-0.5">Komisi Standar: <span class="font-bold" x-text="formatRupiah(komisiStandar)"></span> · Komisi Terhitung: <span class="font-bold" x-text="formatRupiah(komisiAktual)"></span></p>
                    </div>
                    <span class="px-3 py-1 rounded-full text-[12px] font-bold text-white" :class="selisih <= 100 ? 'bg-success-700' : 'bg-secondary-700'" x-text="selisih <= 100 ? 'Sesuai' : 'Selisih ' + formatRupiah(selisih)"></span>
                </div>
                <template x-if="selisih > 100">
                    <div class="mt-3 pt-3 border-t border-secondary-700/20">
                        <label class="flex items-center gap-2 cursor-pointer text-[13px] font-bold text-ink">
                            <input type="checkbox" required class="rounded border-line text-primary-600">
                            <span>Saya mengonfirmasi bahwa selisih komisi ini sesuai rincian aplikasi ojek online.</span>
                        </label>
                    </div>
                </template>
            </div>

            {{-- Baris Menu --}}
            <div>
                <div class="flex justify-between items-center mb-2">
                    <h4 class="text-[15px] font-bold text-ink">Daftar Menu (Harga Sesuai Struk)</h4>
                    <button type="button" @click="tambahBaris()" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center px-2 text-[13px] font-bold text-primary-600 hover:underline">+ Tambah Menu</button>
                </div>
                <div class="border border-line rounded-card overflow-x-auto">
                    <table class="w-full text-left">
                        <thead class="bg-subtle text-[12px] font-bold text-muted uppercase">
                            <tr><th class="px-4 py-3">Menu</th><th class="px-4 py-3 w-32">Kuantitas</th><th class="px-4 py-3 w-44 text-right">Harga Aplikasi (Rp)</th><th class="px-4 py-3 w-40 text-right">Subtotal</th><th class="px-4 py-3 w-16 text-center">Baris</th></tr>
                        </thead>
                        <tbody class="divide-y divide-line text-[14px]">
                            <template x-for="(b, idx) in items" :key="b.key">
                                <tr :class="b.dariOcr ? 'bg-primary-50/40' : ''">
                                    <td class="px-4 py-2.5">
                                        <select :name="'items[' + idx + '][id_menu]'" x-model.number="b.id_menu" @change="updateHarga(idx)" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px]">
                                            <option value=""></option>
                                            @foreach ($daftarMenu as $dm)
                                                <option value="{{ $dm->id_menu }}" :selected="b.id_menu == {{ $dm->id_menu }}">{{ $dm->nama_menu }}</option>
                                            @endforeach
                                        </select>
                                        <p x-show="b.dariOcr" class="text-[11px] text-primary-600 mt-1" x-text="'Dari struk: ' + b.dariOcr"></p>
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="number" :name="'items[' + idx + '][qty]'" x-model.number="b.qty" @input="revisiKomisi()" min="1" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-center">
                                    </td>
                                    <td class="px-4 py-2.5">
                                        <input type="text" inputmode="decimal" data-uang autocomplete="off" :name="'items[' + idx + '][harga_satuan]'" x-model="b.harga_satuan" @input="revisiKomisi()" required class="w-full h-9 px-2 rounded-btn border border-line text-[14px] text-right font-medium">
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-bold" x-text="formatRupiah(b.qty * b.harga_satuan)"></td>
                                    <td class="px-4 py-2.5 text-center">
                                        <button type="button" @click="hapusBaris(idx)" class="min-h-[44px] min-w-[44px] inline-flex items-center justify-center text-danger-700 hover:text-red-800 font-bold text-[18px] leading-none" aria-label="Hapus baris">&times;</button>
                                    </td>
                                </tr>
                            </template>
                        </tbody>
                    </table>
                </div>
            </div>

            <div class="flex justify-end gap-3 pt-4 border-t border-line">
                <a href="{{ route('penjualan.online') }}" class="px-5 py-2.5 bg-subtle border border-line rounded-btn text-[14px] font-bold">Batal</a>
                <button type="submit" :disabled="sedangSimpan" class="px-6 py-2.5 bg-primary-600 text-white rounded-btn text-[14px] font-bold hover:bg-primary-500 disabled:opacity-50" x-text="sedangSimpan ? 'Menyimpan...' : 'Simpan Pesanan Online'">Simpan Pesanan Online</button>
            </div>
        </form>
    </div>
@endsection

@push('scripts')
    @php
        $hargaMenuMap = $daftarMenu->pluck('harga_jual', 'id_menu');
        $awalOld = session()->hasOldInput() ? [
            'id_channel' => old('id_channel', ''),
            'no_pesanan' => old('no_pesanan_channel', ''),
            'nilai_bersih' => old('nilai_bersih', ''),
            'ocr_teks' => old('ocr_teks', ''),
            'items' => collect(old('items', []))->map(function ($it) use ($hargaMenuMap) {
                $idMenu = $it['id_menu'] ?? '';
                $harga = $it['harga_satuan'] ?? ($idMenu !== '' ? ($hargaMenuMap[$idMenu] ?? 0) : 0);
                return [
                    'id_menu' => $idMenu,
                    'qty' => (int) ($it['qty'] ?? 1),
                    'harga_satuan' => (float) $harga,
                ];
            })->values(),
        ] : null;
    @endphp
    <script src="{{ asset('js/ocr-struk-online.js') }}"></script>
    <script>
        function penjualanOnline() {
            const menus = @json($daftarMenu);
            const channels = @json($daftarChannel);
            const menuAwal = menus[0] || { id_menu: '', harga_jual: 0 };
            const segarkanIkon = () => { if (window.lucide) setTimeout(() => window.lucide.createIcons(), 50); };
            const awalOld = @json($awalOld);
            let kunci = 0;
            const barisBaru = (id_menu, qty, harga, dariOcr = '') => ({ key: ++kunci, id_menu, qty, harga_satuan: harga, dariOcr });

            return {
                // --- form ---
                idChannel: awalOld ? awalOld.id_channel : (channels[0] ? channels[0].id_channel : ''),
                noPesanan: awalOld ? awalOld.no_pesanan : '',
                nilaiBersih: awalOld ? awalOld.nilai_bersih : '',
                komisiStandar: 0,
                komisiAktual: 0,
                selisih: 0,
                items: awalOld && awalOld.items.length
                    ? awalOld.items.map(i => barisBaru(i.id_menu, i.qty, i.harga_satuan))
                    : [barisBaru(menuAwal.id_menu, 1, Number(menuAwal.harga_jual))],
                menus,

                // --- pemindai ---
                fileGambar: null,
                previewUrl: null,
                cameraActive: false,
                mediaStream: null,
                isScanning: false,
                progress: 0,
                ocrRaw: awalOld ? (awalOld.ocr_teks || '') : '',
                pesanOcr: awalOld && awalOld.ocr_teks ? 'Teks struk dari pengisian sebelumnya tersedia.' : '',
                hasilOcrOk: Boolean(awalOld && awalOld.ocr_teks),
                barisTakDikenal: [],
                tampilkanTeks: false,

                init() { this.revisiKomisi(); },

                async bukaKamera() {
                    this.batalFoto();
                    try {
                        this.mediaStream = await navigator.mediaDevices.getUserMedia({
                            video: { facingMode: 'environment', width: { ideal: 1920 }, height: { ideal: 1080 } }
                        });
                        this.$refs.videoElement.srcObject = this.mediaStream;
                        this.cameraActive = true;
                        segarkanIkon();
                    } catch (err) {
                        alert('Tidak dapat mengakses kamera: ' + (err.message || 'izin ditolak') + '. Gunakan tombol Unggah Screenshot.');
                    }
                },
                jepretDanOcr() {
                    const video = this.$refs.videoElement;
                    const canvas = this.$refs.canvasElement;
                    canvas.width = video.videoWidth || 1280;
                    canvas.height = video.videoHeight || 720;
                    canvas.getContext('2d').drawImage(video, 0, 0, canvas.width, canvas.height);
                    canvas.toBlob((blob) => {
                        if (!blob) return;
                        this.fileGambar = blob;
                        this.previewUrl = URL.createObjectURL(blob);
                        this.tutupKamera();
                        this.mulaiOcr();
                    }, 'image/jpeg', 0.95);
                },
                unggahDanScan(e) {
                    const file = e.target.files[0];
                    e.target.value = '';
                    if (!file) return;
                    this.batalFoto();
                    this.fileGambar = file;
                    this.previewUrl = URL.createObjectURL(file);
                    this.mulaiOcr();
                },
                tutupKamera() {
                    if (this.mediaStream) {
                        this.mediaStream.getTracks().forEach(t => t.stop());
                        this.mediaStream = null;
                    }
                    this.cameraActive = false;
                    segarkanIkon();
                },
                batalFoto() {
                    this.tutupKamera();
                    this.fileGambar = null;
                    if (this.previewUrl) { URL.revokeObjectURL(this.previewUrl); this.previewUrl = null; }
                    this.ocrRaw = '';
                    this.pesanOcr = '';
                    this.barisTakDikenal = [];
                },

                async mulaiOcr() {
                    if (!this.fileGambar) return;
                    this.isScanning = true;
                    this.progress = 0;
                    this.pesanOcr = '';
                    try {
                        const gambar = await OcrStruk.siapkanGambar(this.fileGambar);
                        const { data } = await Tesseract.recognize(gambar, 'ind+eng', {
                            logger: m => { if (m.status === 'recognizing text') this.progress = Math.round(m.progress * 100); }
                        });
                        this.ocrRaw = data.text;
                        this.terapkanHasil(OcrStruk.urai(data.text, this.menus, channels));
                    } catch (err) {
                        this.hasilOcrOk = false;
                        this.pesanOcr = 'Pemindaian gagal: ' + (err.message || err) + '. Isi form secara manual.';
                    } finally {
                        this.isScanning = false;
                        segarkanIkon();
                    }
                },

                terapkanHasil(h) {
                    if (h.idChannel) this.idChannel = h.idChannel;
                    if (h.noPesanan) this.noPesanan = h.noPesanan;
                    if (h.nilaiBersih) this.nilaiBersih = h.nilaiBersih;
                    if (h.items.length) {
                        this.items = h.items.map(it => barisBaru(it.id_menu, it.qty, it.harga_satuan, it.teks));
                    }
                    this.barisTakDikenal = h.takDikenal;
                    this.hasilOcrOk = h.items.length > 0;
                    const bagian = [h.items.length + ' menu'];
                    if (h.noPesanan) bagian.push('nomor pesanan');
                    if (h.namaChannel) bagian.push('channel ' + h.namaChannel);
                    if (h.nilaiBersih) bagian.push('nilai bersih');
                    this.pesanOcr = h.items.length
                        ? 'Terbaca: ' + bagian.join(', ') + '. Cek ulang sebelum menyimpan.'
                        : 'Tidak ada menu yang dikenali dari struk. Isi tabel secara manual atau pindai ulang dengan gambar yang lebih jelas.';
                    this.revisiKomisi();
                },

                tambahBaris() {
                    this.items.push(barisBaru(menuAwal.id_menu, 1, Number(menuAwal.harga_jual)));
                    this.revisiKomisi();
                },
                hapusBaris(idx) { if (this.items.length > 1) { this.items.splice(idx, 1); this.revisiKomisi(); } },
                updateHarga(idx) {
                    const m = this.menus.find(x => x.id_menu == this.items[idx].id_menu);
                    this.items[idx].harga_satuan = m ? Number(m.harga_jual) : 0;
                    this.revisiKomisi();
                },
                persenKomisi() {
                    const ch = channels.find(c => c.id_channel == this.idChannel);
                    return ch ? Number(ch.persen_komisi) : 0;
                },
                revisiKomisi() {
                    const bruto = this.items.reduce((t, i) => t + (i.qty * i.harga_satuan), 0);
                    this.komisiStandar = Math.round(bruto * this.persenKomisi() / 100);
                    if (this.nilaiBersih !== '' && !isNaN(this.nilaiBersih)) {
                        this.komisiAktual = Math.round(bruto - parseFloat(this.nilaiBersih));
                        this.selisih = Math.abs(this.komisiAktual - this.komisiStandar);
                    } else {
                        this.komisiAktual = this.komisiStandar;
                        this.selisih = 0;
                    }
                },
                formatRupiah(v) { return 'Rp ' + Number(v || 0).toLocaleString('id-ID'); }
            };
        }
    </script>
@endpush
