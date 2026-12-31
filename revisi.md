# To-Do: Kasir untuk HP dan Tablet

## Aturan Kerja

- **Selalu perbarui to-do list ini** setiap ada tahap yang dikerjakan atau keputusan yang berubah.
- Kirim hanya file yang dibutuhkan, satu per satu. Jangan dalam bentuk zip.
- Jangan tempel isi file di chat.
- Selalu infokan path setiap file yang dikirim (folder dan nama file).
- Kerjakan bertahap.

## Keputusan

- Pembayaran, customer, metode bayar, voucher, promo, diskon, dan pajak ada di satu popup Bayar yang bisa di-scroll.
- Semua aksi punya tombol sentuh di layar. Shortcut F2–F10 tetap ada untuk laptop.
- Scan barcode hanya memakai kamera.
- Printer: thermal Bluetooth, tanpa aplikasi pihak ketiga, memakai Web Serial di Chrome Android dengan HTTPS.
- Jenis nota diatur di menu ⋮.

## Dikonfirmasi

- Perangkat hanya Android.
- "Tombol fisik" berarti tombol sentuh di layar.
- Kertas 58mm dan 80mm, dipilih per perangkat.
- Printer: Blueprint dan beberapa merek China lain.

## Belum Diketahui

- Cara koneksi yang dipakai tiap printer (Classic atau LE). Sementara kasir mendukung keduanya.

## Tahapan

### Tahap 1: Tes printer
- [x] Buat halaman tes dengan tombol Hubungkan Printer dan Tes Cetak
- [x] Coba di HP lewat Chrome (HTTPS) dengan printer asli

### Tahap 2: Layout kasir HP dan tablet
- [x] Layar utama: pencarian, keranjang, tombol qty, tombol Bayar
- [x] Tablet mendatar dibagi dua kolom
- [x] Shortcut F2–F10 tetap jalan

### Tahap 3: Popup Bayar
- [x] Pilih atau tambah customer
- [x] Voucher, promo, diskon, dan pajak
- [x] Tombol metode bayar dan nomor referensi
- [x] Keypad nominal, uang cepat, dan kembalian
- [x] Proses, lalu pilih Cetak atau Transaksi Baru

### Tahap 4: Fitur pendukung
- [x] Hold dan daftar hold yang tinggal diketuk
- [x] Menu ⋮: jenis nota, printer, preview

### Tahap 5: Scan kamera
- [x] Scan beruntun dengan bunyi "bip"
- [x] Cegah barang terhitung dobel

### Tahap 6: Cetak struk asli
- [ ] Struk ESC/POS untuk 58mm dan 80mm
- [ ] Sambungkan ke tombol Cetak, termasuk cetak ulang transaksi terakhir

### Tahap 7: Uji coba
- [ ] Tes tunai, non-tunai, voucher, dan hold di HP serta tablet
- [ ] Pastikan tampilan laptop tidak rusak

## Catatan Progres

- 31 Des 2026: To-do list dibuat. Belum ada kode yang diubah.
- 31 Des 2026: Halaman `public/tes-printer.html` dibuat, menunggu hasil tes di HP.
- 31 Des 2026: Tahap 1 selesai, tes cetak berhasil dengan printer asli.
- 31 Des 2026: Tahap 2 ditulis, menunggu build dan tes di HP serta tablet. Popup Bayar versi dasar sudah berfungsi (dirapikan di Tahap 3). Hold di layar sentuh menyusul di Tahap 4.
- 31 Des 2026: Tahap 3 ditulis, menunggu build dan tes. Nominal non-tunai otomatis sama dengan total.
- 31 Des 2026: Tahap 4 ditulis, menunggu build dan tes. Tombol sambung printer di menu ⋮ dikerjakan di Tahap 6.
- 31 Des 2026: Tahap 5 ditulis, menunggu build dan tes kamera di HP.