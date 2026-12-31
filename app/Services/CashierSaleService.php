<?php

namespace App\Services;

use App\Models\AppSetting;
use App\Models\CashierSession;
use App\Models\Category;
use App\Models\OutletPrice;
use App\Models\OwnerStock;
use App\Models\Penjualan;
use App\Models\Transaction;
use App\Models\Voucher;
use App\Models\VoucherRedemption;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class CashierSaleService
{
    public function __construct(
        private readonly PriceCalculator $calculator,
        private readonly OutletStockService $stockService,
        private readonly PromotionService $promotionService,
        private readonly SaleTaxCalculator $taxCalculator,
        private readonly NotaNumberService $notaNumbers
    ) {}

    public function checkout(Authenticatable $user, array $data): Penjualan
    {
        $outletId = (int) $data['outlet_id'];
        // plain = form penjualan biasa (selain kasir): barang dari form, tanpa sesi kasir, boleh tempo.
        $plain = ! empty($data['items']);

        $cart = $plain ? $this->itemsFromForm($data['items']) : $user->cart()
            ->wherePivot('outlet_id', (string) $outletId)
            ->withPivot('qty', 'serial_number', 'stock_id', 'owner_stock_id', 'outlet_id')
            ->get();

        // Pengaman terakhir: bila (karena data lama / race) satu produk ada di >1 baris keranjang,
        // gabungkan menjadi satu baris per produk supaya nota tidak menampilkan produk ganda.
        $cart = $cart->groupBy('id')->map(function ($rows) {
            $first = $rows->first();
            $first->pivot->qty = (int) $rows->sum(fn ($row) => (int) $row->pivot->qty);

            return $first;
        })->values();

        if ($cart->isEmpty()) {
            throw new RuntimeException('Keranjang masih kosong.');
        }

        return DB::transaction(function () use ($user, $data, $cart, $outletId, $plain) {
            $cashierSession = $plain ? null : CashierSession::query()
                ->where('outlet_id', $outletId)
                ->where('cashier_id', $user->getAuthIdentifier())
                ->where('status', 'open')
                ->lockForUpdate()
                ->first();
            if (! $plain && ! $cashierSession) {
                throw new RuntimeException('Buka kasir dan input saldo awal cash drawer sebelum memproses penjualan.');
            }
            $cashierShift = $cashierSession?->activeShifts()->first();
            if (! $plain && ! $cashierShift) {
                throw new RuntimeException('Isi nama kasir atau lakukan ganti shift sebelum memproses penjualan.');
            }

            $rules = OutletPrice::with('outlet')->where('outlet_id', $outletId)
                ->currentlyActive()
                ->get()
                ->keyBy('product_id');
            $allocations = [];
            $subtotal = 0;
            $discountTotal = 0;

            foreach ($cart as $product) {
                $requestedQty = max(1, (int) $product->pivot->qty);
                $stocks = $this->lockedStocksForCartItem($product, $outletId);
                $remaining = $requestedQty;
                // Harga jual memakai HPP terbaru untuk semua batch; stok tetap berkurang per batch (FIFO).
                $latestHpp = app(\App\Services\LatestHpp::class)->forProduct((int) $outletId, (int) $product->id);

                foreach ($stocks as $ownerStock) {
                    if ($remaining <= 0) {
                        break;
                    }

                    $qty = min($remaining, (int) $ownerStock->qty);
                    if ($qty <= 0) {
                        continue;
                    }

                    $price = $this->calculator->calculateItem(
                        $latestHpp,
                        $rules->get($product->id),
                        $product
                    );
                    $lineTotal = (int) ($price['price'] * $qty);
                    $allocations[] = compact('product', 'ownerStock', 'qty', 'price') + [
                        'line_total' => $lineTotal,
                        'remaining_total' => $lineTotal,
                    ];
                    $subtotal += $lineTotal;
                    $discountTotal += (int) ($price['disc_toko_amount'] * $qty);
                    $remaining -= $qty;
                }

                if ($remaining > 0) {
                    throw new RuntimeException("Stok outlet untuk {$product->name} tidak mencukupi.");
                }
            }

            // Active promotions are evaluated automatically. PromotionService
            // skips the ones whose item or minimum-purchase conditions are not
            // met, so they never block an otherwise valid checkout.
            $promotions = $this->promotionService->activeForOutlet($outletId, now(), true);

            $promotionResult = $this->promotionService->apply($allocations, $promotions, true);
            $allocations = $promotionResult['allocations'];
            $subtotal = (int) $promotionResult['subtotal'];
            $promotionTotal = (int) $promotionResult['promotion_total'];

            $vouchers = $this->lockedVouchers($data['voucher_codes'] ?? [], $outletId);
            $voucherAmounts = [];
            $lineBalances = collect($allocations)->mapWithKeys(fn ($allocation, $index) => [
                $index => $allocation['line_total'],
            ])->all();
            foreach ($vouchers as $voucher) {
                $eligibleIndexes = collect($allocations)
                    ->keys()
                    ->filter(fn ($index) => $voucher->appliesToProduct((int) $allocations[$index]['product']->id))
                    ->filter(fn ($index) => $lineBalances[$index] > 0)
                    ->values()
                    ->all();
                $voucherBase = array_sum(array_intersect_key($lineBalances, array_flip($eligibleIndexes)));
                $amount = (int) $this->calculator->voucherAmount($voucher, $voucherBase);
                if (empty($eligibleIndexes)) {
                    throw new RuntimeException("Voucher {$voucher->code} tidak berlaku untuk item transaksi.");
                }
                if ($amount <= 0 && (float) ($voucher->min_purchase ?? 0) > $voucherBase) {
                    throw new RuntimeException("Minimum pembelian voucher {$voucher->code} belum terpenuhi.");
                }
                $voucherAmounts[$voucher->id] = $amount;
                $this->reduceVoucherFromLines($lineBalances, $eligibleIndexes, $amount, $voucherBase);
            }

            $voucherTotal = array_sum($voucherAmounts);

            // Dihitung per produk (bukan per batch stok) supaya sama dengan perkiraan di form,
            // lalu dibagi kembali ke tiap baris batch.
            $groups = collect($allocations)->keys()->groupBy(fn ($index) => $allocations[$index]['product']->id);
            $discounts = ! empty($data['use_discount']) ? collect($data['items'] ?? $data['item_discounts'] ?? [])->keyBy('product_id') : collect();
            $taxLines = $groups->map(function ($indexes, $productId) use ($allocations, $lineBalances, $discounts) {
                return [
                    'amount' => (int) $indexes->sum(fn ($index) => $lineBalances[$index]),
                    'pph_type' => $allocations[$indexes->first()]['product']->category?->pph_type ?? Category::PPH_NONE,
                    'discount_type' => $discounts->get($productId)['discount_type'] ?? null,
                    'discount_value' => $discounts->get($productId)['discount_value'] ?? 0,
                ];
            })->all();
            $tax = $this->taxCalculator->calculate($taxLines, [
                'discount_type' => ! empty($data['use_discount']) ? ($data['discount_type'] ?? null) : null,
                'discount_value' => ! empty($data['use_discount']) ? ($data['discount_value'] ?? 0) : 0,
                'use_tax' => ! empty($data['use_tax']),
                'use_pph' => ! empty($data['use_pph']),
                'ppn_rate' => AppSetting::ppnRate(),
                'force_pph22' => ! empty($data['force_pph22']),
            ]);

            foreach ($groups as $productId => $indexes) {
                $line = $tax['lines'][$productId];
                $balances = $indexes->mapWithKeys(fn ($index) => [$index => (int) $lineBalances[$index]])->all();
                $item = $this->taxCalculator->prorate($line['item_discount'], $balances);
                $rest = collect($balances)->map(fn ($balance, $index) => $balance - $item[$index])->all();
                $nota = $this->taxCalculator->prorate($line['nota_discount'], $rest);
                $dpp = collect($rest)->map(fn ($amount, $index) => $amount - $nota[$index])->all();
                $ppn = $this->taxCalculator->prorate($line['ppn_amount'], $dpp);
                $pph = $this->taxCalculator->prorate($line['pph_amount'], $dpp);

                foreach ($indexes as $index) {
                    $allocations[$index]['tax'] = [
                        'voucher_discount' => $allocations[$index]['line_total'] - $balances[$index],
                        'item_discount' => $item[$index],
                        'nota_discount' => $nota[$index],
                        'dpp' => $dpp[$index],
                        'ppn_amount' => $ppn[$index],
                        'pph_type' => $line['pph_type'],
                        'pph_rate' => $line['pph_rate'],
                        'pph_amount' => $pph[$index],
                    ];
                }
            }

            $grandTotal = $tax['grand_total'];
            $paidAmount = (float) ($data['paid_amount'] ?? 0);
            if (! $plain && $paidAmount < $grandTotal) {
                throw new RuntimeException('Uang Diterima (F9) kurang dari Grand Total.');
            }

            $notaType = $data['nota_type'] ?? NotaNumberService::DEFAULT_TYPE;
            // Tanggal manual hanya untuk penjualan di luar kasir; jamnya mengikuti waktu input.
            $saleDate = $plain && ! empty($data['tanggal'])
                ? \Illuminate\Support\Carbon::parse($data['tanggal'])->setTimeFrom(now())
                : now();
            $issued = $this->notaNumbers->next($notaType, $saleDate);

            $order = Penjualan::create([
                'code' => $issued['code'],
                'nota_type' => $notaType,
                'sales_person' => $data['sales_person'] ?? null,
                'shipped_via' => $data['shipped_via'] ?? null,
                'customer_id' => filled($data['customer_id'] ?? null)
                    ? $data['customer_id']
                    : \App\Models\User::defaultCustomer()->id,
                'outlet_id' => $outletId,
                'division_id' => $data['division_id'] ?? null,
                'kasir_id' => $user->getAuthIdentifier(),
                'cashier_session_id' => $cashierSession?->id,
                'cashier_shift_id' => $cashierShift?->id,
                'payment_status' => $paidAmount >= $grandTotal ? 'lunas' : ($paidAmount > 0 ? 'sebagian' : 'belum'),
                'due_date' => $paidAmount >= $grandTotal ? null : ($data['due_date'] ?? null),
                'voucher_id' => $vouchers->first()?->id,
                'salesman_id' => $data['salesman_id'] ?? null,
                'discount' => $discountTotal,
                'total' => $grandTotal,
                'subtotal' => $subtotal,
                'discount_total' => $discountTotal,
                'promotion_total' => $promotionTotal,
                'voucher_total' => $voucherTotal,
                'use_tax' => ! empty($data['use_tax']),
                'use_pph' => ! empty($data['use_pph']),
                'nota_discount_type' => $tax['nota_discount_total'] > 0 ? $data['discount_type'] : null,
                'nota_discount_value' => $tax['nota_discount_total'] > 0 ? $data['discount_value'] : 0,
                ...\Illuminate\Support\Arr::only($tax, [
                    'item_discount_total', 'nota_discount_total', 'dpp', 'ppn_rate',
                    'ppn_amount', 'pph22_amount', 'pph23_amount',
                ]),
                'grand_total' => $grandTotal,
                'paid_amount' => $paidAmount,
                'change_amount' => max(0, $paidAmount - $grandTotal),
                'payment_method_id' => $data['payment_method_id'] ?? null,
                'payment_method_name' => $data['payment_method_name'] ?? null,
                'payment_reference' => $data['payment_reference'] ?? null,
                'status' => 'paid',
            ]);

            $order->forceFill(['created_at' => $saleDate])->save();

            $this->notaNumbers->record($order, $issued, $user->getAuthIdentifier());

            foreach ($allocations as $allocation) {
                $product = $allocation['product'];
                $ownerStock = $allocation['ownerStock'];
                $qty = $allocation['qty'];
                $price = $allocation['price'];

                $order->items()->create([
                    ...$price,
                    ...$allocation['tax'],
                    // Snapshot HPP = biaya asli batch yang terjual (bukan HPP terbaru
                    // yang dipakai menghitung harga), supaya laba penjualan terbaca benar.
                    'hpp' => (float) ($ownerStock->hpp ?? $product->harga_beli ?? $price['hpp']),
                    'product_id' => $product->id,
                    'stock_id' => $ownerStock->stock_id,
                    'owner_stock_id' => $ownerStock->id,
                    'qty' => $qty,
                    'price' => $this->calculator->money($allocation['line_total'] / max(1, $qty)),
                    'subtotal' => $allocation['line_total'],
                    'base_price' => $this->calculator->money($allocation['base_line_total'] / max(1, $qty)),
                    'base_subtotal' => $allocation['base_line_total'],
                    'promotion_discount' => $allocation['promotion_discount'],
                    'promotion_details' => $allocation['promotion_details'],
                    'serial_number' => null,
                ]);

                $this->stockService->issue(
                    $ownerStock,
                    $qty,
                    Penjualan::class,
                    $order->id,
                    $user,
                    "Penjualan {$order->code} - {$product->name}"
                );
            }

            foreach ($promotionResult['applications'] as $application) {
                $order->promotionApplications()->create($application);
            }

            foreach ($vouchers as $voucher) {
                VoucherRedemption::create([
                    'voucher_id' => $voucher->id,
                    'penjualan_id' => $order->id,
                    'outlet_id' => $outletId,
                    'cashier_id' => $user->getAuthIdentifier(),
                    'code' => $voucher->code,
                    'type' => $voucher->type,
                    'value' => $voucher->value,
                    'amount' => $voucherAmounts[$voucher->id] ?? 0,
                ]);
            }

            if (! empty($data['payment_method_id'])) {
                Transaction::create([
                    'penjualan_id' => $order->id,
                    'payment_method' => $data['payment_method_id'],
                    'tanggal' => $saleDate,
                    'status' => 'paid',
                ]);
            }

            if (! $plain) {
                $user->cart()->wherePivot('outlet_id', (string) $outletId)->detach();
            }

            // Nota tempo: DP menjadi pembayaran pertama di riwayat.
            if ($paidAmount > 0 && $paidAmount < $grandTotal) {
                $order->payments()->create([
                    'paid_at' => $saleDate->toDateString(),
                    'amount' => $paidAmount,
                    'payment_method_id' => $data['payment_method_id'] ?? null,
                    'payment_method_name' => ! empty($data['payment_method_id'])
                        ? \App\Models\PaymentMethod::find($data['payment_method_id'])?->name
                        : 'Tunai',
                    'reference' => $data['payment_reference'] ?? null,
                    'user_id' => $user->getAuthIdentifier(),
                ]);
            }

            return $order->load(['items.product', 'cashierShift', 'vouchers', 'promotionApplications.promotion', 'paymentMethod']);
        });
    }

    /** Bentuk baris form disamakan dengan isi keranjang ($product->pivot->qty). */
    private function itemsFromForm(array $items)
    {
        $qty = collect($items)->groupBy('product_id')->map(fn ($rows) => (int) $rows->sum('qty'));

        // whereIn mengembalikan urutan id; kembalikan ke urutan barang di form.
        $order = $qty->keys()->map(fn ($id) => (int) $id)->flip();

        return \App\Models\Product::whereIn('id', $qty->keys())->get()
            ->sortBy(fn ($product) => $order[$product->id])
            ->values()
            ->each(fn ($product) => $product->setRelation('pivot', (object) ['qty' => $qty[$product->id]]));
    }

    private function lockedStocksForCartItem($product, int $outletId)
    {
        $query = OwnerStock::with('stock')
            ->where('owner_id', $outletId)
            ->where('product_id', $product->id)
            ->where('qty', '>', 0)
            ->where(function ($query) {
                $query->whereNull('expired_at')->orWhereDate('expired_at', '>=', today());
            });

        return $query->orderBy('created_at')->orderBy('id')->lockForUpdate()->get();
    }

    private function lockedVouchers(array $codes, int $outletId)
    {
        $codes = collect($codes)
            ->map(fn ($code) => strtoupper(trim((string) $code)))
            ->filter()
            ->unique()
            ->values();

        if ($codes->isEmpty()) {
            return collect();
        }

        $vouchers = Voucher::with(['products', 'outlets'])
            ->whereIn('code', $codes)
            ->where(function ($query) use ($outletId) {
                $query->where(function ($legacy) use ($outletId) {
                    $legacy->whereNull('outlet_id')->orWhere('outlet_id', $outletId);
                })->whereDoesntHave('outlets')
                    ->orWhereHas('outlets', fn ($outlets) => $outlets->whereKey($outletId));
            })
            ->lockForUpdate()
            ->get()
            ->keyBy('code');
        if ($vouchers->count() !== $codes->count()) {
            throw new RuntimeException('Satu atau lebih kode voucher tidak ditemukan.');
        }

        $ordered = collect();
        foreach ($codes as $code) {
            $voucher = $vouchers->get($code);
            if (! $voucher->isActive()) {
                throw new RuntimeException("Voucher {$code} sudah tidak aktif atau sudah digunakan.");
            }
            if ($voucher->redemptions()->exists()) {
                throw new RuntimeException("Voucher {$code} sudah digunakan.");
            }
            $ordered->push($voucher);
        }

        return $ordered;
    }

    private function reduceVoucherFromLines(array &$lineBalances, array $eligibleIndexes, int $amount, int $base): void
    {
        if ($amount <= 0 || $base <= 0) {
            return;
        }

        $remaining = $amount;
        foreach ($eligibleIndexes as $position => $index) {
            $available = (int) $lineBalances[$index];
            $reduction = $position === count($eligibleIndexes) - 1
                ? min($available, $remaining)
                : min($available, (int) round($amount * $available / $base, 0, PHP_ROUND_HALF_UP));
            $lineBalances[$index] -= $reduction;
            $remaining -= $reduction;
            if ($remaining <= 0) {
                break;
            }
        }
    }
}