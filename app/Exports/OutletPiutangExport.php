<?php

namespace App\Exports;

use App\Exports\Support\BaseReportExport as Base;
use App\Exports\Support\TableReportSheet;
use App\Models\Outlet;
use App\Services\OutletLaporanService;
use App\Support\DivisionScope;
use Illuminate\Http\Request;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

/** Laporan Piutang Outlet: daftar nota belum lunas dan rekap per customer. */
class OutletPiutangExport implements WithMultipleSheets
{
    private ?array $data = null;

    public function __construct(private readonly Request $request) {}

    protected function data(): array
    {
        return $this->data ??= app(OutletLaporanService::class)->receivables($this->request);
    }

    public function downloadName(): string
    {
        return Base::fileName('Piutang-Outlet');
    }

    public function sheets(): array
    {
        $d = $this->data();
        $outlet = ! empty($d['outlet_id']) ? optional(Outlet::find($d['outlet_id']))->name : null;
        $filters = ['Outlet: '.($outlet ?? 'Semua Outlet'), DivisionScope::filterText($d['division_ids'])];
        $period = 'Posisi per '.now()->format('d/m/Y H:i');
        $money = fn (string $header) => Base::col($header, 'money', 17, ['sum' => true]);

        $detail = new TableReportSheet(
            'Laporan Piutang',
            [
                Base::col('No', 'no'),
                Base::col('Tanggal', 'datetime', 17),
                Base::col('Invoice', 'code', 22),
                Base::col('Outlet', 'text', 20),
                Base::col('Divisi', 'text', 18),
                Base::col('Customer', 'text', 24),
                Base::col('Jatuh Tempo', 'date', 13),
                Base::col('Umur (hari)', 'int', 11),
                Base::col('Status', 'center', 20),
                $money('Total Nota'),
                $money('Terbayar'),
                $money('Sisa'),
            ],
            fn () => $d['rows']->map(fn ($r) => [
                $r['tanggal'], $r['invoice'], $r['outlet'], $r['divisi'], $r['customer'],
                $r['jatuh_tempo'], $r['umur'], $r['keterangan'], $r['total'], $r['terbayar'], $r['sisa'],
            ]),
            ['sheet' => 'Piutang', 'period' => $period, 'filters' => $filters]
        );

        $customers = new TableReportSheet(
            'Piutang per Customer',
            [
                Base::col('No', 'no'),
                Base::col('Customer', 'text', 30),
                Base::col('Jumlah Nota', 'int', 13, ['sum' => true]),
                $money('Total Nota'),
                $money('Terbayar'),
                $money('Sisa'),
            ],
            fn () => $d['customers']->map(fn ($r) => [$r['customer'], $r['nota'], $r['total'], $r['terbayar'], $r['sisa']]),
            ['sheet' => 'Per Customer', 'period' => $period, 'filters' => $filters, 'logo' => false]
        );

        return [$detail, $customers];
    }
}