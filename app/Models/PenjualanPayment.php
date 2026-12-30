<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PenjualanPayment extends Model
{
    protected $fillable = [
        'penjualan_id', 'paid_at', 'amount', 'payment_method_id',
        'payment_method_name', 'reference', 'user_id',
    ];

    protected $casts = [
        'paid_at' => 'date',
        'amount' => 'float',
    ];

    public function user()
    {
        return $this->belongsTo(User::class);
    }
}