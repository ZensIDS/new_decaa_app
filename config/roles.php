<?php

/*
|--------------------------------------------------------------------------
| Definisi Role (satu sumber kebenaran)
|--------------------------------------------------------------------------
| Role disimpan sebagai string di kolom users.role.
| Urutan 'all' = tingkatan jabatan (paling atas dulu).
*/

return [

    'all' => ['superadmin', 'manager', 'staff-manager', 'supervisor', 'kasir', 'customer'],

    'labels' => [
        'superadmin'    => 'Superadmin',
        'manager'       => 'Manager',
        'staff-manager' => 'Staff Manager',
        'supervisor'    => 'Supervisor',
        'kasir'         => 'Cashier',
        'customer'      => 'Customer',
    ],

    // Akses seluruh menu (bukan berarti bebas divisi/outlet).
    'full_access' => ['superadmin', 'manager', 'staff-manager', 'supervisor'],

    // Tidak dibatasi divisi maupun outlet.
    'all_divisions' => ['superadmin', 'manager'],

    // Terikat ke satu outlet.
    'outlet_bound' => ['staff-manager', 'supervisor', 'kasir'],

    // Hanya melihat data bulan berjalan (piutang belum lunas tetap terlihat).
    'month_locked' => ['supervisor'],

    // Hanya melihat penjualan dan piutang: tidak bisa membuat transaksi atau menerima pembayaran.
    'sales_view_only' => ['supervisor'],

    'view_only_blocked_routes' => [
        'penjualan.create', 'penjualan.store', 'penjualan.preview', 'penjualan.products',
        'penjualan.nota', 'penjualan.payments.store',
        'refundPenjualan.create', 'refundPenjualan.store', 'refundPenjualan.invoices',
        'refundPenjualan.products', 'refundPenjualan.stocks',
        'outlet.show', 'cart.*', 'wishlist-pos.*', 'wishlist.move-to-cart',
        'cashier.open', 'cashier.change-shift', 'cashier.drawer-entry', 'cashier.close',
    ],

    // Boleh menghapus data langsung.
    'delete_direct' => ['superadmin'],

    // Hapus harus menunggu persetujuan.
    'delete_request' => ['manager', 'staff-manager', 'supervisor'],

    // Boleh menyetujui/menolak permintaan hapus.
    'delete_approver' => ['superadmin'],

    // Persetujuan PO dan pengaturan pajak.
    'approve_po_tax' => ['superadmin', 'manager'],

    // Nota Fiktif.
    'nota_fiktif' => ['superadmin', 'manager'],

    // Wajib diberi divisi; tanpa divisi tidak melihat data penjualan.
    'division_required' => ['staff-manager', 'supervisor', 'kasir'],

    // Hanya boleh tepat satu divisi.
    'single_division' => ['kasir'],

    'sales_dashboard' => ['superadmin', 'manager', 'staff-manager', 'supervisor', 'kasir'],
];