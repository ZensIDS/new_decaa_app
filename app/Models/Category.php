<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Category extends Model
{
    use SoftDeletes;

    public const PPH_NONE = 'none';
    public const PPH_22 = 'pph22';
    public const PPH_23 = 'pph23';

    public const PPH_LABELS = [
        self::PPH_NONE => 'Tidak ada',
        self::PPH_22 => 'PPh 22 (1,5%)',
        self::PPH_23 => 'PPh 23 (2%)',
    ];

    /** Tarif dalam persen. */
    public const PPH_RATES = [
        self::PPH_NONE => 0,
        self::PPH_22 => 1.5,
        self::PPH_23 => 2,
    ];

    protected $attributes = [
        'pph_type' => self::PPH_NONE,
    ];

    protected $fillable = [
        'name',
        'pph_type',
        // 'type', //unsued, currently just for experiment
        // 'outlet_id', //unsued, currently just for experiment
    ];

    // public function outlet()
    // {
    //     return $this->belongsTo(Outlet::class);
    // }

    public function getPphLabelAttribute(): string
    {
        return self::PPH_LABELS[$this->pph_type] ?? self::PPH_LABELS[self::PPH_NONE];
    }

    public function getPphRateAttribute(): float
    {
        return (float) (self::PPH_RATES[$this->pph_type] ?? 0);
    }
}