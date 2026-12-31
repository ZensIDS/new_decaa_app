<?php

namespace App\Support;

use App\Models\NotaFiktif;
use App\Models\Penjualan;
use Illuminate\Support\Carbon;

/** Bentuk data yang sama untuk INV A4 dari penjualan maupun Nota Fiktif. */
class InvoiceData
{
    public static function fromSale(Penjualan $sale): array
    {
        $sale->loadMissing(['customer', 'items.product' => fn ($q) => $q->withTrashed()]);

        $items = $sale->displayItems()->map(fn ($item) => [
            'name' => $item->product?->name ?? 'Produk',
            'qty' => $item->qty,
            'unit' => $item->product?->satuan,
            'price' => (float) $item->price,
            'discount' => (float) $item->item_discount,
            // Jumlah baris sudah dipotong diskon barang.
            'amount' => (float) ($item->subtotal ?? $item->qty * $item->price) - (float) $item->item_discount,
        ]);

        // Hanya baris yang benar-benar dipakai yang tampil di nota.
        $deductions = array_filter([
            'VOUCHER' => (float) $sale->voucher_total,
            'DISKON' => (float) $sale->nota_discount_total,
        ]);
        $rows = [];
        foreach ($deductions as $label => $value) {
            $rows[$label] = -$value;
        }
        if ($sale->use_tax) {
            $rows['PPN'] = (float) $sale->ppn_amount;
        }
        if ($sale->use_pph) {
            foreach (['PPh 22' => $sale->pph22_amount, 'PPh 23' => $sale->pph23_amount] as $label => $value) {
                if ($value > 0) {
                    $rows[$label] = -(float) $value;
                }
            }
        }

        $customer = $sale->customer;
        $remaining = (float) $sale->remaining;

        return [
            'code' => $sale->code,
            'date' => $sale->created_at,
            'customer' => $customer?->name ?? 'Umum',
            'address' => $customer?->alamat,
            'phone' => $customer?->no_telp,
            'sales' => $sale->sales_person,
            'shipped' => $sale->shipped_via,
            'terms' => $remaining > 0
                ? ($sale->due_date ? 'Jatuh tempo '.Carbon::parse($sale->due_date)->format('d/m/Y') : 'Tempo')
                : null,
            'items' => $items,
            'subtotal' => $items->sum('amount'),
            'rows' => $rows,
            'total' => (float) $sale->grand_total,
            'paid' => (float) $sale->paid_amount,
            'remaining' => $remaining,
            // Cetak per baris pembayaran tetap menampilkan Terbayar & Sisa walau sudah lunas.
            'show_paid' => request()->filled('pembayaran'),
        ];
    }

    public static function fromFiktif(NotaFiktif $nota): array
    {
        $items = $nota->items->map(fn ($item) => [
            'name' => $item->nama,
            'qty' => $item->qty + 0,
            'unit' => $item->satuan,
            'price' => (float) $item->harga,
            'discount' => (float) $item->item_discount,
            'amount' => (float) $item->subtotal - (float) $item->item_discount,
        ]);

        $rows = [];
        if ($nota->diskon > 0) {
            $rows['DISKON'] = -$nota->diskon;
        }
        if ($nota->ppn > 0) {
            $rows['PPN'] = $nota->ppn;
        }
        foreach (['PPh 22' => $nota->pph22_amount, 'PPh 23' => $nota->pph23_amount] as $label => $value) {
            if ($value > 0) {
                $rows[$label] = -(float) $value;
            }
        }
        $remaining = max(0, $nota->total - $nota->bayar);

        return [
            'code' => $nota->code,
            'date' => $nota->tanggal,
            'customer' => $nota->customer_nama ?: 'Umum',
            'address' => $nota->customer_alamat,
            'phone' => $nota->customer_telp,
            'sales' => $nota->sales_person,
            'shipped' => $nota->shipped_via,
            'terms' => $remaining > 0
                ? ($nota->due_date ? 'Jatuh tempo '.$nota->due_date->format('d/m/Y') : 'Tempo')
                : null,
            'items' => $items,
            'subtotal' => $items->sum('amount'),
            'rows' => $rows,
            'total' => $nota->total,
            'paid' => $nota->bayar,
            'remaining' => $remaining,
        ];
    }
}