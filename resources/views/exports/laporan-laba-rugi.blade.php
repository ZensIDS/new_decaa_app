<table>
    <thead>
        <tr>
            <th colspan="3">Pendapatan</th>
        </tr>
        @foreach ($pendapatan as $item)
            <tr>
                <td>{{ $item['nama'] }}</td>
                <td></td>
                <td>@currency($item['bersih'])</td>
            </tr>
        @endforeach
        <tr>
            <th>Total Pendapatan Bersih (DPP - PPh)</th>
            <td></td>
            <td>@currency($total_penjualan)</td>
        </tr>
    </thead>
    <tbody>
        <tr>
            <td colspan="3">Pengeluaran</td>
        </tr>
        @foreach ($pengeluaran as $item)
            <tr>
                <td>{{ $item->category->name ?? '-' }} - {{ $item->kas->name ?? '-' }}</td>
                <td>@currency($item->jumlah)</td>
                <td></td>
            </tr>
        @endforeach
        <tr>
            <td>Total Pembelian</td>
            <td>@currency($total_pembelian)</td>
            <td></td>
        </tr>
        <tr>
            <td>Total Refund</td>
            <td>@currency($total_refund)</td>
            <td></td>
        </tr>
        <tr>
            <th>Laba/Rugi</th>
            <td></td>
            <td>@currency($laba_rugi)</td>
        </tr>
        <tr>
            <td>PPN dipungut (bukan pendapatan)</td>
            <td>@currency($total_ppn)</td>
            <td></td>
        </tr>
    </tbody>
</table>