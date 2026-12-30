<?php

namespace App\Services;

use App\Models\PaymentMethod;
use App\Models\Penjualan;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Pelunasan bertahap nota tempo. Retur di aplikasi ini selalu tukar barang (selisih
 * dibayar saat itu juga), jadi retur tidak mengubah sisa piutang.
 */
class SalePaymentService
{
    public function add(Penjualan $penjualan, array $data, User $user): void
    {
        DB::transaction(function () use ($penjualan, $data, $user) {
            // Kunci nota supaya dua pembayaran bersamaan tidak melebihi sisa.
            $sale = Penjualan::whereKey($penjualan->id)->lockForUpdate()->first();
            if (! $sale) {
                throw new RuntimeException('Nota sudah terhapus.');
            }

            $amount = (int) $data['amount'];
            $remaining = (int) round($sale->remaining);
            if ($remaining <= 0) {
                throw new RuntimeException('Nota sudah lunas.');
            }
            if ($amount > $remaining) {
                throw new RuntimeException('Pembayaran melebihi sisa piutang (Rp'.number_format($remaining, 0, ',', '.').').');
            }

            $method = ! empty($data['payment_method_id']) ? PaymentMethod::find($data['payment_method_id']) : null;
            $methodName = $method?->name ?? 'Tunai';
            if (! preg_match('/tunai|cash/i', $methodName) && blank($data['reference'] ?? null)) {
                throw new RuntimeException('Nomor referensi wajib diisi untuk pembayaran non-tunai.');
            }

            $sale->payments()->create([
                'paid_at' => $data['paid_at'],
                'amount' => $amount,
                'payment_method_id' => $method?->id,
                'payment_method_name' => $methodName,
                'reference' => $data['reference'] ?? null,
                'user_id' => $user->id,
            ]);

            $sale->update([
                'paid_amount' => (float) $sale->paid_amount + $amount,
                'payment_status' => $amount === $remaining ? 'lunas' : 'sebagian',
            ]);
        });
    }
}