<?php

namespace App\Support;

use App\Models\Penjualan;
use App\Models\User;
use Carbon\Carbon;

/** Batas data bulan berjalan untuk role di config('roles.month_locked'). */
class MonthLock
{
    public static function applies(?User $user = null): bool
    {
        $user ??= auth()->user();

        return $user !== null && $user->hasRole(config('roles.month_locked', []));
    }

    public static function start(): Carbon
    {
        return now()->startOfMonth();
    }

    /** Tanggal dipaksa berada di antara awal bulan dan hari ini. Isian tidak valid = awal bulan. */
    public static function clamp($value): string
    {
        try {
            $date = is_string($value) && $value !== '' ? Carbon::parse($value) : self::start();
        } catch (\Throwable $e) {
            $date = self::start();
        }

        return $date->max(self::start())->min(now())->toDateString();
    }

    /** Batasi query ke bulan berjalan. */
    public static function restrict($query, string $column = 'created_at')
    {
        return self::applies() ? $query->where($column, '>=', self::start()) : $query;
    }

    /** Untuk nota penjualan: bulan berjalan, ditambah piutang lama yang belum lunas. */
    public static function restrictSales($query)
    {
        if (! self::applies()) {
            return $query;
        }

        return $query->where(fn ($q) => $q->where('penjualans.created_at', '>=', self::start())
            ->orWhere('penjualans.payment_status', '!=', 'lunas'));
    }

    public static function allowsSale(Penjualan $sale): bool
    {
        return ! self::applies()
            || $sale->created_at >= self::start()
            || ($sale->payment_status ?? 'lunas') !== 'lunas';
    }
}