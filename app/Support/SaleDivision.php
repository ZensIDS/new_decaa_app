<?php

namespace App\Support;

use App\Models\Division;
use App\Models\User;

/** Divisi aktif saat berjualan di kasir (disimpan di session, per outlet). */
class SaleDivision
{
    public static function sessionKey(int $outletId): string
    {
        return 'sale_division.'.$outletId;
    }

    /** Divisi terpilih. null = belum dipilih. Satu-satunya pilihan langsung dipakai. */
    public static function current(User $user, int $outletId): ?Division
    {
        $allowed = $user->allowedDivisions($outletId);

        if ($allowed->count() === 1) {
            return $allowed->first();
        }

        return $allowed->firstWhere('id', (int) session(self::sessionKey($outletId)));
    }

    /** Outlet yang belum punya divisi aktif tidak mewajibkan pilihan (kecuali user dibatasi). */
    public static function isRequired(User $user, int $outletId): bool
    {
        return $user->isDivisionRestricted()
            || Division::where('outlet_id', $outletId)->where('is_active', true)->exists();
    }
}