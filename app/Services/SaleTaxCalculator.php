<?php

namespace App\Services;

use App\Models\Category;

/**
 * Diskon dan pajak penjualan (bilangan rupiah bulat):
 * jumlah (setelah promo & voucher) → diskon barang → diskon nota → DPP → PPN → PPh.
 * Rumus yang sama ditiru di penjualan/create.blade.php untuk perkiraan di layar.
 */
class SaleTaxCalculator
{
    /** PPh 22 otomatis hanya bila DPP barang PPh 22 di atas batas ini. */
    public const PPH22_MIN_DPP = 2000000;

    /**
     * @param  array  $lines  [key => ['amount' => int, 'pph_type' => string, 'discount_type' => ?string, 'discount_value' => float]]
     * @param  array  $options  discount_type, discount_value, use_tax (PPN), use_pph, ppn_rate, force_pph22
     */
    public function calculate(array $lines, array $options = []): array
    {
        $useTax = (bool) ($options['use_tax'] ?? false);
        $usePph = (bool) ($options['use_pph'] ?? false);
        $ppnRate = $useTax ? (float) ($options['ppn_rate'] ?? 0) : 0.0;

        foreach ($lines as &$line) {
            $line['item_discount'] = $this->discount($line['amount'], $line['discount_type'] ?? null, $line['discount_value'] ?? 0);
        }
        unset($line);

        $afterItem = array_map(fn ($line) => $line['amount'] - $line['item_discount'], $lines);
        $notaTotal = $this->discount(array_sum($afterItem), $options['discount_type'] ?? null, $options['discount_value'] ?? 0);
        $notaShares = $this->prorate($notaTotal, $afterItem);

        foreach ($lines as $key => &$line) {
            $line['nota_discount'] = $notaShares[$key];
            $line['dpp'] = $afterItem[$key] - $notaShares[$key];
        }
        unset($line);

        $pph22Dpp = array_sum(array_map(
            fn ($line) => $line['pph_type'] === Category::PPH_22 ? $line['dpp'] : 0,
            $lines
        ));
        $applyPph22 = $pph22Dpp > self::PPH22_MIN_DPP || ! empty($options['force_pph22']);

        $dpp = array_sum(array_column($lines, 'dpp'));
        $ppn = (int) round($dpp * $ppnRate / 100);
        $ppnShares = $this->prorate($ppn, array_map(fn ($line) => $line['dpp'], $lines));

        foreach ($lines as $key => &$line) {
            $type = $line['pph_type'];
            $applies = $usePph && ($type === Category::PPH_23 || ($type === Category::PPH_22 && $applyPph22));
            $line['pph_type'] = $applies ? $type : Category::PPH_NONE;
            $line['pph_rate'] = $applies ? (float) Category::PPH_RATES[$type] : 0.0;
            $line['pph_amount'] = (int) round($line['dpp'] * $line['pph_rate'] / 100);
            $line['ppn_amount'] = $ppnShares[$key];
        }
        unset($line);

        $sumPph = fn (string $type) => (int) array_sum(array_map(
            fn ($line) => $line['pph_type'] === $type ? $line['pph_amount'] : 0,
            $lines
        ));
        $pph22 = $sumPph(Category::PPH_22);
        $pph23 = $sumPph(Category::PPH_23);

        return [
            'lines' => $lines,
            'item_discount_total' => (int) array_sum(array_column($lines, 'item_discount')),
            'nota_discount_total' => $notaTotal,
            'dpp' => (int) $dpp,
            'ppn_rate' => $ppnRate,
            'ppn_amount' => $ppn,
            'pph22_amount' => $pph22,
            'pph23_amount' => $pph23,
            'grand_total' => (int) $dpp + $ppn - $pph22 - $pph23,
        ];
    }

    /** Bagi $total sesuai bobot tanpa selisih pembulatan; bagian tidak melebihi bobotnya. */
    public function prorate(int $total, array $weights): array
    {
        $sum = array_sum($weights);
        $shares = array_map(fn () => 0, $weights);
        if ($total <= 0 || $sum <= 0) {
            return $shares;
        }

        $fractions = [];
        foreach ($weights as $key => $weight) {
            $exact = $total * $weight / $sum;
            $shares[$key] = (int) floor($exact);
            $fractions[$key] = $exact - $shares[$key];
        }
        arsort($fractions);
        $left = $total - array_sum($shares);
        foreach (array_keys($fractions) as $key) {
            if ($left <= 0) {
                break;
            }
            $shares[$key]++;
            $left--;
        }

        return $shares;
    }

    private function discount(int $base, ?string $type, $value): int
    {
        $value = max(0, (float) $value);
        $amount = $type === 'percentage' ? $base * min(100, $value) / 100 : $value;

        return (int) min($base, round($amount));
    }
}