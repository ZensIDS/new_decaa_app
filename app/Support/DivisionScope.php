<?php

namespace App\Support;

use App\Models\Division;
use App\Models\Penjualan;
use Illuminate\Http\Request;

/**
 * Filter divisi untuk daftar, laporan, dan dashboard.
 * Nilai null = tidak dibatasi; array = hanya divisi tersebut.
 * User yang divisinya ditetapkan superadmin tidak bisa memilih divisi lain (403).
 */
class DivisionScope
{
    /** division_id dari request, sudah divalidasi terhadap hak user. */
    public static function requested(Request $request): ?int
    {
        if (! $request->filled('division_id')) {
            return null;
        }

        $id = (int) $request->input('division_id');
        $allowed = $request->user()?->assignedDivisionIds();
        abort_if(
            $allowed !== null && ! in_array($id, array_map('intval', $allowed), true),
            403,
            'Anda tidak memiliki akses ke divisi tersebut.'
        );

        return $id;
    }

    /** Divisi yang berlaku: pilihan filter, atau semua divisi milik user yang dibatasi. */
    public static function ids(Request $request): ?array
    {
        $id = self::requested($request);
        if ($id) {
            return [$id];
        }

        $allowed = $request->user()?->assignedDivisionIds();

        return $allowed === null ? null : array_map('intval', $allowed);
    }

    /** Batasi query nota ke divisi milik user login. */
    public static function restrict($query, string $column = 'division_id')
    {
        $allowed = auth()->user()?->assignedDivisionIds();

        return $allowed === null ? $query : $query->whereIn($column, $allowed);
    }

    /** 403 bila nota di luar outlet, divisi, atau periode user login. */
    public static function authorizeSale(Penjualan $sale): void
    {
        $user = auth()->user();
        abort_if(
            PenjualanFilter::isOutletBound($user) && (int) $sale->outlet_id !== (int) $user->outlet_id,
            403,
            'Anda tidak memiliki akses ke outlet tersebut.'
        );

        $allowed = $user?->assignedDivisionIds();
        abort_if(
            $allowed !== null && ! in_array($sale->division_id, $allowed),
            403,
            'Anda tidak memiliki akses ke penjualan divisi lain.'
        );
        abort_unless(MonthLock::allowsSale($sale), 403, 'Nota di luar bulan berjalan.');
    }

    /** Pilihan dropdown. Divisi nonaktif/terhapus tetap ada supaya riwayatnya bisa disaring. */
    public static function options(?int $outletId = null)
    {
        $user = auth()->user();
        $allowed = $user?->assignedDivisionIds();
        if (PenjualanFilter::isOutletBound($user)) {
            $outletId = (int) $user->outlet_id;
        }

        return Division::withTrashed()
            ->with('outlet')
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->when($allowed !== null, fn ($q) => $q->whereIn('id', $allowed))
            ->orderBy('outlet_id')
            ->orderBy('name')
            ->get();
    }

    public static function label(Division $division): string
    {
        $name = $division->name.($division->outlet ? ' ('.$division->outlet->name.')' : '');

        return $division->trashed() || ! $division->is_active ? $name.' - nonaktif' : $name;
    }

    /** "Divisi: ..." untuk kepala laporan. */
    public static function filterText(?array $ids): string
    {
        if ($ids === null) {
            return 'Divisi: Semua Divisi';
        }

        $names = Division::withTrashed()->whereIn('id', $ids)->orderBy('name')->pluck('name')->implode(', ');

        return 'Divisi: '.($names !== '' ? $names : '-');
    }
}