# Todolist Revisi Besar: Outlet–Divisi, Nota, Diskon & Pajak

Status: **Tahap 0–G dan revisi tambahan sudah dikirim. Urutan barang di nota sudah OK. Tahap H dan I dikirim, menunggu uji.** (per 30/12/2026)

## Ringkasan progres
| Bagian | Status |
|---|---|
| Tahap 0: Persiapan | Selesai, kecuali centang "database uji" |
| Tahap A–E2: Divisi, penjualan per role, PPh, diskon & pajak, piutang | Sudah dikirim |
| Tahap F–G: Nomor nota dan template | Sudah dikirim, menunggu konfirmasi uji |
| Revisi diskon di baris barang + Nota Fiktif disamakan | Sudah dikirim, menunggu konfirmasi uji |
| Revisi urutan barang di nota | Selesai, sudah OK |
| Tahap H: Retur & hapus penjualan | Sudah dikirim, menunggu uji |
| Tahap I: Laporan | Sudah dikirim, menunggu uji (belum dijalankan di sisi pengembang) |
| Tahap J: Uji akhir | **Berikutnya** |

**Masih terbuka:** isi P.O. Number di INV Arjuna (menunggu keputusan), dan DPP di ringkasan layar kasir (belum dihilangkan).

## Aturan kerja
- Todolist sudah di-OK.
- Dikerjakan per tahap, menunggu hasil tes sebelum lanjut. Todolist di-update tiap tahap.
- **Setiap pengiriman hasil:** selalu sertakan path tiap file, hanya file yang dibutuhkan, **jangan berbentuk zip**, **jangan ditempel di chat**.
- Template Word INV A4 Arjuna dan Decaa **diminta ke user sebelum masuk Tahap G**.
- Mulai dari data baru, tidak perlu migrasi data lama.

## Keputusan
- Divisi milik satu outlet, hanya penanda pendapatan (stok, harga, kas tidak dipisah).
- Superadmin bisa memberi user lebih dari satu divisi.
- Buka/tutup kasir, cash drawer, dan tampilan kasir **hanya untuk role `kasir`**. Role lain memakai form input penjualan biasa.
- PPN ditambahkan di atas harga, default 11% efektif, bisa diganti.
- Diskon bisa per barang dan per nota.
- PPh ikut kategori barang, otomatis terhitung bila Pajak dicentang, dan **memotong total yang dibayar**.
- PPh 22 untuk DPP di atas Rp2 juta; di bawah itu user tetap bisa memilih menghitungnya.
- Nomor nota: per jenis nota, reset tahunan. Arjuna `001/INV.AR/I/2026`, Decaa `001/INV.DC/I/2026`, struk 58/80 `001/INV.ST/I/2026` (satu urutan).
- Jenis nota boleh diganti; nomor lama ditandai **DIBATALKAN** dan tidak dipakai lagi.
- Nota Fiktif memakai model nota terbaru, nomornya diisi manual.
- Nomor nota satu urutan per jenis untuk **semua outlet**.
- Form penjualan biasa boleh **Belum Lunas** (tempo). Kasir tetap harus lunas.
- User dengan banyak divisi tetap dalam **satu outlet**; superadmin dan admin bebas memilih.
- Batas Rp2 juta dihitung dari **barang ber-PPh 22 saja**.
- Ganti jenis nota: **semua role selain kasir**, wajib isi alasan.
- Tarif PPN diganti lewat pengaturan (superadmin).

## Piutang dan akses
- Tempo boleh dibayar **parsial dan berkali-kali** (ada DP atau tanpa DP).
- Penjualan belum lunas masuk **Daftar Piutang** tersendiri.
- Role terikat outlet hanya bisa mengganti nota di outletnya.
- User yang divisinya sudah ditentukan superadmin **tidak bisa mengakses divisi lain** (jual, lihat, cetak, ganti nota, laporan). Superadmin dan admin bebas. User tanpa penetapan divisi memilih saat jual.
- Tempo boleh memakai customer **Umum**. Jatuh tempo opsional.
- Penjualan tempo diakui sebagai pendapatan **saat transaksi**, dengan kolom Terbayar dan Sisa.

## Contoh hitungan
| Baris | Nilai |
|---|---|
| Harga barang setelah diskon (DPP), kategori PPh 22 | 3.000.000 |
| PPN 11% | + 330.000 |
| PPh 22 1,5% | - 45.000 |
| **Total dibayar pembeli** | **3.285.000** |
| PPN (dilaporkan terpisah) | 330.000 |
| **Pendapatan bersih (DPP - PPh)** | **2.955.000** |

