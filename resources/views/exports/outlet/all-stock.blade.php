<table>
    <thead>
        <tr><th colspan="8">LAPORAN ALL STOCK OUTLET</th></tr>
        <tr>
            <th>Outlet</th><th>Barcode</th><th>Produk</th><th>Kategori</th><th>Qty</th><th>Satuan</th>
            <th>HPP</th><th>Total Persediaan</th>
        </tr>
    </thead>
    <tbody>
        @foreach ($rows as $row)
            <tr>
                @if ($row['outlet_span'] > 0)<td rowspan="{{ $row['outlet_span'] }}">{{ $row['outlet'] }}</td>@endif
                <td>{{ $row['barcode'] }}</td><td>{{ $row['product'] }}</td><td>{{ $row['category'] }}</td><td>{{ $row['qty'] }}</td><td>{{ $row['satuan'] }}</td>
                <td>{{ $row['hpp'] }}</td><td>{{ $row['inventory'] }}</td>
            </tr>
        @endforeach
    </tbody>
    <tfoot>
        <tr><th colspan="7">Total Persediaan</th><th>{{ $summary['total_persediaan'] }}</th></tr>
    </tfoot>
</table>