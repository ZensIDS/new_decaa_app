@extends('layouts.master')

@section('title', 'Buat Penjualan')

@section('container')
<section class="content-header"><h1>Buat Penjualan</h1></section>
<section class="content">
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <form id="sale-form" action="{{ route('penjualan.store') }}" method="POST">
        @csrf
        <div class="box box-primary">
            <div class="box-body">
                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Outlet</label>
                        <select name="outlet_id" id="outlet" class="form-control" required>
                            @foreach ($outlets as $outlet)
                                <option value="{{ $outlet->id }}" {{ (int) old('outlet_id', request('outlet_id')) === $outlet->id ? 'selected' : '' }}>{{ $outlet->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Divisi</label>
                        <select name="division_id" id="division" class="form-control"></select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Customer</label>
                        <select name="customer_id" class="form-control select2" style="width:100%">
                            <option value="">Umum</option>
                            @foreach ($customers as $customer)
                                <option value="{{ $customer->id }}" {{ (int) old('customer_id') === $customer->id ? 'selected' : '' }}>{{ $customer->name }}</option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="form-group" style="position:relative;">
                    <input type="text" id="search" class="form-control" placeholder="Cari nama atau barcode barang" autocomplete="off">
                    <div id="results" class="list-group" style="position:absolute;z-index:20;width:100%;max-height:260px;overflow:auto;"></div>
                </div>

                <div class="row">
                    <div class="col-md-4 form-group">
                        <label>Tanggal</label>
                        <input type="date" name="tanggal" class="form-control" value="{{ old('tanggal', date('Y-m-d')) }}" max="{{ date('Y-m-d') }}" required>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Jenis nota</label>
                        <select name="nota_type" class="form-control">
                            @foreach (\App\Services\NotaNumberService::TYPES as $value => $label)
                                <option value="{{ $value }}" {{ old('nota_type') === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Sales Person <small class="text-muted">(INV Arjuna)</small></label>
                        <input type="text" name="sales_person" class="form-control" maxlength="100" value="{{ old('sales_person') }}">
                    </div>
                    <div class="col-md-4 form-group">
                        <label>Shipped Via <small class="text-muted">(INV Arjuna)</small></label>
                        <input type="text" name="shipped_via" class="form-control" maxlength="100" value="{{ old('shipped_via') }}">
                    </div>
                </div>

                <div class="form-group">
                    <label class="checkbox-inline"><input type="checkbox" name="use_discount" id="use-discount" value="1" {{ old('use_discount') ? 'checked' : '' }}> Diskon</label>
                    <label class="checkbox-inline"><input type="checkbox" name="use_tax" id="use-tax" value="1" {{ old('use_tax') ? 'checked' : '' }}> PPN {{ $ppnRate }}%</label>
                    <label class="checkbox-inline"><input type="checkbox" name="use_pph" id="use-pph" value="1" {{ old('use_pph') ? 'checked' : '' }}> PPh</label>
                    <label class="checkbox-inline tax-only" id="force-wrap"><input type="checkbox" name="force_pph22" id="force-pph22" value="1" {{ old('force_pph22') ? 'checked' : '' }}> Tetap hitung PPh 22 walau di bawah Rp{{ number_format($pph22Min, 0, ',', '.') }}</label>
                </div>

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead><tr><th>Barang</th><th style="width:110px;">Qty</th><th>Harga</th><th class="discount-only" style="width:220px;">Diskon barang</th><th>Jumlah</th><th style="width:50px;"></th></tr></thead>
                        <tbody id="items"></tbody>
                        </table>
                </div>
                <div class="row">
                    <div class="col-md-6 discount-only">
                        <label>Diskon nota</label>
                        <div class="row">
                            <div class="col-xs-5">
                                <select name="discount_type" id="nota-type" class="form-control">
                                    <option value="nominal">Rp</option>
                                    <option value="percentage" {{ old('discount_type') === 'percentage' ? 'selected' : '' }}>%</option>
                                </select>
                            </div>
                            <div class="col-xs-7"><input type="text" inputmode="decimal" data-currency-input data-currency-toggle="nota-type" name="discount_value" id="nota-value" class="form-control" value="{{ old('discount_value') }}" autocomplete="off"></div>
                        </div>
                    </div>
                    <div class="col-md-6 pull-right">
                        <table class="table table-condensed text-right">
                            <tr><th>Subtotal</th><td id="sum-subtotal">0</td></tr>
                            <tr class="discount-only"><th>Diskon</th><td id="sum-discount">0</td></tr>
                            <tr class="tax-only"><th>PPN {{ $ppnRate }}%</th><td id="sum-ppn">0</td></tr>
                            <tr class="tax-only"><th>PPh 22</th><td id="sum-pph22">0</td></tr>
                            <tr class="tax-only"><th>PPh 23</th><td id="sum-pph23">0</td></tr>
                            <tr><th>Perkiraan total</th><th class="text-right" id="total">0</th></tr>
                        </table>
                    </div>
                </div>
                <p class="help-block">Total akhir dihitung server, termasuk promo yang berlaku.</p>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Dibayar (kosong = tempo)</label>
                        <div class="input-group">
                            <input type="text" inputmode="numeric" data-currency-input name="paid_amount" id="paid" class="form-control" value="{{ old('paid_amount') }}" autocomplete="off">
                            <span class="input-group-btn"><button type="button" id="pay-full" class="btn btn-default">Lunas</button></span>
                        </div>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Metode bayar</label>
                        <select name="payment_method_id" class="form-control">
                            <option value="">Tunai</option>
                            @foreach ($methods as $method)
                                <option value="{{ $method->id }}" {{ (int) old('payment_method_id') === $method->id ? 'selected' : '' }}>{{ $method->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Jatuh tempo (opsional)</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
                    </div>
                </div>
            </div>
            <div class="box-footer">
                <button type="button" id="preview" class="btn btn-default"><i class="fa fa-eye"></i> Preview Nota</button>
                <button type="submit" class="btn btn-primary">Simpan Penjualan</button>
            </div>
        </div>
    </form>
</section>
@endsection

@section('page-script')
<script>
$(function () {
    var divisions = @json($divisions), url = @json(route('penjualan.products'));
    var oldDivision = @json((int) old('division_id')), index = 0, total = 0, timer;
    var fmt = function (n) { return Number(n).toLocaleString('id-ID'); };

    function loadDivisions() {
        var list = divisions[$('#outlet').val()] || [];
        var $d = $('#division').empty();
        if (list.length !== 1) $d.append(new Option(list.length ? '-- Pilih divisi --' : 'Tanpa divisi', ''));
        list.forEach(function (x) { $d.append(new Option(x.name, x.id, false, x.id === oldDivision)); });
    }

    var ppnRate = @json($ppnRate), pph22Min = @json($pph22Min);

    // Sama dengan App\Services\SaleTaxCalculator (server tetap penentu akhir).
    function discount(base, type, value) {
        value = Math.max(0, Number(value) || 0);
        return Math.min(base, Math.round(type === 'percentage' ? base * Math.min(100, value) / 100 : value));
    }

    // Nominal tampil dengan titik ribuan, persen boleh koma.
    function discountValue($input, type) {
        var text = String($input.val() || '');
        return type === 'percentage' ? text.replace(',', '.') : text.replace(/\D/g, '');
    }

    function prorate(amount, weights) {
        var sum = weights.reduce(function (a, b) { return a + b; }, 0);
        if (amount <= 0 || sum <= 0) return weights.map(function () { return 0; });
        var exact = weights.map(function (w) { return amount * w / sum; });
        var shares = exact.map(Math.floor);
        var left = amount - shares.reduce(function (a, b) { return a + b; }, 0);
        exact.map(function (v, i) { return [v - shares[i], i]; })
            .sort(function (a, b) { return b[0] - a[0] || a[1] - b[1]; })
            .slice(0, left).forEach(function (x) { shares[x[1]]++; });
        return shares;
    }

    function recalc() {
        var useDiscount = $('#use-discount').prop('checked'), useTax = $('#use-tax').prop('checked'), usePph = $('#use-pph').prop('checked');
        $('.discount-only').toggle(useDiscount);
        $('.tax-only').toggle(useTax || usePph);

        var subtotal = 0, lines = [];
        $('#items tr').each(function () {
            var amount = $(this).data('price') * (parseInt($(this).find('.qty').val(), 10) || 0);
            var cut = useDiscount ? discount(amount, $(this).find('.disc-type').val(), discountValue($(this).find('.disc-value'), $(this).find('.disc-type').val())) : 0;
            $(this).find('.line').text(fmt(amount - cut));
            subtotal += amount;
            lines.push({ dpp: amount - cut, type: $(this).data('pph') });
        });
        var after = lines.map(function (l) { return l.dpp; });
        var afterSum = after.reduce(function (a, b) { return a + b; }, 0);
        var nota = useDiscount ? discount(afterSum, $('#nota-type').val(), discountValue($('#nota-value'), $('#nota-type').val())) : 0;
        prorate(nota, after).forEach(function (share, i) { lines[i].dpp -= share; });

        var dpp = afterSum - nota, pph22Dpp = 0, pph22 = 0, pph23 = 0;
        lines.forEach(function (l) { if (l.type === 'pph22') pph22Dpp += l.dpp; });
        var apply22 = pph22Dpp > pph22Min || $('#force-pph22').prop('checked');
        if (usePph) {
            lines.forEach(function (l) {
                if (l.type === 'pph22' && apply22) pph22 += Math.round(l.dpp * 1.5 / 100);
                if (l.type === 'pph23') pph23 += Math.round(l.dpp * 2 / 100);
            });
        }
        var ppn = useTax ? Math.round(dpp * ppnRate / 100) : 0;
        $('#force-wrap').toggle(usePph && pph22Dpp > 0 && pph22Dpp <= pph22Min);
        total = dpp + ppn - pph22 - pph23;

        // Diskon barang sudah masuk di jumlah tiap baris.
        $('#sum-subtotal').text(fmt(afterSum));
        $('#sum-discount').text('-' + fmt(nota));
        $('#sum-ppn').text(fmt(ppn));
        $('#sum-pph22').text('-' + fmt(pph22));
        $('#sum-pph23').text('-' + fmt(pph23));
        $('#total').text(fmt(total));
    }

    function addItem(p) {
        var $row = $('#items tr[data-id="' + p.id + '"]');
        if ($row.length) {
            $row.find('.qty').val(function (i, v) { return (parseInt(v, 10) || 0) + 1; });
        } else {
            $row = $('<tr>').attr('data-id', p.id).data('price', p.price).data('pph', p.pph_type);
            $('<td>').text(p.name).append($('<input type="hidden">').attr('name', 'items[' + index + '][product_id]').val(p.id)).appendTo($row);
            $('<td>').append($('<input type="number" class="form-control qty" min="1" required>').attr({ name: 'items[' + index + '][qty]', max: p.stock }).val(1)).appendTo($row);
            $('<td>').text(fmt(p.price)).appendTo($row);
            $('<td class="discount-only">').append(
                $('<div class="input-group">').append(
                    $('<input type="text" inputmode="decimal" data-currency-input class="form-control disc-value" autocomplete="off">').attr({ name: 'items[' + index + '][discount_value]', 'data-currency-toggle': 'disc-type-' + index }),
                    $('<span class="input-group-btn" style="width:70px">').append(
                        $('<select class="form-control disc-type"><option value="nominal">Rp</option><option value="percentage">%</option></select>').attr({ name: 'items[' + index + '][discount_type]', id: 'disc-type-' + index }))
                )
            ).appendTo($row);
            $('<td class="line">').appendTo($row);
            $('<td><button type="button" class="btn btn-xs btn-danger remove"><i class="fa fa-trash"></i></button></td>').appendTo($row);
            $('#items').append($row);
            index++;
        }
        recalc();
    }

    $('#search').on('input', function () {
        var q = $.trim(this.value);
        clearTimeout(timer);
        if (q.length < 2) return $('#results').empty();
        timer = setTimeout(function () {
            var outlet = $('#outlet').val();
            $.getJSON(url, { outlet_id: outlet, q: q }).done(function (rows) {
                if (q !== $.trim($('#search').val()) || outlet !== $('#outlet').val()) return;
                $('#results').empty();
                rows.forEach(function (p) {
                    $('<a href="#" class="list-group-item">').text(p.name + ' | stok ' + p.stock + ' | Rp ' + fmt(p.price))
                        .data('product', p).appendTo('#results');
                });
                if (!rows.length) $('#results').append($('<span class="list-group-item">').text('Barang tidak ditemukan'));
            });
        }, 250);
    }).on('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); $('#results a:first').click(); }
    });

    $('#results').on('click', 'a', function (e) {
        e.preventDefault();
        addItem($(this).data('product'));
        $('#results').empty();
        $('#search').val('').focus();
    });
    // Ganti Rp/% mengosongkan nilai agar angka lama tidak salah arti.
    $('#nota-type').on('change', function () { $('#nota-value').val(''); recalc(); });
    $('#use-discount, #use-tax, #use-pph, #force-pph22').on('change', recalc);
    $('#nota-value').on('input', recalc);
    $('#items').on('change', '.disc-type', function () { $(this).closest('tr').find('.disc-value').val(''); recalc(); }).on('input', '.qty, .disc-value', recalc).on('click', '.remove', function () { $(this).closest('tr').remove(); recalc(); });
    $('#outlet').on('change', function () { $('#items, #results').empty(); recalc(); loadDivisions(); });
    $('#pay-full').on('click', function () { $('#paid').val(fmt(total)); });

    $('#preview').on('click', function () {
        var form = document.getElementById('sale-form'), $button = $(this);
        if (!$('#items tr').length) return alert('Tambahkan minimal satu barang.');
        if (!form.reportValidity()) return;
        window.rawCurrencyInputs(form);
        var payload = $(form).serialize();
        window.initCurrencyInputs(form);
        $button.prop('disabled', true);
        $.ajax({ url: @json(route('penjualan.preview')), method: 'POST', data: payload, dataType: 'json' })
            .done(function (res) { window.showNotaPreview(res.html); })
            .fail(function (xhr) {
                var res = xhr.responseJSON || {};
                alert(res.errors ? Object.values(res.errors).join('\n') : res.message || 'Preview gagal.');
            })
            .always(function () { $button.prop('disabled', false); });
    });

    $('#sale-form').on('submit', function (e) {
        var paid = Number($('#paid').val() || 0);
        if (!$('#items tr').length) { alert('Tambahkan minimal satu barang.'); window.initCurrencyInputs?.(this); return e.preventDefault(); }
        if (!confirm(paid >= total ? 'Simpan penjualan LUNAS?' : 'Simpan sebagai TEMPO, sisa Rp ' + fmt(total - paid) + '?')) {
            e.preventDefault();
            window.initCurrencyInputs?.(this);
        }
    });

    loadDivisions();
    recalc();
});
</script>
@endsection