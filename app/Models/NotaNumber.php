<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class NotaNumber extends Model
{
    public const ACTIVE = 'aktif';
    public const CANCELLED = 'dibatalkan';

    protected $guarded = ['id'];

    protected $casts = ['cancelled_at' => 'datetime'];

    public function issuer()
    {
        return $this->belongsTo(User::class, 'issued_by');
    }

    public function canceller()
    {
        return $this->belongsTo(User::class, 'cancelled_by');
    }
}