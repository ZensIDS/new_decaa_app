@extends('layouts.master')

@section('title', 'Penjualan')

@section('container')
    <!-- Content Header (Page header) -->
    <section class="content-header">
        <h1>
            Data Penjualan
        </h1>
    </section>

    <!-- Main content -->
    <section class="content">
        <div class="row">
            <div class="col-xs-12">
                <div class="box">
                    <div class="box-body table-responsive">
                        @php
                            $hasItemDiscount = $penjualan->item_discount_total > 0;
                            $cols = $hasItemDiscount ? 5 : 4;
                        @endphp
                        <table id="example1" class="table table-bordered table-striped">
                            <thead>
                                <tr>
                                    <td colspan="2">Kode Invoice</td>
                                    <td colspan="{{ $cols - 2 }}">{{ $penjualan->code }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2">Customer</td>
                                        <td colspan="{{ $cols - 2 }}">{{ $penjualan->customer?->name ?? 'Umum' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2">Kas/Metode Pembayaran</td>
                                    <td colspan="{{ $cols - 2 }}">
                                        {{ $penjualan->kas?->name ?? $penjualan->paymentMethod?->name ?? $penjualan->transaction?->payment?->name ?? 'Tunai' }}
                                    </td>
                                </tr>
                                @if ($penjualan->payment_reference)
                                    <tr>
                                        <td colspan="2">Nomor Referensi</td>
                                        <td colspan="{{ $cols - 2 }}">{{ $penjualan->payment_reference }}</td>
                                    </tr>
                                @endif
                                <tr>
                                    <td colspan="2">Kassa (akun)</td>
                                    <td colspan="{{ $cols - 2 }}">{{ $penjualan->kasir->name ?? '___customer' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2">Nama kasir shift</td>
                                    <td colspan="{{ $cols - 2 }}">{{ $penjualan->cashierShift?->name ?? '—' }}</td>
                                </tr>
                                <tr>
                                    <td colspan="2">Outlet</td>
                                    <td colspan="{{ $cols - 2 }}">{{ $penjualan->outlet->name ?? '___customer' }}</td>
                                </tr>
                            </thead>
                            <tbody>
                                <tr>
                                    <th>Product</th>
                                    <th>Banyak</th>
                                    <th>Harga Jual</th>
                                    @if ($hasItemDiscount)<th>Diskon</th>@endif
                                    <th>Sub total</th>
                                </tr>
                                @php $totalCost = 0; @endphp
                                @foreach ($penjualan->displayItems() as $item)
                                    <tr>
                                        <td>{{ $item->serial_number ? $item->serial_number : $item->product?->code }} - {{ $item->product->name }}</td>
                                        <td>{{ $item->qty }}</td>
                                        <td>@currency($item->price)</td>
                                        @if ($hasItemDiscount)<td>{{ $item->item_discount > 0 ? '-'.number_format($item->item_discount, 0, ',', '.') : '-' }}</td>@endif
                                        <td>@currency(($item->subtotal ?? ($item->qty * $item->price)) - $item->item_discount)</td>
                                    </tr>
                                    @php $totalCost += $item->subtotal ?? ($item->qty * $item->price); @endphp
                                @endforeach
                                @php $grandTotal = $penjualan->grand_total ?? ($totalCost - $penjualan->discount - $penjualan->voucher?->value); @endphp
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Subtotal setelah Disc Toko : @currency(($penjualan->subtotal ?? $totalCost) + ($penjualan->promotion_total ?? 0) - $penjualan->item_discount_total)</th>
                                </tr>
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Promo Rafaksi / Bundling : -@currency($penjualan->promotion_total ?? 0)</th>
                                </tr>
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Subtotal setelah promo : @currency(($penjualan->subtotal ?? $totalCost) - $penjualan->item_discount_total)</th>
                                </tr>
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Disc Toko : -@currency($penjualan->discount_total ?? $penjualan->discount)</th>
                                </tr>
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Voucher : -@currency($penjualan->voucher_total ?? 0)</th>
                                </tr>
                                @if ($penjualan->promotionApplications->isNotEmpty())
                                    <tr>
                                        <th colspan="{{ $cols }}" class="text-sm text-right">Promo: {{ $penjualan->promotionApplications->map(fn ($application) => $application->name)->join(', ') }}</th>
                                    </tr>
                                @endif
                                @if ($penjualan->vouchers->isNotEmpty())
                                    <tr>
                                        <th colspan="{{ $cols }}" class="text-sm text-right">Kode Voucher: {{ $penjualan->vouchers->pluck('code')->join(', ') }}</th>
                                    </tr>
                                @endif
                                @if ($penjualan->nota_discount_total > 0)
                                    <tr><th colspan="{{ $cols }}" class="text-sm text-right">Diskon : -@currency($penjualan->nota_discount_total)</th></tr>
                                @endif
                                @if ($penjualan->use_tax)
                                    <tr><th colspan="{{ $cols }}" class="text-sm text-right">PPN {{ $penjualan->ppn_rate }}% : @currency($penjualan->ppn_amount)</th></tr>
                                    @if ($penjualan->pph22_amount > 0)
                                        <tr><th colspan="{{ $cols }}" class="text-sm text-right">PPh 22 : -@currency($penjualan->pph22_amount)</th></tr>
                                    @endif
                                    @if ($penjualan->pph23_amount > 0)
                                        <tr><th colspan="{{ $cols }}" class="text-sm text-right">PPh 23 : -@currency($penjualan->pph23_amount)</th></tr>
                                    @endif
                                @endif
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-right">Grand Total : @currency($grandTotal)</th>
                                </tr>
                                {{-- <tr> --}}
                                    {{-- <th colspan="{{ $cols }}" class="text-sm text-right">Di Bayar : @currency($penjualan->total)</th> --}}
                                {{-- </tr> --}}
                                <tr>
                                    <th colspan="{{ $cols }}" class="text-sm text-right">Dibayar: @currency($penjualan->paid_amount ?? $penjualan->total)</th>
                                </tr>
                                <tr>
                                    @if ($penjualan->remaining > 0)
                                        <th colspan="{{ $cols }}" class="text-right">Sisa: @currency($penjualan->remaining)</th>
                                    @else
                                        <th colspan="{{ $cols }}" class="text-sm text-right">Kembalian: @currency($penjualan->change_amount ?? 0)</th>
                                    @endif
                                </tr>
                            </tbody>
                        </table>
                    </div><!-- /.box-body -->
                    <div class="box-footer">
                        <a href="{{ route('penjualan.index') }}" class="btn btn-default">Kembali</a>
                    </div>
                </div><!-- /.box -->
                @include('penjualan._nota')
                @include('piutang._payments')
            </div><!-- /.col -->
        </div><!-- /.row -->
    </section><!-- /.content -->
@endsection