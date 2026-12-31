# To-Do List Revisi Hak Akses

Disusun 31 Desember 2026 · Status: bagian 2 sampai 8 sudah ditulis, belum diuji. Sisa: pembersihan role lama (bagian 2), persiapan, pengujian, dan go-live

## Catatan kerja

- **Selalu perbarui to-do list ini** setiap ada tahap yang dikerjakan atau keputusan yang berubah.
- Kirim hanya file yang dibutuhkan, satu per satu. Jangan dalam bentuk zip.
- Jangan tempel isi file di chat.
- Selalu infokan path setiap file yang dikirim (folder dan nama file).
- Kerjakan bertahap.
- Tanda centang berarti kodenya sudah ditulis. Pengujian dicatat di bagian 9.

## Keputusan yang dipakai

| Role | Akses | Divisi | Hapus data |
|---|---|---|---|
| Superadmin | Semua, termasuk Nota Fiktif, Saldo Customer, dan persetujuan hapus | Semua | Langsung |
| Manager | Seperti Superadmin, tanpa Saldo Customer dan persetujuan hapus | Semua | Minta persetujuan |
| Staff Manager | Seperti Manager, tanpa Nota Fiktif | 1 atau lebih | Minta persetujuan |
| Supervisor | Seperti Staff Manager, data bulan berjalan saja; penjualan dan piutang hanya lihat | 1 atau lebih | Minta persetujuan |
| Cashier | Tampilan kasir seperti sekarang | Tepat 1 | Seperti sekarang |

- Batas divisi berlaku di data penjualan dulu. Stok, pembelian, dan gudang belum dipisah per divisi.
- Akun customer tetap ada. Akun lama lainnya dihapus dan dibuat baru.
- Piutang yang belum lunas tetap terlihat oleh Supervisor, dari bulan mana pun.

## Sudah dikonfirmasi

Dijawab pada 31 Desember 2026.

- [x] Staff Manager dan Supervisor terikat **1 outlet**, dengan 1 atau lebih divisi di outlet itu.
- [x] Menu tanpa divisi (stok, pembelian, gudang) tetap terlihat oleh Staff Manager dan Supervisor.
- [x] Tiap role hanya bisa membuat dan mengubah akun role di bawahnya. Penetapan divisi tetap oleh Superadmin.
- [x] Persetujuan PO dan pengaturan pajak hanya untuk Superadmin dan Manager.

## 1. Persiapan

- [ ] Backup database dan kode.
- [ ] Siapkan server uji, terpisah dari server utama.
- [ ] Pastikan minimal satu akun Superadmin tetap aktif.

## 2. Dasar role

- [x] Ubah daftar role menjadi superadmin, manager, staff-manager, supervisor, kasir, customer.
- [ ] Hapus role admin, admin-gudang, owner, dan staff-outlet dari kode. Hak aksesnya sudah dicabut; sisa pengecekan lama dan seeder belum dibersihkan.
- [x] Sesuaikan hak akses di route, sidebar, dashboard, dan katalog laporan.
- [x] Pindahkan tugas gudang ke Superadmin, Manager, Staff Manager, dan Supervisor.

## 3. Kelola user

- [x] Sesuaikan form tambah dan ubah user dengan role baru.
- [x] Wajibkan outlet dan divisi untuk Staff Manager, Supervisor, dan Cashier. Akun yang dibuat selain Superadmin terkunci sampai diberi divisi.
- [x] Tolak Cashier dengan lebih dari 1 divisi.
- [x] User tanpa divisi aktif tidak boleh melihat data penjualan apa pun.

## 4. Persetujuan hapus

- [x] Berlakukan permintaan hapus untuk Manager, Staff Manager, dan Supervisor.
- [x] Tambahkan Nota Fiktif ke alur persetujuan hapus.
- [x] Pastikan hanya Superadmin yang bisa menyetujui atau menolak.

## 5. Menu khusus

- [x] Buka Nota Fiktif untuk Manager.
- [x] Pertahankan Saldo Customer hanya untuk Superadmin.

## 6. Batas divisi

- [x] Terapkan di daftar penjualan, detail nota, dan cetak ulang.
- [x] Terapkan di piutang, retur penjualan, dan rafaksi.
- [x] Terapkan di dashboard, rekap, laporan, export, dan preview.
- [x] Tolak akses lewat link langsung ke data divisi lain.
- [x] Batasi juga halaman customer, riwayat kasir, penjualan marketplace, export per supplier, dan permintaan hapus nota.

Catatan:

- Riwayat kasir untuk user ber-divisi (termasuk Cashier): hanya sesi sendiri atau kasir divisinya. Sesi yang memuat nota divisi lain atau tanpa divisi disembunyikan.
- Laporan Laba Rugi tetap tertutup untuk user ber-divisi.
- Laporan stok minimal memakai penjualan seluruh outlet, karena stok belum dipisah per divisi.

## 7. Batas bulan berjalan (Supervisor)

- [x] Kunci filter tanggal di dashboard, rekap, dan laporan ke bulan berjalan.
- [x] Paksa batas yang sama di server, termasuk export dan link langsung.
- [x] Hilangkan perbandingan dengan bulan sebelumnya di dashboard.
- [x] Tetap tampilkan piutang lama yang belum lunas.
- [x] Terapkan juga di riwayat belanja customer, riwayat kasir, dan penjualan marketplace.

Catatan:

- Supervisor tidak memproses retur penjualan (hanya melihat, lihat bagian 7B).
- Nota lama yang dilunasi oleh role lain tidak lagi terlihat oleh Supervisor.
- Belum dibatasi: kartu stok, daftar dan dokumen gudang/pembelian, dan blok gudang di dashboard. Laporan stok minimal tetap memakai rata-rata 3 bulan sebelumnya.
- Export pembelian dan penjualan per supplier sekarang menghitung tanggal akhir secara penuh (berlaku untuk semua role).

## 7B. Supervisor hanya melihat

- [x] Hilangkan tombol buat penjualan, retur/ganti barang, ganti jenis nota, dan bayar piutang.
- [x] Tolak aksi yang sama di server, termasuk kasir POS.
- [x] Rapikan kartu dan filter tanggal di dashboard.
- [ ] Uji: tombol tidak tampil dan link langsung ditolak.

## 8. Cashier

- [x] Pilih divisi otomatis dan tidak bisa diganti.
- [x] Pertahankan tampilan kasir dan batas data hari ini.

## 9. Pengujian

- [ ] Login tiap role, cek menu yang tampil dan yang harus tertutup.
- [ ] Coba buka link terlarang secara langsung.
- [ ] Uji Supervisor pada pergantian bulan.
- [ ] Uji Supervisor lewat link langsung: nota lama lunas tertutup, piutang lama terbuka, export bertanggal lama tetap berisi bulan berjalan.
- [ ] Uji permintaan hapus sampai disetujui dan ditolak.
- [ ] Uji transaksi kasir sampai cetak nota.
- [ ] Uji batas divisi: daftar customer, riwayat kasir, export per supplier, dan link nota divisi lain.

## 10. Go-live

- [ ] Hapus akun lama selain Superadmin dan customer.
- [ ] Buat akun baru beserta outlet dan divisinya.
- [ ] Pasang di server utama dan cek ulang login tiap role.