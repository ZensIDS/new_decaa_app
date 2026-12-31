@php
    $types = \App\Services\NotaNumberService::TYPES;
    $numbers = \App\Models\NotaNumber::with(['issuer', 'canceller'])->where('penjualan_id', $penjualan->id)->orderBy('id')->get();
@endphp
<div class="box box-info" id="nota">
    <div class="box-header with-border">
        <h3 class="box-title">Nota: {{ $penjualan->code }} — {{ $types[$penjualan->nota_type] ?? 'Belum ditentukan' }}</h3>
        <div class="box-tools">
            <a href="{{ route('penjualan.print', $penjualan->id) }}" class="btn btn-sm btn-warning"><i class="fa fa-print"></i> Cetak Nota Asli</a>
        </div>
    </div>
    <div class="box-body">
        @if (auth()->user()->role !== 'kasir' && auth()->user()->canTransactSales())
            <form action="{{ route('penjualan.nota', $penjualan->id) }}" method="POST" class="row"
                  onsubmit="return confirm('Ganti jenis nota? Bila bukan antar struk 58/80, nomor lama DIBATALKAN.')">
                @csrf
                <div class="col-md-3 form-group">
                    <label>Ganti ke</label>
                    <select name="nota_type" class="form-control" required>
                        @foreach ($types as $value => $label)
                            @continue($value === $penjualan->nota_type)
                            <option value="{{ $value }}">{{ $label }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-md-7 form-group">
                    <label>Alasan</label>
                    <input type="text" name="reason" class="form-control" maxlength="255" value="{{ old('reason') }}" required>
                </div>
                <div class="col-md-6 form-group">
                    <label>Sales Person <small class="text-muted">(INV Arjuna)</small></label>
                    <input type="text" name="sales_person" class="form-control" maxlength="100" value="{{ old('sales_person', $penjualan->sales_person) }}">
                </div>
                <div class="col-md-6 form-group">
                    <label>Shipped Via <small class="text-muted">(INV Arjuna)</small></label>
                    <input type="text" name="shipped_via" class="form-control" maxlength="100" value="{{ old('shipped_via', $penjualan->shipped_via) }}">
                </div>
                <div class="col-md-2 form-group">
                    <label>&nbsp;</label>
                    <button type="submit" class="btn btn-info btn-block">Ganti</button>
                </div>
            </form>
        @endif

        @if ($numbers->isNotEmpty())
            <table class="table table-condensed table-bordered">
                <thead><tr><th>Nomor</th><th>Jenis</th><th>Status</th><th>Keterangan</th></tr></thead>
                <tbody>
                    @foreach ($numbers as $number)
                        <tr class="{{ $number->status === 'dibatalkan' ? 'danger' : '' }}">
                            <td>{{ $number->code }}</td>
                            <td>{{ $types[$number->nota_type] ?? '-' }}</td>
                            <td>{{ strtoupper($number->status) }}</td>
                            <td>
                                @if ($number->status === 'dibatalkan')
                                    {{ $number->cancel_reason }} ({{ $number->canceller?->name ?? '-' }}, {{ $number->cancelled_at?->format('d/m/Y H:i') }})
                                @else
                                    Dibuat {{ $number->issuer?->name ?? '-' }}, {{ $number->created_at->format('d/m/Y H:i') }}
                                @endif
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
</div>