<table>
    <thead>
        <tr>
            <th>Code</th>
            <th>Customer</th>
            <th>Kassa (akun)</th>
            <th>Divisi</th>
            @foreach (\App\Services\SaleFinanceReport::LABELS as $label)
                <th>{{ $label }}</th>
            @endforeach
        </tr>
    </thead>
    <tbody>
        @foreach ($penjualans as $penjualan)
            @php($values = \App\Services\SaleFinanceReport::sale($penjualan))
            <tr>
                <td>{{ $penjualan->code }}</td>
                <td>{{ $penjualan->customer->name ?? 'Umum' }}</td>
                <td>{{ $penjualan->kasir->name ?? '' }}</td>
                <td>{{ $penjualan->division->name ?? '-' }}</td>
                @foreach (\App\Services\SaleFinanceReport::KEYS as $key)
                    <td>{{ $values[$key] }}</td>
                @endforeach
            </tr>
        @endforeach
    </tbody>
</table>