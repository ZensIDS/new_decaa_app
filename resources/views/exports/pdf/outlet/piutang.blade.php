<!doctype html><html><head><meta charset="utf-8"></head><body>
@include('exports.pdf._header')
<div class="report-title">LAPORAN PIUTANG</div><div class="report-periode">Posisi per {{ now()->format('d/m/Y H:i') }} | {{ \App\Support\DivisionScope::filterText($division_ids) }}</div>
<table><thead><tr><th>Tanggal</th><th>Invoice</th><th>Outlet</th><th>Divisi</th><th>Customer</th><th>Jatuh Tempo</th><th>Umur</th><th>Status</th><th>Total Nota</th><th>Terbayar</th><th>Sisa</th></tr></thead><tbody>
@forelse($rows as $r)<tr><td>{{ $r['tanggal']->format('d/m/Y') }}</td><td>{{ $r['invoice'] }}</td><td>{{ $r['outlet'] }}</td><td>{{ $r['divisi'] }}</td><td>{{ $r['customer'] }}</td><td>{{ $r['jatuh_tempo']?->format('d/m/Y') ?? '-' }}</td><td class="tc">{{ $r['umur'] }}</td><td>{{ $r['keterangan'] }}</td><td class="tr">{{ number_format($r['total'], 0, ',', '.') }}</td><td class="tr">{{ number_format($r['terbayar'], 0, ',', '.') }}</td><td class="tr">{{ number_format($r['sisa'], 0, ',', '.') }}</td></tr>@empty<tr><td colspan="11" class="tc">Tidak ada piutang</td></tr>@endforelse
<tr><th colspan="8">TOTAL ({{ $summary['jumlah_nota'] }} nota)</th><th class="tr">{{ number_format($summary['total'], 0, ',', '.') }}</th><th class="tr">{{ number_format($summary['terbayar'], 0, ',', '.') }}</th><th class="tr">{{ number_format($summary['sisa'], 0, ',', '.') }}</th></tr>
</tbody></table>
</body></html>