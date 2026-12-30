<?php

namespace App\Support;

use App\Models\Penjualan;
use App\Models\PenjualanItem;

/**
 * Nilai retur barang dari nota: mengikuti yang benar-benar ditagihkan untuk baris itu
 * (setelah voucher dan diskon, ditambah PPN, dikurangi PPh), dibagi sesuai qty.
 */
class ReturnValue
{
    /** Nilai satu baris penuh: diskon, dpp, ppn, pph. */
    public static function line(Penjualan $sale, PenjualanItem $item): array
    {
        // Nota lama belum menyimpan rincian: pakai jumlah barisnya.
        if ((float) $sale->dpp <= 0 && (float) $sale->item_discount_total <= 0 && (float) $sale->nota_discount_total <= 0) {
            return [
                'discount' => 0,
                'dpp' => (int) round((float) ($item->subtotal ?? $item->qty * $item->price)),
                'ppn' => 0,
                'pph' => 0,
            ];
        }

        return [
            'discount' => (int) round($item->voucher_discount + $item->item_discount + $item->nota_discount),
            'dpp' => (int) round($item->dpp),
            'ppn' => (int) round($item->ppn_amount),
            'pph' => (int) round($item->pph_amount),
        ];
    }

    /**
     * Bagian untuk $qty unit setelah $before unit pernah diretur. Dihitung kumulatif supaya
     * retur bertahap tidak selisih pembulatan: total seluruh retur = nilai baris.
     */
    public static function part(array $line, int $sold, int $before, int $qty): array
    {
        $share = fn (int $total, int $units) => $sold > 0 ? (int) round($total * $units / $sold) : 0;
        $part = array_map(fn ($total) => $share($total, $before + $qty) - $share($total, $before), $line);
        $part['total'] = $part['dpp'] + $part['ppn'] - $part['pph'];

        return $part;
    }

    /**
     * Nilai $units barang pengganti dari satu produk.
     * Unit yang sama dengan barang retur (sebanyak qty returnya) senilai barang returnya, jadi tanpa selisih.
     * Unit selebihnya memakai harga jual, ditambah PPN bila nota asal kena PPN.
     *
     * @param  array  $returned  ['qty', 'discount', 'dpp', 'ppn', 'pph'] dari barang retur produk yang sama
     */
    public static function replacement(array $returned, int $units, float $price, float $ppnRate): array
    {
        $qty = (int) ($returned['qty'] ?? 0);
        $same = min($units, $qty);
        $share = fn (string $key) => $qty > 0 ? (int) round((int) ($returned[$key] ?? 0) * $same / $qty) : 0;
        $base = (int) round(($units - $same) * $price);

        $part = [
            'discount' => $share('discount'),
            'dpp' => $share('dpp') + $base,
            'ppn' => $share('ppn') + (int) round($base * $ppnRate / 100),
            'pph' => $share('pph'),
        ];
        $part['total'] = $part['dpp'] + $part['ppn'] - $part['pph'];

        return $part;
    }
}