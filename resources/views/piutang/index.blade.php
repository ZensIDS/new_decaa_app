@extends('layouts.master')

@section('title', 'Daftar Piutang')

@section('container')
<section class="content-header"><h1>Daftar Piutang</h1></section>
<section class="content">
    <div class="box box-primary">
        <div class="box-body">
            <form method="GET" class="row">
                @unless ($bound)
                    <div class="col-md-3 form-group">
                        <select name="outlet_id" class="form-control" onchange="this.form.division_id.value = ''; this.form.submit()">
                            <option value="">Semua outlet</option>
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->id }}" {{ request('outlet_id') == $outlet->id ? 'selected' : '' }}>{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                @endunless
                <div class="col-md-3 form-group">
                    <select name="division_id" class="form-control" onchange="this.form.submit()">
                        <option value="">Semua divisi</option>
                        @foreach ($divisions as $division)
                            <option value="{{ $division->id }}" {{ request('division_id') == $division->id ? 'selected' : '' }}>{{ \App\Support\DivisionScope::label($division) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-3 form-group">
                    <select name="customer_id" class="form-control">
                        <option value="">Semua customer</option>
                        @foreach ($customers as $customer)
                            <option value="{{ $customer->id }}" {{ request('customer_id') == $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-2 form-group">
                    <select name="age" class="form-control">
                        <option value="">Semua umur</option>
                        @foreach ($ages as $age)
                            <option value="{{ $age }}" {{ request('age') === $age ? 'selected' : '' }}>{{ $age }} hari</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-1 form-group"><button type="submit" class="btn btn-primary btn-block">Cari</button></div>
            </form>

            <p>Total sisa piutang: <b>@currency($total)</b> ({{ $sales->total() }} nota)</p>

            <div class="table-responsive">
                <table class="table table-bordered table-striped">
                    <thead>
                        <tr>
                            <th>Tanggal</th><th>Nota</th><th>Outlet / Divisi</th><th>Customer</th><th>Umur</th><th>Jatuh tempo</th>
                            <th>Status</th><th class="text-right">Total</th><th class="text-right">Terbayar</th><th class="text-right">Sisa</th><th></th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse ($sales as $sale)
                            @php $late = $sale->due_date && \Illuminate\Support\Carbon::parse($sale->due_date)->lt(today()); @endphp
                            <tr class="{{ $late ? 'danger' : '' }}">
                                <td>{{ $sale->created_at->format('d/m/Y') }}</td>
                                <td>{{ $sale->code }}</td>
                                <td>{{ $sale->outlet?->name }}{{ $sale->division ? ' / '.$sale->division->name : '' }}</td>
                                <td>{{ $sale->customer?->name ?? 'Umum' }}</td>
                                <td>{{ (int) $sale->created_at->copy()->startOfDay()->diffInDays(today()) }} hari</td>
                                <td>{{ $sale->due_date ? \Illuminate\Support\Carbon::parse($sale->due_date)->format('d/m/Y') : '-' }}</td>
                                <td>{{ $sale->payment_status_label }}</td>
                                <td class="text-right">@currency($sale->grand_total)</td>
                                <td class="text-right">@currency($sale->paid_amount)</td>
                                <td class="text-right"><b>@currency($sale->remaining)</b></td>
                                <td>@if (auth()->user()->canTransactSales())<a href="{{ route('penjualan.show', $sale->id) }}#pembayaran" class="btn btn-xs btn-success">Bayar</a>@else<a href="{{ route('penjualan.show', $sale->id) }}" class="btn btn-xs btn-info">Lihat</a>@endif</td>
                            </tr>
                        @empty
                            <tr><td colspan="11" class="text-center text-muted">Tidak ada piutang.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
            {{ $sales->links('pagination::bootstrap-4') }}
        </div>
    </div>
</section>
@endsection