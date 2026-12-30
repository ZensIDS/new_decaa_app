<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaFiktifItem extends Model
{
    protected $table = 'nota_fiktif_items';

    protected $fillable = ['nota_fiktif_id', 'product_id', 'nama', 'satuan', 'qty', 'harga', 'subtotal', 'discount_type', 'discount_value', 'item_discount', 'pph_type'];

    protected $casts = [
        'qty' => 'float',
        'harga' => 'float',
        'subtotal' => 'float',
        'discount_value' => 'float',
        'item_discount' => 'float',
    ];

    public function nota()
    {
        return $this->belongsTo(NotaFiktif::class, 'nota_fiktif_id');
    }
}