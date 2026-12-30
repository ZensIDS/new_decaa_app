<?php

namespace App\Services;

use App\Models\NotaNumber;
use App\Models\Penjualan;
use Carbon\CarbonInterface;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/** Jenis nota dan nomor urutnya: 001/INV.ST/I/2026, reset tiap tahun. */
class NotaNumberService
{
    public const DEFAULT_TYPE = 'struk58';

    public const TYPES = [
        'struk58' => 'Struk 58mm',
        'struk80' => 'Struk 80mm',
        'arjuna' => 'INV A4 Arjuna',
        'decaa' => 'INV A4 Decaa',
    ];

    private const SERIES = ['struk58' => 'ST', 'struk80' => 'ST', 'arjuna' => 'AR', 'decaa' => 'DC'];

    private const ROMAN = [1 => 'I', 'II', 'III', 'IV', 'V', 'VI', 'VII', 'VIII', 'IX', 'X', 'XI', 'XII'];

    /**
     * Ambil nomor berikutnya. WAJIB dipanggil di dalam transaksi: baris counter dikunci
     * sampai commit sehingga tidak dobel, dan nomor tidak loncat bila transaksi gagal.
     */
    public function next(string $type, CarbonInterface $date): array
    {
        $series = self::SERIES[$type] ?? throw new RuntimeException('Jenis nota tidak dikenal.');
        $key = ['series' => $series, 'year' => $date->year];
        $locked = fn () => DB::table('nota_counters')->where($key)->lockForUpdate()->first();

        $counter = $locked();
        if (! $counter) {
            DB::table('nota_counters')->insertOrIgnore($key + ['last_number' => 0, 'created_at' => now(), 'updated_at' => now()]);
            $counter = $locked();
        }

        $number = $counter->last_number + 1;
        DB::table('nota_counters')->where('id', $counter->id)->update(['last_number' => $number, 'updated_at' => now()]);

        return $key + [
            'number' => $number,
            'code' => sprintf('%03d/INV.%s/%s/%d', $number, $series, self::ROMAN[$date->month], $date->year),
        ];
    }

    public function record(Penjualan $sale, array $issued, ?int $userId): void
    {
        NotaNumber::create($issued + [
            'penjualan_id' => $sale->id,
            'nota_type' => $sale->nota_type,
            'status' => NotaNumber::ACTIVE,
            'issued_by' => $userId,
        ]);
    }

    /** Nomor nota yang dihapus ditandai DIBATALKAN; counter tidak mundur, jadi tidak dipakai lagi. */
    public function cancel(Penjualan $sale, ?int $userId, string $reason): void
    {
        $number = NotaNumber::where('penjualan_id', $sale->id)->where('status', NotaNumber::ACTIVE)->first()
            // Nota lama yang belum punya riwayat nomor.
            ?? new NotaNumber(['penjualan_id' => $sale->id, 'nota_type' => $sale->nota_type, 'code' => $sale->code]);

        $number->fill([
            'status' => NotaNumber::CANCELLED,
            'cancelled_by' => $userId,
            'cancelled_at' => now(),
            'cancel_reason' => $reason,
        ])->save();
    }

    /** Ganti jenis nota. Antar struk (58/80) nomor tetap; selain itu nomor lama dibatalkan. */
    public function changeType(Penjualan $penjualan, string $type, string $reason, int $userId): Penjualan
    {
        return DB::transaction(function () use ($penjualan, $type, $reason, $userId) {
            $sale = Penjualan::whereKey($penjualan->id)->lockForUpdate()->firstOrFail();
            if (! isset(self::TYPES[$type])) {
                throw new RuntimeException('Jenis nota tidak dikenal.');
            }
            if ($sale->nota_type === $type) {
                throw new RuntimeException('Jenis nota sudah '.self::TYPES[$type].'.');
            }

            // Nota lama tanpa jenis selalu mendapat nomor baru.
            if ((self::SERIES[$sale->nota_type] ?? null) === self::SERIES[$type]) {
                $sale->update(['nota_type' => $type]);
                NotaNumber::where('penjualan_id', $sale->id)->where('status', NotaNumber::ACTIVE)->update(['nota_type' => $type]);
                $this->log($sale, $userId, "Jenis nota diganti ke {$type}: {$reason}");

                return $sale;
            }

            $old = NotaNumber::where('penjualan_id', $sale->id)->where('status', NotaNumber::ACTIVE)->first()
                ?? new NotaNumber(['penjualan_id' => $sale->id, 'nota_type' => $sale->nota_type, 'code' => $sale->code]);
            $old->fill([
                'status' => NotaNumber::CANCELLED,
                'cancelled_by' => $userId,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
            ])->save();

            // Bulan/tahun nomor mengikuti tanggal transaksi, bukan tanggal ganti.
            $issued = $this->next($type, $sale->created_at);
            $sale->update(['nota_type' => $type, 'code' => $issued['code']]);
            $this->record($sale, $issued, $userId);
            $this->log($sale, $userId, "Nota {$old->code} dibatalkan, diganti {$sale->code}: {$reason}");

            return $sale;
        });
    }

    private function log(Penjualan $sale, int $userId, string $message): void
    {
        if (function_exists('activity')) {
            activity('Penjualan')->causedBy($userId)->performedOn($sale)->log($message);
        }
    }
}