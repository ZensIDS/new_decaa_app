<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class Penjualan extends Model
{
    use SoftDeletes;

    protected $fillable = [
        'code',
        'nota_type',
        'sales_person',
        'shipped_via',
        'customer_id',
        'outlet_id',
        'division_id',
        'kasir_id',
        'cashier_session_id',
        'cashier_shift_id',
        'kas_id',
        'voucher_id',
        'salesman_id',
        'discount',
        'total',
        'subtotal',
        'discount_total',
        'promotion_total',
        'voucher_total',
        'grand_total',
        'paid_amount',
        'change_amount',
        'payment_method_id',
        'payment_method_name',
        'payment_reference',
        'status',
        'payment_status',
        'due_date',
        'use_tax',
        'use_pph',
        'nota_discount_type',
        'nota_discount_value',
        'item_discount_total',
        'nota_discount_total',
        'dpp',
        'ppn_rate',
        'ppn_amount',
        'pph22_amount',
        'pph23_amount',
    ];

    protected $casts = [
        'created_at' => 'datetime',
        'subtotal' => 'float',
        'discount_total' => 'float',
        'promotion_total' => 'float',
        'voucher_total' => 'float',
        'grand_total' => 'float',
        'paid_amount' => 'float',
        'change_amount' => 'float',
        'use_tax' => 'boolean',
        'use_pph' => 'boolean',
        'nota_discount_value' => 'float',
        'item_discount_total' => 'float',
        'nota_discount_total' => 'float',
        'dpp' => 'float',
        'ppn_rate' => 'float',
        'ppn_amount' => 'float',
        'pph22_amount' => 'float',
        'pph23_amount' => 'float',
    ];

    public function customer()
    {
        return $this->belongsTo(User::class, 'customer_id');
    }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class, 'outlet_id');
    }

    public function division()
    {
        return $this->belongsTo(Division::class)->withTrashed();
    }

    public function kasir()
    {
        return $this->belongsTo(User::class, 'kasir_id');
    }

    public function cashierSession()
    {
        return $this->belongsTo(CashierSession::class, 'cashier_session_id');
    }

    /** Kolom Shift: nama kasir shift, atau nama kassa (akun) bila diinput oleh selain role kasir. */
    public function getShiftNameAttribute(): ?string
    {
        return $this->cashierShift?->name
            ?? ($this->kasir && $this->kasir->role !== 'kasir' ? $this->kasir->name : null);
    }

    public function cashierShift()
    {
        return $this->belongsTo(CashierShift::class, 'cashier_shift_id');
    }

    public function kas()
    {
        return $this->belongsTo(Kas::class);
    }

    public function voucher()
    {
        return $this->belongsTo(Voucher::class);
    }

    public function salesman()
    {
        return $this->belongsTo(Salesman::class);
    }

    public function transaction()
    {
        return $this->hasOne(Transaction::class);
    }

    public function items()
    {
        return $this->hasMany(PenjualanItem::class);
    }

    /**
     * Item untuk TAMPILAN (detail nota, struk, faktur).
     *
     * Saat checkout, satu produk bisa terpecah jadi beberapa baris karena diambil dari batch stok
     * yang berbeda (FIFO) - itu benar untuk stok & HPP, tapi di nota terlihat seperti produk ganda.
     * Method ini menggabungkan baris dengan produk, harga satuan, harga dasar, dan serial yang sama
     * menjadi satu baris. Data di database TIDAK diubah, dan objek hasilnya tidak untuk di-save.
     */
    public function displayItems()
    {
        // Urut id = urutan input. Tanpa ini database bisa mengembalikan urutan indeks (owner_stock_id).
        return $this->items
            ->sortBy('id')
            ->groupBy(fn ($item) => implode('|', [
                $item->product_id,
                number_format((float) $item->price, 4, '.', ''),
                number_format((float) ($item->base_price ?? 0), 4, '.', ''),
                $item->serial_number ?? 'null',
            ]))
            ->map(function ($group) {
                if ($group->count() === 1) {
                    return $group->first();
                }

                $merged = clone $group->first();
                $merged->qty = (int) $group->sum('qty');
                $merged->subtotal = $group->sum(fn ($item) => (float) ($item->subtotal ?? ((float) $item->qty * (float) $item->price)));
                $merged->base_subtotal = $group->every(fn ($item) => is_null($item->base_subtotal))
                    ? null
                    : $group->sum(fn ($item) => (float) $item->base_subtotal);
                $merged->promotion_discount = $group->sum(fn ($item) => (float) ($item->promotion_discount ?? 0));
                $merged->item_discount = $group->sum(fn ($item) => (float) ($item->item_discount ?? 0));

                return $merged;
            })
            ->values();
    }

    public function refundPenjualans()
    {
        return $this->hasMany(RefundPenjualan::class);
    }

    public function vouchers()
    {
        return $this->belongsToMany(Voucher::class, 'voucher_redemptions')
            ->withPivot('outlet_id', 'cashier_id', 'code', 'type', 'value', 'amount')
            ->withTimestamps();
    }

    public function promotionApplications()
    {
        return $this->hasMany(PromotionApplication::class);
    }

    public function payments()
    {
        return $this->hasMany(PenjualanPayment::class);
    }

    /**
     * Posisi bayar untuk cetak nota; hanya di memori, jangan disimpan.
     * Tanpa $paymentId = nota asli (saat transaksi, termasuk DP).
     * Dengan $paymentId = setelah dipotong pembayaran sampai baris tersebut.
     */
    public function asOfPayment(?int $paymentId = null): self
    {
        $payments = $this->payments()->orderBy('paid_at')->orderBy('id')->get();

        if ($paymentId) {
            $index = $payments->search(fn ($payment) => $payment->id === $paymentId);
            abort_if($index === false, 404);
            $later = $payments->slice($index + 1);
        } else {
            // DP dibuat bersamaan dengan notanya (nomor nota pertama), sisanya pelunasan susulan.
            $savedAt = NotaNumber::where('penjualan_id', $this->id)->orderBy('id')->first()?->created_at ?? $this->created_at;
            $first = $payments->sortBy('id')->first();
            $downPayment = $first && $first->created_at <= $savedAt->copy()->addSeconds(5) ? $first->id : null;
            $later = $payments->reject(fn ($payment) => $payment->id === $downPayment);
        }

        if ($later->isNotEmpty()) {
            $this->paid_amount = max(0, (float) $this->paid_amount - (float) $later->sum('amount'));
            $this->change_amount = 0;
            $this->payment_status = $this->paid_amount >= (float) $this->grand_total
                ? 'lunas'
                : ($this->paid_amount > 0 ? 'sebagian' : 'belum');
        }

        return $this;
    }

    /** Sisa piutang; 0 untuk nota lunas. */
    public function getRemainingAttribute(): float
    {
        if (($this->payment_status ?? 'lunas') === 'lunas') {
            return 0;
        }

        return max(0, (float) $this->grand_total - (float) $this->paid_amount);
    }

    public function getPaymentStatusLabelAttribute(): string
    {
        return ['belum' => 'Belum Lunas', 'sebagian' => 'Sebagian'][$this->payment_status] ?? 'Lunas';
    }

    public function paymentMethod()
    {
        return $this->belongsTo(PaymentMethod::class);
    }

    public function getFinalTotalAttribute()
    {
        return $this->grand_total ?? $this->total - $this->discount;
    }
}