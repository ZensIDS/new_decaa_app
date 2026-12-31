<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Nota fiktif: hanya arsip dokumen. Tidak terhubung ke penjualan, stok, kas, maupun laporan.
 */
class NotaFiktif extends Model
{
    use SoftDeletes;

    protected $table = 'nota_fiktifs';

    protected $fillable = [
        'code', 'nota_type', 'sales_person', 'shipped_via', 'tanggal', 'outlet_nama', 'outlet_alamat', 'customer_nama', 'customer_alamat', 'customer_telp', 'kasir_nama',
        'metode_bayar', 'referensi', 'subtotal', 'diskon', 'ppn', 'total', 'bayar', 'kembali',
        'catatan', 'footer', 'created_by',
        'use_discount', 'use_tax', 'use_pph', 'force_pph22', 'discount_type', 'discount_value', 'item_discount_total',
        'ppn_rate', 'pph22_amount', 'pph23_amount', 'due_date',
    ];

    protected $casts = [
        'tanggal' => 'datetime',
        'subtotal' => 'float',
        'diskon' => 'float',
        'ppn' => 'float',
        'total' => 'float',
        'bayar' => 'float',
        'kembali' => 'float',
        'use_discount' => 'boolean',
        'use_tax' => 'boolean',
        'use_pph' => 'boolean',
        'force_pph22' => 'boolean',
        'discount_value' => 'float',
        'item_discount_total' => 'float',
        'ppn_rate' => 'float',
        'pph22_amount' => 'float',
        'pph23_amount' => 'float',
        'due_date' => 'date',
    ];

    public function items()
    {
        return $this->hasMany(NotaFiktifItem::class, 'nota_fiktif_id');
    }

    public function creator()
    {
        return $this->belongsTo(User::class, 'created_by');
    }
}