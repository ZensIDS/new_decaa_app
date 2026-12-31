<?php

namespace App\Exports;

use App\Models\Pembelian;
use App\Models\Pengeluaran;
use App\Models\Refund;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Concerns\FromView;

/**
 * Pendapatan = Pendapatan Bersih penjualan (DPP - PPh) setelah selisih retur, per outlet & divisi.
 * PPN bukan pendapatan, jadi hanya ditampilkan sebagai informasi.
 */
class LabaRugiExport implements FromView
{
    public function view(): View
    {
        $pendapatan = $this->revenue();
        $total_penjualan = (float) $pendapatan->sum('bersih');
        $total_refund = Refund::sum('total');
        $total_pembelian = Pembelian::sum('total');
        $total_pengeluaran = Pengeluaran::sum('jumlah');

        return view('exports.laporan-laba-rugi', [
            'pendapatan' => $pendapatan,
            'total_ppn' => (float) $pendapatan->sum('ppn'),
            'pengeluaran' => Pengeluaran::with(['category', 'kas'])
                ->selectRaw('category_id, kas_id, SUM(jumlah) as jumlah')
                ->groupBy('category_id', 'kas_id')->get(),
            'total_refund' => $total_refund,
            'total_pembelian' => $total_pembelian,
            'total_penjualan' => $total_penjualan,
            'laba_rugi' => $total_penjualan - ($total_refund + $total_pembelian + $total_pengeluaran),
        ]);
    }

    private function revenue()
    {
        // Nota lama tanpa rincian pajak: nilai nota dianggap DPP.
        $dpp = 'CASE WHEN COALESCE(p.dpp, 0) <= 0 AND COALESCE(p.item_discount_total, 0) <= 0 AND COALESCE(p.nota_discount_total, 0) <= 0'
            .' THEN COALESCE(p.grand_total, p.total - COALESCE(p.discount, 0), 0) ELSE p.dpp END';

        $sales = DB::table('penjualans as p')
            ->whereNull('p.deleted_at')
            ->where(fn ($q) => $q->where('p.status', 'paid')->orWhereNull('p.status'))
            ->selectRaw('p.outlet_id, p.division_id')
            ->selectRaw("SUM(($dpp) - COALESCE(p.pph22_amount, 0) - COALESCE(p.pph23_amount, 0)) as bersih")
            ->selectRaw('SUM(COALESCE(p.ppn_amount, 0)) as ppn')
            ->groupBy('p.outlet_id', 'p.division_id')
            ->get();

        $sign = "CASE WHEN i.type = 'replacement' THEN 1 ELSE -1 END";
        $refunds = DB::table('refund_penjualan_items as i')
            ->join('refund_penjualans as r', 'r.id', '=', 'i.refund_penjualan_id')
            ->leftJoin('penjualans as p', 'p.id', '=', 'r.penjualan_id')
            ->whereNull('r.deleted_at')
            ->whereNull('p.deleted_at')
            ->selectRaw('r.outlet_id, p.division_id')
            ->selectRaw("SUM(($sign) * (i.dpp - i.pph_amount)) as bersih")
            ->selectRaw("SUM(($sign) * i.ppn_amount) as ppn")
            ->groupBy('r.outlet_id', 'p.division_id')
            ->get();

        $outlets = DB::table('outlets')->pluck('name', 'id');
        $divisions = DB::table('divisions')->pluck('name', 'id');

        return $sales->concat($refunds)
            ->groupBy(fn ($row) => $row->outlet_id.'-'.$row->division_id)
            ->map(fn ($rows) => [
                'nama' => ($outlets[$rows->first()->outlet_id] ?? 'Tanpa outlet').' / '.($divisions[$rows->first()->division_id] ?? '-'),
                'bersih' => (float) $rows->sum('bersih'),
                'ppn' => (float) $rows->sum('ppn'),
            ])
            ->sortBy('nama')
            ->values();
    }
}