## Tahap 0: Persiapan
- [x] Keputusan K1–K20
- [x] Kirim `config/roles.php`, `config/laporan.php`, `vite.config.js`, `package.json`, `composer.json`
- [x] Keputusan K21
- [ ] Siapkan database uji

## Tahap A: Master Divisi
- [x] Migration `divisions` (outlet_id, nama, kode, aktif, soft delete) dan `division_user`
- [x] CRUD divisi di halaman outlet
- [x] Pilihan divisi (bisa lebih dari satu) di form user, hanya superadmin
- [x] `division_id` di `penjualans`

## Tahap B: Alur Penjualan per Role
### B1 (dikirim)
- [x] Pilih divisi di layar kasir (otomatis bila hanya satu), divalidasi server
- [x] Pembatasan divisi di daftar, ringkasan, rekap, detail, cetak, hapus penjualan
- [x] Role Kasir di form user, outlet wajib
### B2 (dikirim)
- [x] Role selain kasir: form input penjualan biasa (Blade + jQuery) tanpa sesi kasir
- [x] Status Lunas / Belum Lunas (pelunasan bertahap dikerjakan di E2)

## Tahap C: Kategori PPh
- [x] `categories.pph_type`: tidak ada / PPh 22 (1,5%) / PPh 23 (2%)
- [x] Form dan daftar kategori
- [x] Kolom `pph` di export, template, dan import kategori

## Tahap D: Pajak keluar dari Master Harga Jual
- [x] Hapus field pajak di form, tabel, dan hitungan (`PriceCalculator`)
- [x] Sesuaikan cek harga, label, export All Stock

## Tahap E: Diskon & Pajak di Penjualan (form biasa dan kasir)
- [x] Checkbox Diskon (per barang dan per nota, Rp / %) dan checkbox Pajak
- [x] Pengaturan tarif PPN
- [x] Hitung di server: subtotal → rafaksi → voucher → diskon barang → diskon nota → DPP → PPN → PPh
- [x] Opsi "tetap hitung PPh 22" bila di bawah Rp2 juta
- [x] Simpan snapshot: diskon, DPP, tarif dan nilai PPN, PPh per barang
- [x] Yang tidak dicentang tidak muncul sama sekali di nota
- [x] Sesuaikan BON/hold, kembalian, closing kasir

## Tahap E2: Piutang
- [x] Tabel pembayaran penjualan (tanggal, nominal, metode, referensi, pencatat)
- [x] Status otomatis: Belum Lunas / Sebagian / Lunas
- [x] Halaman Daftar Piutang: filter outlet, divisi, customer, umur piutang
- [x] Tambah pembayaran (tidak boleh melebihi sisa) dan riwayatnya
- [x] Nota menampilkan Terbayar dan Sisa bila belum lunas
- [x] Retur dan hapus penjualan menyesuaikan piutang

## Revisi tambahan: format rupiah (sebelum Tahap F)
- [x] Nominal pembayaran piutang
- [x] Diskon nota (form penjualan biasa dan kasir)
- [x] Diskon barang (form penjualan biasa dan kasir)
- [x] Perbaikan: hapus digit di input rupiah tidak lagi mengecilkan angka (`10.000` → `10`)

## Tahap F: Jenis Nota & Nomor Urut (dikirim, menunggu uji)
- [x] Jenis: Struk 58/80, INV A4 Arjuna, INV A4 Decaa. Hapus faktur
- [x] Tabel counter (dikunci agar tidak dobel) dan riwayat nomor (aktif / dibatalkan)
- [x] Pilih jenis nota saat menyimpan penjualan
- [x] Ganti jenis nota (selain kasir, wajib alasan): batalkan nomor lama, ambil nomor baru
- [x] Pindah 58 ↔ 80 tidak mengganti nomor

## Tahap G: Template Nota (dikirim, menunggu uji)
- [x] Struk 58/80 dengan blok diskon, PPN, PPh; hapus footer "sudah termasuk PPN"
- [x] Template INV A4 Arjuna dan INV A4 Decaa
- [x] Nota Fiktif memakai model baru dengan nomor manual
- [x] Isian manual Sales Person dan Shipped Via (penjualan, kasir, Nota Fiktif), menunggu uji
- [ ] Isi P.O. Number di INV Arjuna (masih "-", menunggu keputusan)

## Revisi tambahan: preview nota sebelum simpan (menunggu uji)
- [x] Tombol Preview Nota di form penjualan biasa dan kasir
- [x] Hitungan dan template sama dengan hasil cetak, tanpa menyimpan data atau memakai nomor
- [x] Perbaikan: error `Undefined variable $date` di INV A4

