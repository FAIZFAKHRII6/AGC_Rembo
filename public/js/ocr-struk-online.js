/**
 * Pengurai teks OCR struk pesanan online (GoFood / GrabFood / ShopeeFood).
 * Mengubah teks hasil Tesseract menjadi: channel, nomor pesanan, nilai bersih,
 * dan baris menu {id_menu, qty, harga_satuan} yang dicocokkan ke master menu.
 */
(function (global) {
    'use strict';

    // Baris yang berisi kata-kata ini bukan baris menu.
    const KATA_BUKAN_MENU = /(sub\s*total|total|ongkir|ongkos|biaya|fee|diskon|discount|potongan|promo|voucher|pajak|tax|ppn|komisi|pembayaran|payment|tunai|cash|kembali|catatan|note|alamat|driver|pengemudi|customer|pelanggan|jam|tanggal|waktu)/i;
    const KATA_NILAI_BERSIH = /(pendapatan|penghasilan|diterima|bersih|net\s*(income|sales|amount)?|total\s*(untuk|ke)\s*(resto|merchant|toko)|dana\s*masuk)/i;
    const KATA_NO_PESANAN = /(order|pesanan|no\.?\s*pesanan|booking|id\s*pesanan|kode)/i;

    function normal(teks) {
        return teks.toLowerCase()
            .replace(/[^a-z0-9\s]/g, ' ')
            .replace(/\s+/g, ' ')
            .trim();
    }

    function jarakEdit(a, b) {
        if (Math.abs(a.length - b.length) > 2) return 99;
        const d = Array.from({ length: a.length + 1 }, (_, i) => [i]);
        for (let j = 1; j <= b.length; j++) d[0][j] = j;
        for (let i = 1; i <= a.length; i++) {
            for (let j = 1; j <= b.length; j++) {
                d[i][j] = Math.min(d[i - 1][j] + 1, d[i][j - 1] + 1, d[i - 1][j - 1] + (a[i - 1] === b[j - 1] ? 0 : 1));
            }
        }
        return d[a.length][b.length];
    }

    function kataCocok(kataMenu, kataBaris) {
        return kataBaris.some(k => k === kataMenu
            || (kataMenu.length >= 4 && k.length >= 4 && jarakEdit(kataMenu, k) <= (kataMenu.length >= 7 ? 2 : 1)));
    }

    /** Skor 0..1: porsi kata nama menu yang muncul di baris. */
    function skorMenu(menu, barisNormal) {
        const kataMenu = normal(menu.nama_menu).split(' ').filter(k => k.length > 1);
        const kataBaris = barisNormal.split(' ');
        if (!kataMenu.length) return 0;
        const cocok = kataMenu.filter(k => kataCocok(k, kataBaris)).length;
        return cocok / kataMenu.length;
    }

    function menuTerbaik(menus, baris) {
        const n = normal(baris);
        let terbaik = null;
        let skor = 0;
        for (const m of menus) {
            const s = skorMenu(m, n);
            // Seri → pilih nama yang lebih panjang (lebih spesifik).
            if (s > skor || (s === skor && terbaik && s > 0 && m.nama_menu.length > terbaik.nama_menu.length)) {
                terbaik = m;
                skor = s;
            }
        }
        return skor >= 0.6 ? { menu: terbaik, skor } : null;
    }

    /** Ambil semua nominal rupiah pada baris (>= 500), mis. "Rp 24.000" / "24,000" / "24000". */
    function nominal(baris) {
        const hasil = [];
        const pola = /(?:rp\.?\s*)?(\d{1,3}(?:[.,]\d{3})+|\d{3,7})(?:[.,]00)?(?!\d)/gi;
        let m;
        while ((m = pola.exec(baris)) !== null) {
            const angka = parseInt(m[1].replace(/[.,]/g, ''), 10);
            if (angka >= 500) hasil.push(angka);
        }
        return hasil;
    }

    /** Qty di awal baris ("2 Ayam", "2x Ayam", "2 x Ayam") atau di mana saja ("x2", "2x"). */
    function qtyDari(baris) {
        const awal = baris.match(/^\s*(\d{1,2})\s*[xX×]?\s+(?=[A-Za-z])/);
        if (awal) return parseInt(awal[1], 10);
        const kali = baris.match(/(?:^|\s)[xX×]\s*(\d{1,2})(?!\d)|(?:^|\s)(\d{1,2})\s*[xX×](?=\s|$)/);
        if (kali) return parseInt(kali[1] || kali[2], 10);
        return null;
    }

    function deteksiChannel(teks, channels) {
        const t = teks.toLowerCase();
        const kunci = [
            [/go\s*food|gojek|gobiz/, 'gofood'],
            [/grab/, 'grabfood'],
            [/shopee/, 'shopeefood'],
        ];
        for (const [pola, nama] of kunci) {
            if (pola.test(t)) {
                const ch = channels.find(c => normal(c.nama_channel).replace(/\s/g, '') === nama);
                if (ch) return ch;
            }
        }
        return null;
    }

    function deteksiNoPesanan(baris) {
        // Pola umum: GF-123..., F-123..., A-5ABC..., 2411xxxxxx (Shopee)
        const polaKode = /\b([A-Z]{1,4}-[A-Z0-9]{5,}(?:-[A-Z0-9]+)*)\b/;
        for (const b of baris) {
            if (KATA_NO_PESANAN.test(b)) {
                const k = b.match(polaKode) || b.match(/#?\s*([A-Z0-9]{8,})\b/);
                if (k) return k[1];
            }
        }
        for (const b of baris) {
            const k = b.match(polaKode);
            if (k) return k[1];
        }
        return '';
    }

    function deteksiNilaiBersih(baris) {
        for (const b of baris) {
            if (KATA_NILAI_BERSIH.test(b)) {
                const n = nominal(b);
                if (n.length) return n[n.length - 1];
            }
        }
        return '';
    }

    /**
     * Pengurai utama.
     * @returns {{idChannel, namaChannel, noPesanan, nilaiBersih, items: Array, takDikenal: string[]}}
     */
    function urai(teks, menus, channels) {
        const baris = teks.split(/\r?\n/).map(b => b.replace(/\s+/g, ' ').trim()).filter(Boolean);
        const channel = deteksiChannel(teks, channels || []);
        const items = [];
        const takDikenal = [];

        for (let i = 0; i < baris.length; i++) {
            const b = baris[i];
            if (KATA_BUKAN_MENU.test(b) || KATA_NILAI_BERSIH.test(b) || KATA_NO_PESANAN.test(b)) continue;

            const cocok = menuTerbaik(menus, b);
            if (!cocok) {
                // Baris berisi huruf + harga tapi tidak cocok menu mana pun → minta dicek Kasir.
                if (/[a-z]{3,}/i.test(b) && nominal(b).length) takDikenal.push(b);
                continue;
            }

            let qty = qtyDari(b);
            let harga = nominal(b);
            let teksAsal = b;

            // Struk sering memecah: nama menu di satu baris, qty/harga di baris berikutnya.
            const berikut = baris[i + 1];
            // Baris berikutnya hanya dipakai bila isinya angka/qty saja (bukan nama barang lain).
            if (berikut && !/[a-z]{3,}/i.test(berikut.replace(/rp/gi, '')) && !KATA_BUKAN_MENU.test(berikut)) {
                if (!harga.length && nominal(berikut).length) {
                    harga = nominal(berikut);
                    qty = qty || qtyDari(berikut);
                    teksAsal += ' / ' + berikut;
                    i++;
                }
            }

            qty = qty && qty > 0 ? qty : 1;
            const hargaMenu = Number(cocok.menu.harga_jual) || 0;
            let hargaSatuan = hargaMenu;
            if (harga.length) {
                // Angka terakhir pada baris biasanya subtotal (qty × harga).
                const angka = harga[harga.length - 1];
                hargaSatuan = qty > 1 && angka % qty === 0 && angka / qty >= hargaMenu * 0.5 ? angka / qty : angka;
            }

            // Menu sama muncul dua kali dengan harga sama → gabung qty.
            const ada = items.find(it => it.id_menu === cocok.menu.id_menu && it.harga_satuan === hargaSatuan);
            if (ada) {
                ada.qty += qty;
                ada.teks += ' + ' + teksAsal;
            } else {
                items.push({ id_menu: cocok.menu.id_menu, qty, harga_satuan: hargaSatuan, teks: teksAsal });
            }
        }

        return {
            idChannel: channel ? channel.id_channel : null,
            namaChannel: channel ? channel.nama_channel : '',
            noPesanan: deteksiNoPesanan(baris),
            nilaiBersih: deteksiNilaiBersih(baris),
            items,
            takDikenal,
        };
    }

    /**
     * Pra-proses gambar agar OCR lebih akurat: perbesar (min. lebar 1600px),
     * ubah ke abu-abu, dan naikkan kontras. Mengembalikan canvas untuk Tesseract.
     */
    function siapkanGambar(file) {
        return new Promise((resolve, reject) => {
            const url = URL.createObjectURL(file);
            const img = new Image();
            img.onload = () => {
                const skala = Math.min(3, Math.max(1, 1600 / img.width));
                const c = document.createElement('canvas');
                c.width = Math.round(img.width * skala);
                c.height = Math.round(img.height * skala);
                const ctx = c.getContext('2d');
                ctx.imageSmoothingQuality = 'high';
                ctx.drawImage(img, 0, 0, c.width, c.height);
                const data = ctx.getImageData(0, 0, c.width, c.height);
                const p = data.data;
                for (let i = 0; i < p.length; i += 4) {
                    const abu = 0.299 * p[i] + 0.587 * p[i + 1] + 0.114 * p[i + 2];
                    const kontras = Math.max(0, Math.min(255, (abu - 128) * 1.6 + 128));
                    p[i] = p[i + 1] = p[i + 2] = kontras;
                }
                ctx.putImageData(data, 0, 0);
                URL.revokeObjectURL(url);
                resolve(c);
            };
            img.onerror = () => { URL.revokeObjectURL(url); reject(new Error('gambar tidak bisa dibaca')); };
            img.src = url;
        });
    }

    global.OcrStruk = { urai, siapkanGambar, _internal: { nominal, qtyDari, menuTerbaik, normal } };
    if (typeof module !== 'undefined') module.exports = global.OcrStruk;
})(typeof window !== 'undefined' ? window : globalThis);
