<?php

namespace App\Services;

use App\Models\Penjualan;
use App\Models\RefundPenjualan;

/**
 * Satu definisi angka keuangan penjualan untuk semua laporan.
 *
 *   Bruto             = harga barang sebelum promo, voucher, dan diskon (Disc Toko sudah ada di harga)
 *   Diskon            = promo + voucher + diskon barang + diskon nota
 *   DPP               = Bruto - Diskon
 *   Total Diterima    = DPP + PPN - PPh 22 - PPh 23 (nilai nota)
 *   Terbayar / Sisa   = posisi piutang SAAT INI
 *   Pendapatan Bersih = DPP - PPh 22 - PPh 23
 *
 * Retur = satu baris tersendiri pada tanggal retur, berisi (pengganti - diretur).
 */
class SaleFinanceReport
{
    public const KEYS = ['bruto', 'diskon', 'dpp', 'ppn', 'pph22', 'pph23', 'total', 'terbayar', 'sisa', 'bersih'];

    public const LABELS = [
        'bruto' => 'Bruto', 'diskon' => 'Diskon', 'dpp' => 'DPP', 'ppn' => 'PPN',
        'pph22' => 'PPh 22', 'pph23' => 'PPh 23', 'total' => 'Total Diterima',
        'terbayar' => 'Terbayar', 'sisa' => 'Sisa', 'bersih' => 'Pendapatan Bersih',
    ];

    public static function sale(Penjualan $sale): array
    {
        $total = (float) ($sale->grand_total ?? ((float) $sale->total - (float) $sale->discount));
        // Nota lama belum menyimpan rincian: nilai nota dianggap DPP.
        $legacy = (float) $sale->dpp <= 0 && (float) $sale->item_discount_total <= 0 && (float) $sale->nota_discount_total <= 0;
        $dpp = $legacy ? $total : (float) $sale->dpp;
        $diskon = (float) $sale->promotion_total + (float) $sale->voucher_total
            + (float) $sale->item_discount_total + (float) $sale->nota_discount_total;
        $paid = ($sale->payment_status ?? 'lunas') === 'lunas' ? $total : min((float) $sale->paid_amount, $total);
        $pph22 = (float) $sale->pph22_amount;
        $pph23 = (float) $sale->pph23_amount;

        return [
            'bruto' => $dpp + $diskon,
            'diskon' => $diskon,
            'dpp' => $dpp,
            'ppn' => (float) $sale->ppn_amount,
            'pph22' => $pph22,
            'pph23' => $pph23,
            'total' => $total,
            'terbayar' => $paid,
            'sisa' => max(0, $total - $paid),
            'bersih' => $dpp - $pph22 - $pph23,
        ];
    }

    /** Selisih retur. Butuh relasi items dan penjualan.items (withTrashed bila ada). */
    public static function refund(RefundPenjualan $refund): array
    {
        $types = $refund->penjualan?->items->pluck('pph_type', 'product_id') ?? collect();
        $out = array_fill_keys(self::KEYS, 0.0);
        $hasParts = (float) $refund->items->sum('dpp') > 0;

        foreach ($refund->items as $item) {
            $sign = $item->type === 'replacement' ? 1 : -1;
            $pph = (float) $item->pph_amount;
            $key = ($types[$item->product_id] ?? null) === 'pph23' ? 'pph23' : 'pph22';

            $out['diskon'] += $sign * (float) $item->discount;
            $out['dpp'] += $sign * (float) $item->dpp;
            $out['ppn'] += $sign * (float) $item->ppn_amount;
            $out[$key] += $sign * $pph;
        }

        // Retur lama tanpa rincian pajak.
        if (! $hasParts) {
            $out['dpp'] = (float) $refund->replacement_total - (float) $refund->returned_total;
        }

        $out['bruto'] = $out['dpp'] + $out['diskon'];
        $out['total'] = $out['dpp'] + $out['ppn'] - $out['pph22'] - $out['pph23'];
        // Selisih tukar barang dibayar saat itu juga.
        $out['terbayar'] = $out['total'];
        $out['bersih'] = $out['dpp'] - $out['pph22'] - $out['pph23'];

        return $out;
    }

    public static function sum(iterable $rows): array
    {
        $sum = array_fill_keys(self::KEYS, 0.0);
        foreach ($rows as $row) {
            foreach (self::KEYS as $key) {
                $sum[$key] += (float) ($row[$key] ?? 0);
            }
        }

        return $sum;
    }

    /** Rekap per outlet dan divisi dari baris yang punya kunci 'outlet' dan 'divisi'. */
    public static function byDivision(iterable $rows): array
    {
        return collect($rows)
            ->groupBy(fn ($row) => $row['outlet'].'|'.$row['divisi'])
            ->map(fn ($group) => [
                'outlet' => $group->first()['outlet'],
                'divisi' => $group->first()['divisi'],
                'trx' => $group->where('jenis', 'Penjualan')->count(),
            ] + self::sum($group))
            ->sortBy([['outlet', 'asc'], ['divisi', 'asc']])
            ->values()
            ->all();
    }
}