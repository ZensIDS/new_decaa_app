@php
    $payments = $penjualan->payments()->with('user')->orderBy('paid_at')->orderBy('id')->get();
    $remaining = $penjualan->remaining;
@endphp
@if ($payments->isNotEmpty() || $remaining > 0)
    <div class="box box-success" id="pembayaran">
        <div class="box-header with-border">
            <h3 class="box-title">Pembayaran — {{ $penjualan->payment_status_label }} (sisa @currency($remaining))</h3>
        </div>
        <div class="box-body">
            <table class="table table-condensed table-bordered">
                <thead><tr><th>Tanggal</th><th>Metode</th><th>Pencatat</th><th class="text-right">Nominal</th><th class="text-center">Cetak</th></tr></thead>
                <tbody>
                    @forelse ($payments as $payment)
                        <tr>
                            <td>{{ $payment->paid_at->format('d/m/Y') }}</td>
                            <td>{{ $payment->payment_method_name ?? 'Tunai' }}</td>
                            <td>{{ $payment->user?->name ?? '-' }}</td>
                            <td class="text-right">@currency($payment->amount)</td>
                            <td class="text-center">
                                <a href="{{ route('penjualan.print', [$penjualan, 'pembayaran' => $payment->id]) }}" class="btn btn-xs btn-warning" title="Cetak nota setelah pembayaran ini"><i class="fa fa-print"></i></a>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="5" class="text-center text-muted">Belum ada pembayaran.</td></tr>
                    @endforelse
                </tbody>
            </table>

            @if ($remaining > 0 && auth()->user()->role !== 'kasir' && auth()->user()->canTransactSales())
                <form action="{{ route('penjualan.payments.store', $penjualan->id) }}" method="POST" class="row"
                      onsubmit="this.querySelector('button').disabled = true">
                    @csrf
                    <div class="col-md-2 form-group">
                        <label>Tanggal</label>
                        <input type="date" name="paid_at" class="form-control" value="{{ old('paid_at', today()->toDateString()) }}" max="{{ today()->toDateString() }}" required>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Nominal</label>
                        <div class="input-group">
                            <span class="input-group-addon">Rp</span>
                            <input type="text" inputmode="numeric" data-currency-input name="amount" class="form-control" value="{{ old('amount') }}" autocomplete="off" required>
                        </div>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>Metode</label>
                        <select name="payment_method_id" class="form-control">
                            <option value="">Tunai</option>
                            @foreach (\App\Models\PaymentMethod::orderBy('name')->get() as $method)
                                <option value="{{ $method->id }}" {{ old('payment_method_id') == $method->id ? 'selected' : '' }}>{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-2 form-group">
                        <label>&nbsp;</label>
                        <button type="submit" class="btn btn-success btn-block">Tambah</button>
                    </div>
                    @if ($errors->any())
                        <div class="col-md-12 text-danger">{{ $errors->first() }}</div>
                    @endif
                </form>
            @endif
        </div>
    </div>
@endif