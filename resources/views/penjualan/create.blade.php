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

                <div class="table-responsive">
                    <table class="table table-bordered">
                        <thead><tr><th>Barang</th><th style="width:110px;">Qty</th><th>Harga</th><th>Jumlah</th><th style="width:50px;"></th></tr></thead>
                        <tbody id="items"></tbody>
                        <tfoot><tr><th colspan="3" class="text-right">Perkiraan total</th><th id="total">0</th><th></th></tr></tfoot>
                    </table>
                </div>
                <p class="help-block">Total akhir dihitung server, termasuk promo yang berlaku.</p>

                <div class="row">
                    <div class="col-md-3 form-group">
                        <label>Dibayar (kosong = tempo)</label>
                        <div class="input-group">
                            <input type="number" name="paid_amount" id="paid" class="form-control" min="0" value="{{ old('paid_amount') }}">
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
                        <label>Referensi</label>
                        <input type="text" name="payment_reference" class="form-control" value="{{ old('payment_reference') }}">
                    </div>
                    <div class="col-md-3 form-group">
                        <label>Jatuh tempo (opsional)</label>
                        <input type="date" name="due_date" class="form-control" value="{{ old('due_date') }}">
                    </div>
                </div>
            </div>
            <div class="box-footer"><button type="submit" class="btn btn-primary">Simpan Penjualan</button></div>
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

    function recalc() {
        total = 0;
        $('#items tr').each(function () {
            var line = $(this).data('price') * (parseInt($(this).find('.qty').val(), 10) || 0);
            $(this).find('.line').text(fmt(line));
            total += line;
        });
        $('#total').text(fmt(total));
    }

    function addItem(p) {
        var $row = $('#items tr[data-id="' + p.id + '"]');
        if ($row.length) {
            $row.find('.qty').val(function (i, v) { return (parseInt(v, 10) || 0) + 1; });
        } else {
            $row = $('<tr>').attr('data-id', p.id).data('price', p.price);
            $('<td>').text(p.name).append($('<input type="hidden">').attr('name', 'items[' + index + '][product_id]').val(p.id)).appendTo($row);
            $('<td>').append($('<input type="number" class="form-control qty" min="1" required>').attr({ name: 'items[' + index + '][qty]', max: p.stock }).val(1)).appendTo($row);
            $('<td>').text(fmt(p.price)).appendTo($row);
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
    $('#items').on('input', '.qty', recalc).on('click', '.remove', function () { $(this).closest('tr').remove(); recalc(); });
    $('#outlet').on('change', function () { $('#items, #results').empty(); recalc(); loadDivisions(); });
    $('#pay-full').on('click', function () { $('#paid').val(total); });

    $('#sale-form').on('submit', function (e) {
        var paid = Number($('#paid').val() || 0);
        if (!$('#items tr').length) { alert('Tambahkan minimal satu barang.'); return e.preventDefault(); }
        if (!confirm(paid >= total ? 'Simpan penjualan LUNAS?' : 'Simpan sebagai TEMPO, sisa Rp ' + fmt(total - paid) + '?')) e.preventDefault();
    });

    loadDivisions();
});
</script>
@endsection