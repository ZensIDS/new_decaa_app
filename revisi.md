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
- Jenis nota dipilih di layar Bayar; printer diatur di menu sidebar Setting Printer.

## Dikonfirmasi

- Perangkat hanya Android.
- "Tombol fisik" berarti tombol sentuh di layar.
- Kertas 58mm dan 80mm, dipilih per perangkat.
- Printer: Blueprint dan beberapa merek China lain.

- Cetak ulang hanya untuk sesi kasir yang sedang buka; setelah tutup kasir tidak bisa diakses kasir.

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
- [x] Struk ESC/POS untuk 58mm dan 80mm
- [x] Sambungkan ke tombol Cetak, termasuk cetak ulang transaksi terakhir

### Tahap 6b: Setting Printer
- [x] Menu "Setting Printer" di layar kasir: hubungkan, ukuran kertas, tes cetak
- [x] Jenis nota dipilih di layar Bayar, sebelum Proses
- [x] Setelah Proses, tombol Print langsung mencetak
- [x] Daftar transaksi terakhir untuk cetak ulang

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
- 31 Des 2026: Tahap 6 ditulis, menunggu build dan tes cetak. Logo belum ikut dicetak.
- 31 Des 2026: Tahap 6b ditulis, menunggu build dan tes.
- 31 Des 2026: Setting Printer dipindah dari layar kasir ke sidebar; halaman struk mendapat tombol cetak Bluetooth. Menunggu build dan tes.

- 31 Des 2026: Perbaikan tombol Proses dan Bayar tenggelam di HP (tinggi layar 100dvh, tombol Proses dikunci di bawah). Menunggu build dan tes.
- 31 Des 2026: Header kasir HP diringkas (Cetak Ulang, Ganti shift, Kembali, Tutup kasir); Cari dan Scan berdampingan.


## Todolist baru (31 Des 2026)
- [x] 1. Nota fiktif: alamat dan data customer terisi otomatis seperti nota penjualan selain 58/80, tetap bisa diedit.
- [x] 2. Opname toko: hapus supplier. Barang tampil per kategori saja, tanpa dipisah supplier atau batch pembelian.
- [x] 3. Semua nota (penjualan dan fiktif): opsi tampilkan PPH, terpisah dari PPN.
- [x] 4. Tanggal penjualan selain dari kasir bisa dipilih manual.
- [x] 5. Hilangkan kode referensi di semua pembayaran.
- [x] 6. Piutang: tombol cetak di tiap baris daftar pembayaran (nota setelah dipotong pembayaran). Tombol cetak atas khusus nota asli.
- [x] 7. Daftar penjualan, kolom Shift: untuk penjualan selain dari kasir, isi nama kasir yang dipilih saat input.
- [x] 8. Perbaiki filter divisi di piutang.
- [x] 9. Daftar penjualan: filter Lunas/Belum Lunas dan label statusnya terlihat.

- 31 Des 2026: Item 5 ditulis, menunggu build dan tes. Kolom referensi dihapus dari form, tampilan, dan cetakan (kasir, penjualan, piutang, retur, pembayaran pembelian, nota fiktif). Kolom database dan data lama tetap ada. Tanpa migration.
- 31 Des 2026: Item 6 ditulis, menunggu build dan tes. Tombol cetak per baris pembayaran menampilkan posisi sampai pembayaran itu; "Cetak Nota Asli" menampilkan posisi saat transaksi (termasuk DP). Tanpa migration.
- 31 Des 2026: Item 7 diubah: tanpa migration dan tanpa pilihan kasir. Kolom Shift memakai nama kassa (akun) untuk penjualan yang diinput selain role kasir. Menunggu tes.
- 31 Des 2026: Item 8 ditulis: dropdown divisi piutang disamakan dengan penjualan (termasuk divisi nonaktif) dan langsung menyaring saat dipilih. Gejala awal belum dikonfirmasi, perlu dites.
- 31 Des 2026: Item 9 ditulis: filter Status pembayaran dan kolom label Lunas/Belum Lunas di daftar penjualan. Menunggu tes.