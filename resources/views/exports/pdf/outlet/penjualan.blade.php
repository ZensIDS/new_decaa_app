<!doctype html><html><head><meta charset="utf-8"><style>
body{font-size:7.5px}table{font-size:7px}th{padding:3px 2px}td{padding:2px 3px}.tr{text-align:right}.tc{text-align:center}
</style></head><body>
@include('exports.pdf._header')
<div class="report-title">LAPORAN PENJUALAN OUTLET</div><div class="report-periode">Periode: {{ $mulai }} s/d {{ $selesai }}</div>
<table><thead><tr><th>Tanggal</th><th>Invoice</th><th>Outlet</th><th>Kasir</th><th>Jenis</th><th>Barcode</th><th>Produk</th><th>Qty</th><th>Harga</th><th>Rafaksi</th><th>Subtotal</th><th>Payment</th></tr></thead><tbody>
@forelse($rows as $row)<tr><td>{{ \Carbon\Carbon::parse($row['tanggal'])->format('d/m/Y H:i') }}</td>@if($row['invoice_span'] > 0)<td rowspan="{{ $row['invoice_span'] }}">{{ $row['invoice'] }}</td>@endif @if($row['outlet_span'] > 0)<td rowspan="{{ $row['outlet_span'] }}">{{ $row['outlet'] }}</td>@endif @if($row['kasir_span'] > 0)<td rowspan="{{ $row['kasir_span'] }}">{{ $row['kasir'] }}</td>@endif @if($row['type_span'] > 0)<td rowspan="{{ $row['type_span'] }}">{{ $row['type'] }}</td>@endif<td>{{ $row['barcode'] }}</td><td>{{ $row['product'] }}</td><td class="tc">{{ $row['qty'] }}</td><td class="tr">{{ number_format($row['unit_price'], 0, ',', '.') }}</td><td class="tr">{{ number_format($row['rafaksi'], 2, ',', '.') }}</td><td class="tr">{{ number_format($row['subtotal'], 0, ',', '.') }}</td><td>{{ $row['payment_method'] }}</td></tr>@empty<tr><td colspan="12" class="tc">Tidak ada data</td></tr>@endforelse
</tbody></table>
<h4>Rekap</h4><table><tbody><tr><td>Total Diterima (setelah retur)</td><td class="tr">{{ number_format($summary['total_penjualan'], 0, ',', '.') }}</td></tr>
@foreach($paymentMethods as $method => $amount)<tr><td>{{ $method }}</td><td class="tr">{{ number_format($amount, 0, ',', '.') }}</td></tr>@endforeach
@if($summary['bon'] !== null)<tr><td>Bon</td><td class="tr">{{ number_format($summary['bon'], 0, ',', '.') }}</td></tr>@endif <tr><td>Total Voucher</td><td class="tr">{{ number_format($summary['total_voucher'], 0, ',', '.') }}</td></tr>@if($summary['setoran_akhir'] !== null)<tr><td>Setoran Akhir</td><td class="tr">{{ number_format($summary['setoran_akhir'], 0, ',', '.') }}</td></tr>@endif</tbody></table>
<h4>Per Outlet &amp; Divisi</h4>
<table><thead><tr><th>Outlet</th><th>Divisi</th>@foreach(\App\Services\SaleFinanceReport::LABELS as $label)<th>{{ $label }}</th>@endforeach</tr></thead><tbody>
@foreach($byDivision as $r)<tr><td>{{ $r['outlet'] }}</td><td>{{ $r['divisi'] }}</td>@foreach(\App\Services\SaleFinanceReport::KEYS as $key)<td class="tr">{{ number_format($r[$key], 0, ',', '.') }}</td>@endforeach</tr>@endforeach
<tr><th colspan="2">TOTAL</th>@foreach(\App\Services\SaleFinanceReport::KEYS as $key)<th class="tr">{{ number_format($financeTotals[$key], 0, ',', '.') }}</th>@endforeach</tr>
</tbody></table>
<h4>Nomor Nota Dibatalkan</h4>
<table><thead><tr><th>Nomor</th><th>Tanggal Batal</th><th>Outlet</th><th>Divisi</th><th>Alasan</th><th>Oleh</th><th>Pengganti</th></tr></thead><tbody>
@forelse($cancelledNotas as $r)<tr><td>{{ $r['code'] }}</td><td>{{ \Carbon\Carbon::parse($r['cancelled_at'])->format('d/m/Y H:i') }}</td><td>{{ $r['outlet'] ?? '-' }}</td><td>{{ $r['divisi'] ?? '-' }}</td><td>{{ $r['cancel_reason'] }}</td><td>{{ $r['oleh'] ?? '-' }}</td><td>{{ $r['pengganti'] ?? '-' }}</td></tr>@empty<tr><td colspan="7" class="tc">Tidak ada</td></tr>@endforelse
</tbody></table>
</body></html>