## Revisi tambahan: tampilan diskon (sebelum Tahap H, menunggu uji)
- [x] Diskon barang tampil di baris barangnya (form, detail, INV Arjuna, INV Decaa, struk 58/80)
- [x] Di bagian bawah hanya diskon nota, berlabel "Diskon"
- [x] Baris DPP dihilangkan dari form, detail, dan nota
- [x] Input "Dibayar" berformat rupiah
- [x] Perbaikan: diskon barang ikut dijumlahkan saat baris barang sama digabung

## Revisi tambahan: Nota Fiktif disamakan dengan penjualan (menunggu uji)
- [x] Diskon per barang dan per nota (Rp / %), Pajak (PPN dan PPh), opsi tetap hitung PPh 22
- [x] Harga, diskon, dan Dibayar berformat rupiah; tombol Lunas; jatuh tempo (kosong = tempo)
- [x] Preview Nota
- [x] INV Arjuna, INV Decaa, struk 58/80 Nota Fiktif mengikuti tampilan baru

## Revisi tambahan: urutan barang di nota (selesai)
- [x] Urutan barang di nota sama dengan urutan di form (saat simpan dan saat ditampilkan)

## Tahap H: Retur & Hapus Penjualan
- [x] Retur menghitung diskon, PPN, PPh secara proporsional (dikirim, menunggu uji)
- [x] Hapus penjualan menandai nomor nota DIBATALKAN (dikirim, menunggu uji)
- [x] Barang pengganti: barang yang sama tanpa selisih; barang lain kena PPN bila nota asal kena PPN (dikirim, menunggu uji)

## Tahap I: Laporan (dikirim, menunggu uji)
- [x] Filter outlet dan divisi di /penjualan, ringkasan, rekap, dashboard
- [x] Laporan penjualan (Excel & PDF) per outlet dan per divisi
- [x] Kolom: Bruto, Diskon, DPP, PPN, PPh 22, PPh 23, Total Diterima, Terbayar, Sisa, Pendapatan Bersih
- [x] Daftar nomor nota yang dibatalkan
- [x] Laporan Piutang, didaftarkan di `config/laporan.php` beserta filter divisi
- [x] Perbarui keterangan All Stock (tidak ada lagi HPP + Pajak)
- [x] Laporan Kasir dan Laba Rugi disesuaikan
- [x] Pembatasan divisi di dashboard, laporan Excel/PDF, dan retur

### Aturan yang dipakai di Tahap I (mohon dicek)
- Bruto = harga sebelum promo, voucher, dan diskon (Disc Toko sudah ada di harga). Diskon = promo + voucher + diskon barang + diskon nota.
- Pendapatan Bersih = DPP - PPh. PPN tidak dihitung sebagai pendapatan.
- Retur tampil sebagai baris sendiri pada tanggal retur (pengganti - diretur).
- Terbayar dan Sisa = posisi saat laporan dibuat, bukan posisi akhir periode.
- Bon dan Setoran disembunyikan saat disaring divisi (kas tidak dipisah).
- User ber-divisi: retur tanpa nota hanya terlihat oleh pembuatnya, dan tidak ikut laporan per divisi.
- Laba Rugi hanya untuk superadmin, admin, dan owner tanpa penetapan divisi.
- "Laporan Kasir" diartikan sebagai export `/laporan/penjualan-kasir`. Export ini dan Laba Rugi belum punya tombol di menu (sama seperti sebelumnya), diuji lewat URL.

### Uji Tahap I
- [ ] `php artisan optimize:clear` (tidak ada migration baru)
- [ ] /penjualan: pilih outlet, daftar divisi ikut tersaring; tabel, kartu, dan rekap cocok
- [ ] Dashboard: filter divisi mengubah angka
- [ ] Laporan Penjualan Outlet: 5 sheet terunduh; Total Diterima = DPP + PPN - PPh
- [ ] Ganti jenis nota lalu cek sheet "Nota Batal"
- [ ] Laporan Piutang: angka Sisa sama dengan halaman Daftar Piutang
- [ ] Login user ber-divisi: tidak bisa melihat divisi lain di dashboard, laporan, dan retur
- [ ] Buka /laporan/penjualan-kasir dan /laporan/labarugi

## Tahap J: Uji Akhir
- [ ] Skenario: tanpa centang, diskon saja, pajak saja, keduanya, campuran PPh, ganti nota, retur, tiap role
- [ ] Daftar file final dan langkah deploy