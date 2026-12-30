<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    public const PPN_RATE = 'ppn_rate';
    public const DEFAULT_PPN_RATE = 11;

    protected $primaryKey = 'key';
    protected $keyType = 'string';
    public $incrementing = false;
    protected $fillable = ['key', 'value'];

    public static function ppnRate(): float
    {
        return (float) (static::find(self::PPN_RATE)?->value ?? self::DEFAULT_PPN_RATE);
    }
}