@php
    $initItems = old('items');
    if ($initItems === null) {
        $initItems = $nota->exists
            ? $nota->items->map(fn ($i) => [
                'product_id' => $i->product_id, 'nama' => $i->nama, 'satuan' => $i->satuan,
                'qty' => $i->qty + 0, 'harga' => $i->harga + 0, 'pph_type' => $i->pph_type,
                'discount_type' => $i->discount_type, 'discount_value' => $i->discount_value + 0,
            ])->values()->all()
            : [];
    }
    $useDiscount = old('use_discount', $nota->use_discount || $nota->diskon > 0);
    $useTax = old('use_tax', $nota->use_tax || $nota->ppn > 0);
    $discountType = old('discount_type', $nota->discount_type ?: 'nominal');
    $discountValue = old('discount_value', ($nota->discount_value ?: $nota->diskon) ?: '');
    $tanggalValue = old('tanggal', optional($nota->tanggal)->format('Y-m-d\TH:i') ?? now()->format('Y-m-d\TH:i'));
@endphp

<style>
    .nf-search-wrap { position: relative; }
    .nf-results { position: absolute; z-index: 50; left: 0; right: 0; top: 100%; background: #fff; border: 1px solid #d2d6de;
        max-height: 300px; overflow-y: auto; box-shadow: 0 6px 16px rgba(0,0,0,.12); display: none; }
    .nf-results .nf-opt { padding: 8px 12px; cursor: pointer; border-bottom: 1px solid #f1f1f1; display: flex; justify-content: space-between; gap: 10px; }
    .nf-results .nf-opt:hover, .nf-results .nf-opt.active { background: #f0f4ff; }
    .nf-results .nf-code { color: #888; font-size: 12px; }
    #nf-items input.form-control { height: 32px; padding: 4px 8px; }
    #nf-items td { vertical-align: middle !important; }
    .nf-sum td { padding: 6px 8px; }
    .nf-big { font-size: 22px; font-weight: 700; }
</style>

@if ($errors->any())
    <div class="alert alert-danger">
        <ul style="margin:0;padding-left:18px">
            @foreach ($errors->all() as $e)<li>{{ $e }}</li>@endforeach
        </ul>
    </div>
@endif

<div class="callout callout-warning" style="margin-bottom:15px">
    <b>Nota fiktif</b> hanya arsip dokumen: <b>tidak mengurangi stok</b>, tidak masuk penjualan, kas, maupun laporan apa pun.
</div>

<script>
    // Pilih customer -> alamat & telp terisi otomatis, tetap bisa diedit.
    document.addEventListener('input', function (event) {
        if (event.target.id !== 'nf-customer-nama') return;
        var option = Array.from(document.querySelectorAll('#nf-customers option')).find(function (o) { return o.value === event.target.value; });
        if (!option) return;
        document.getElementById('nf-customer-alamat').value = option.dataset.alamat || '';
        document.getElementById('nf-customer-telp').value = option.dataset.telp || '';
    });
</script>

<form method="POST" action="{{ $action }}" id="nf-form" autocomplete="off">
    @csrf
    @if ($method !== 'POST') @method($method) @endif

    <div class="row">
        <div class="col-md-5">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Informasi Nota</h3></div>
                <div class="box-body">
                    <div class="form-group">
                        <label>No. Nota</label>
                        <input type="text" name="code" class="form-control" value="{{ old('code', $nota->code) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Jenis Nota</label>
                        <select name="nota_type" class="form-control">
                            @foreach (\App\Services\NotaNumberService::TYPES as $value => $label)
                                <option value="{{ $value }}" {{ old('nota_type', $nota->nota_type) === $value ? 'selected' : '' }}>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Tanggal &amp; Jam</label>
                        <input type="datetime-local" name="tanggal" class="form-control" value="{{ $tanggalValue }}" required>
                    </div>
                    <div class="form-group">
                        <label>Pilih Outlet <small class="text-muted">(hanya untuk mengisi otomatis, bisa diubah)</small></label>
                        <select id="nf-outlet" class="form-control">
                            <option value="">— isi manual —</option>
                            @foreach ($outlets as $o)
                                <option value="{{ $o->id }}" data-nama="{{ $o->name }}" data-alamat="{{ $o->alamat }}" data-footer="{{ $o->footer ? strip_tags($o->footer) : '' }}">{{ $o->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="form-group">
                        <label>Nama Toko (header nota)</label>
                        <input type="text" name="outlet_nama" id="nf-outlet-nama" class="form-control" value="{{ old('outlet_nama', $nota->outlet_nama) }}" required>
                    </div>
                    <div class="form-group">
                        <label>Alamat Toko</label>
                        <textarea name="outlet_alamat" id="nf-outlet-alamat" class="form-control" rows="2">{{ old('outlet_alamat', $nota->outlet_alamat) }}</textarea>
                    </div>
                </div>
            </div>
        </div>

        <div class="col-md-7">
            <div class="box box-primary">
                <div class="box-header with-border"><h3 class="box-title">Customer &amp; Pembayaran</h3></div>
                <div class="box-body">
                    <div class="row">
                        <div class="col-sm-6 form-group">
                            <label>Customer</label>
                            <input type="text" name="customer_nama" id="nf-customer-nama" class="form-control" list="nf-customers" value="{{ old('customer_nama', $nota->customer_nama) }}" placeholder="Ketik / pilih customer">
                            <datalist id="nf-customers">@foreach ($customers as $c)<option value="{{ $c->name }}" data-alamat="{{ $c->alamat }}" data-telp="{{ $c->no_telp }}"></option>@endforeach</datalist>
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>Kasir</label>
                            <input type="text" name="kasir_nama" class="form-control" value="{{ old('kasir_nama', $nota->kasir_nama) }}">
                        </div>
                        <div class="col-sm-8 form-group">
                            <label>Alamat Customer <small class="text-muted">(untuk INV A4)</small></label>
                            <input type="text" name="customer_alamat" id="nf-customer-alamat" class="form-control" value="{{ old('customer_alamat', $nota->customer_alamat) }}">
                        </div>
                        <div class="col-sm-4 form-group">
                            <label>Telp Customer</label>
                            <input type="text" name="customer_telp" id="nf-customer-telp" class="form-control" value="{{ old('customer_telp', $nota->customer_telp) }}">
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>Sales Person <small class="text-muted">(INV Arjuna)</small></label>
                            <input type="text" name="sales_person" class="form-control" maxlength="100" value="{{ old('sales_person', $nota->sales_person) }}">
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>Shipped Via <small class="text-muted">(INV Arjuna)</small></label>
                            <input type="text" name="shipped_via" class="form-control" maxlength="100" value="{{ old('shipped_via', $nota->shipped_via) }}">
                        </div>
                        <div class="col-sm-6 form-group">
                            <label>Metode Pembayaran</label>
                            <input type="text" name="metode_bayar" class="form-control" list="nf-payments" value="{{ old('metode_bayar', $nota->metode_bayar) }}" placeholder="Tunai / Transfer / dll">
                            <datalist id="nf-payments"><option value="Tunai">@foreach ($payments as $p)<option value="{{ $p }}">@endforeach</datalist>
                        </div>
                        <div class="col-sm-12 form-group">
                            <label>Catatan internal <small class="text-muted">(tidak dicetak)</small></label>
                            <input type="text" name="catatan" class="form-control" value="{{ old('catatan', $nota->catatan) }}">
                        </div>
                        <div class="col-sm-12 form-group">
                            <label>Teks Footer Nota</label>
                            <textarea name="footer" id="nf-footer" class="form-control" rows="2">{{ old('footer', $nota->footer) }}</textarea>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>

    <div class="box box-success">
        <div class="box-header with-border"><h3 class="box-title">Barang</h3></div>
        <div class="box-body">
            <div class="form-group">
                <label class="checkbox-inline"><input type="checkbox" name="use_discount" id="nf-use-discount" value="1" {{ $useDiscount ? 'checked' : '' }}> Diskon</label>
                <label class="checkbox-inline"><input type="checkbox" name="use_tax" id="nf-use-tax" value="1" {{ $useTax ? 'checked' : '' }}> PPN {{ $ppnRate + 0 }}%</label>
                <label class="checkbox-inline"><input type="checkbox" name="use_pph" id="nf-use-pph" value="1" {{ old('use_pph', $nota->use_pph) ? 'checked' : '' }}> PPh</label>
                <label class="checkbox-inline" id="nf-force-wrap"><input type="checkbox" name="force_pph22" id="nf-force-pph22" value="1" {{ old('force_pph22', $nota->force_pph22) ? 'checked' : '' }}> Tetap hitung PPh 22 walau di bawah Rp{{ number_format($pph22Min, 0, ',', '.') }}</label>
            </div>
            <div class="row" style="margin-bottom:10px">
                <div class="col-sm-8 nf-search-wrap">
                    <input type="text" id="nf-q" class="form-control input-lg" placeholder="Cari barang (nama / kode) lalu Enter atau klik… bisa scan barcode">
                    <div class="nf-results" id="nf-results"></div>
                </div>
                <div class="col-sm-4">
                    <button type="button" class="btn btn-default btn-lg btn-block" id="nf-add-manual"><i class="fa fa-plus"></i> Barang Manual</button>
                </div>
            </div>

            <div class="table-responsive">
                <table class="table table-bordered table-striped" id="nf-items">
                    <thead>
                        <tr>
                            <th>Nama Barang</th>
                            <th style="width:90px">Satuan</th>
                            <th style="width:100px">Qty</th>
                            <th style="width:150px">Harga</th>
                            <th style="width:200px" class="nf-discount-only">Diskon barang</th>
                            <th style="width:150px" class="text-right">Jumlah</th>
                            <th style="width:40px"></th>
                        </tr>
                    </thead>
                    <tbody></tbody>
                </table>
            </div>
            <p class="text-muted" id="nf-empty">Belum ada barang. Cari barang di atas atau klik “Barang Manual”.</p>

            <div class="row">
                <div class="col-md-6 nf-discount-only">
                    <label>Diskon nota</label>
                    <div class="row">
                        <div class="col-xs-5">
                            <select name="discount_type" id="nf-discount-type" class="form-control">
                                <option value="nominal">Rp</option>
                                <option value="percentage" {{ $discountType === 'percentage' ? 'selected' : '' }}>%</option>
                            </select>
                        </div>
                        <div class="col-xs-7"><input type="text" inputmode="decimal" data-currency-input data-currency-toggle="nf-discount-type" name="discount_value" id="nf-discount-value" class="form-control" value="{{ $discountValue }}"></div>
                    </div>
                </div>
                <div class="col-md-6 pull-right">
                    <table class="table table-condensed nf-sum text-right">
                        <tr><th>Subtotal</th><td id="nf-subtotal">0</td></tr>
                        <tr class="nf-discount-only"><th>Diskon</th><td id="nf-discount">0</td></tr>
                        <tr class="nf-tax-only"><th>PPN {{ $ppnRate + 0 }}%</th><td id="nf-ppn">0</td></tr>
                        <tr class="nf-tax-only"><th>PPh 22</th><td id="nf-pph22">0</td></tr>
                        <tr class="nf-tax-only"><th>PPh 23</th><td id="nf-pph23">0</td></tr>
                        <tr><th>TOTAL</th><td class="nf-big" id="nf-total">0</td></tr>
                        <tr><th>Kembali</th><td id="nf-kembali">0</td></tr>
                    </table>
                </div>
            </div>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Dibayar (kosong = tempo)</label>
                    <div class="input-group">
                        <input type="text" inputmode="numeric" data-currency-input name="bayar" id="nf-bayar" class="form-control" value="{{ old('bayar', $nota->bayar > 0 ? $nota->bayar + 0 : '') }}">
                        <span class="input-group-btn"><button type="button" id="nf-pay-full" class="btn btn-default">Lunas</button></span>
                    </div>
                </div>
                <div class="col-md-4 form-group">
                    <label>Jatuh tempo (opsional)</label>
                    <input type="date" name="due_date" class="form-control" value="{{ old('due_date', optional($nota->due_date)->format('Y-m-d')) }}">
                </div>
            </div>
        </div>
        <div class="box-footer">
            <a href="{{ route('nota-fiktif.index') }}" class="btn btn-default">Batal</a>
            <button type="button" id="nf-preview" class="btn btn-default"><i class="fa fa-eye"></i> Preview Nota</button>
            <button type="submit" class="btn btn-success pull-right"><i class="fa fa-save"></i> Simpan &amp; Lihat Nota</button>
        </div>
    </div>
</form>

<script>
document.addEventListener('DOMContentLoaded', function () {
    var searchUrl = @json(route('nota-fiktif.products'));
    var init = @json(array_values($initItems));
    var ppnRate = @json($ppnRate), pph22Min = @json($pph22Min), total = 0;
    var tbody = document.querySelector('#nf-items tbody');
    var q = document.getElementById('nf-q');
    var box = document.getElementById('nf-results');
    var results = [], activeIdx = -1, timer = null, seq = 0;

    function fmt(n) { return new Intl.NumberFormat('id-ID', { maximumFractionDigits: 2 }).format(n || 0); }
    function num(v) { var n = parseFloat(v); return isNaN(n) ? 0 : n; }
    // Input rupiah tampil dengan titik ribuan.
    function money(v) { return Number(String(v).replace(/\D/g, '')) || 0; }
    function byId(id) { return document.getElementById(id); }
    function discount(base, type, text) {
        var value = type === 'percentage' ? num(String(text).replace(',', '.')) : money(text);
        value = Math.max(0, value);
        return Math.min(base, Math.round(type === 'percentage' ? base * Math.min(100, value) / 100 : value));
    }
    // Sama dengan App\Services\SaleTaxCalculator::prorate.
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
    function esc(s) { return String(s == null ? '' : s).replace(/[&<>"']/g, function (c) { return {'&':'&amp;','<':'&lt;','>':'&gt;','"':'&quot;',"'":'&#39;'}[c]; }); }

    function addRow(it) {
        var k = seq++;
        var tr = document.createElement('tr');
        var name = 'items[' + k + ']';
        var pph = it.pph_type || 'none';
        var harga = it.harga == null ? 0 : Math.round(num(it.harga));
        // Barang manual memilih PPh sendiri; barang master mengikuti kategori.
        var pphField = it.product_id
            ? '<input type="hidden" class="nf-pph" name="' + name + '[pph_type]" value="' + esc(pph) + '">'
            : '<select class="form-control input-sm nf-pph nf-tax-only" name="' + name + '[pph_type]" style="margin-top:4px">' +
                '<option value="none">Tanpa PPh</option><option value="pph22">PPh 22 (1,5%)</option><option value="pph23">PPh 23 (2%)</option></select>';
        tr.innerHTML =
            '<td><input type="hidden" name="items[' + k + '][product_id]" value="' + esc(it.product_id || '') + '">' +
            '<input type="text" class="form-control" name="items[' + k + '][nama]" value="' + esc(it.nama) + '" required>' + pphField + '</td>' +
            '<td><input type="text" class="form-control" name="items[' + k + '][satuan]" value="' + esc(it.satuan) + '"></td>' +
            '<td><input type="number" step="any" min="0" class="form-control text-right nf-qty" name="items[' + k + '][qty]" value="' + (it.qty == null ? 1 : it.qty) + '" required></td>' +
            '<td><input type="text" inputmode="numeric" data-currency-input class="form-control text-right nf-harga" name="' + name + '[harga]" value="' + harga + '" required></td>' +
            '<td class="nf-discount-only"><div class="input-group">' +
                '<input type="text" inputmode="decimal" data-currency-input data-currency-toggle="nf-disc-type-' + k + '" class="form-control nf-disc-value" name="' + name + '[discount_value]" value="' + esc(it.discount_value || '') + '">' +
                '<span class="input-group-btn" style="width:70px"><select class="form-control nf-disc-type" id="nf-disc-type-' + k + '" name="' + name + '[discount_type]"><option value="nominal">Rp</option><option value="percentage">%</option></select></span>' +
            '</div></td>' +
            '<td class="text-right nf-sub">0</td>' +
            '<td><button type="button" class="btn btn-xs btn-danger nf-del"><i class="fa fa-times"></i></button></td>';
        tbody.appendChild(tr);
        tr.querySelector('.nf-disc-type').value = it.discount_type || 'nominal';
        if (!it.product_id) tr.querySelector('.nf-pph').value = pph;
        window.initCurrencyInputs(tr);
        recalc();
        return tr;
    }

    function recalc() {
        var useDiscount = byId('nf-use-discount').checked, useTax = byId('nf-use-tax').checked, usePph = byId('nf-use-pph').checked;
        var rows = Array.prototype.slice.call(tbody.querySelectorAll('tr'));
        var lines = rows.map(function (tr) {
            var amount = Math.round(num(tr.querySelector('.nf-qty').value) * money(tr.querySelector('.nf-harga').value));
            var cut = useDiscount ? discount(amount, tr.querySelector('.nf-disc-type').value, tr.querySelector('.nf-disc-value').value) : 0;
            tr.querySelector('.nf-sub').textContent = fmt(amount - cut);
            return { dpp: amount - cut, type: tr.querySelector('.nf-pph').value };
        });
        var after = lines.map(function (l) { return l.dpp; });
        var afterSum = after.reduce(function (a, b) { return a + b; }, 0);
        var nota = useDiscount ? discount(afterSum, byId('nf-discount-type').value, byId('nf-discount-value').value) : 0;
        prorate(nota, after).forEach(function (share, i) { lines[i].dpp -= share; });

        var dpp = afterSum - nota, pph22Dpp = 0, pph22 = 0, pph23 = 0;
        lines.forEach(function (l) { if (l.type === 'pph22') pph22Dpp += l.dpp; });
        var apply22 = pph22Dpp > pph22Min || byId('nf-force-pph22').checked;
        if (usePph) {
            lines.forEach(function (l) {
                if (l.type === 'pph22' && apply22) pph22 += Math.round(l.dpp * 1.5 / 100);
                if (l.type === 'pph23') pph23 += Math.round(l.dpp * 2 / 100);
            });
        }
        var ppn = useTax ? Math.round(dpp * ppnRate / 100) : 0;
        total = dpp + ppn - pph22 - pph23;

        document.querySelectorAll('.nf-discount-only').forEach(function (el) { el.style.display = useDiscount ? '' : 'none'; });
        document.querySelectorAll('.nf-tax-only').forEach(function (el) { el.style.display = useTax || usePph ? '' : 'none'; });
        byId('nf-force-wrap').style.display = usePph && pph22Dpp > 0 && pph22Dpp <= pph22Min ? '' : 'none';

        byId('nf-subtotal').textContent = fmt(afterSum);
        byId('nf-discount').textContent = '-' + fmt(nota);
        byId('nf-ppn').textContent = fmt(ppn);
        byId('nf-pph22').textContent = '-' + fmt(pph22);
        byId('nf-pph23').textContent = '-' + fmt(pph23);
        byId('nf-total').textContent = fmt(total);
        byId('nf-kembali').textContent = fmt(Math.max(0, money(byId('nf-bayar').value) - total));
        byId('nf-empty').style.display = tbody.children.length ? 'none' : '';
    }

    function addProduct(p) {
        var existing = null;
        tbody.querySelectorAll('tr').forEach(function (tr) {
            if (String(tr.querySelector('input[type=hidden]').value) === String(p.id)) existing = tr;
        });
        if (existing) {
            var qi = existing.querySelector('.nf-qty');
            qi.value = num(qi.value) + 1;
            recalc();
        } else {
            addRow({ product_id: p.id, nama: p.name, satuan: p.satuan, qty: 1, harga: p.harga, pph_type: p.pph_type });
        }
        q.value = ''; hide(); q.focus();
    }

    function hide() { box.style.display = 'none'; results = []; activeIdx = -1; }
    function render() {
        if (!results.length) { box.innerHTML = '<div class="nf-opt text-muted">Tidak ada barang ditemukan</div>'; box.style.display = 'block'; return; }
        box.innerHTML = results.map(function (p, i) {
            return '<div class="nf-opt' + (i === activeIdx ? ' active' : '') + '" data-i="' + i + '"><span>' + esc(p.name) +
                ' <span class="nf-code">' + esc(p.code || '') + '</span></span><b>' + fmt(p.harga) + '</b></div>';
        }).join('');
        box.style.display = 'block';
    }

    q.addEventListener('input', function () {
        clearTimeout(timer);
        var v = q.value.trim();
        if (!v) return hide();
        timer = setTimeout(function () {
            fetch(searchUrl + '?q=' + encodeURIComponent(v), { headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, credentials: 'same-origin' })
                .then(function (r) { return r.json(); })
                .then(function (rows) { if (q.value.trim() !== v) return; results = rows; activeIdx = rows.length ? 0 : -1; render(); })
                .catch(function () { hide(); });
        }, 200);
    });
    q.addEventListener('keydown', function (e) {
        if (e.key === 'Enter') { e.preventDefault(); if (results[activeIdx]) addProduct(results[activeIdx]); }
        else if (e.key === 'ArrowDown' && results.length) { e.preventDefault(); activeIdx = (activeIdx + 1) % results.length; render(); }
        else if (e.key === 'ArrowUp' && results.length) { e.preventDefault(); activeIdx = (activeIdx - 1 + results.length) % results.length; render(); }
        else if (e.key === 'Escape') hide();
    });
    box.addEventListener('mousedown', function (e) {
        var el = e.target.closest('.nf-opt[data-i]');
        if (el) { e.preventDefault(); addProduct(results[parseInt(el.dataset.i, 10)]); }
    });
    document.addEventListener('click', function (e) { if (!e.target.closest('.nf-search-wrap')) hide(); });

    document.getElementById('nf-add-manual').addEventListener('click', function () {
        var tr = addRow({ nama: '', satuan: '', qty: 1, harga: 0 });
        tr.querySelector('input[type=text]').focus();
    });
    tbody.addEventListener('input', recalc);
    tbody.addEventListener('click', function (e) {
        var b = e.target.closest('.nf-del');
        if (b) { b.closest('tr').remove(); recalc(); }
    });
    // Ganti Rp/% mengosongkan nilai agar angka lama tidak salah arti.
    tbody.addEventListener('change', function (e) {
        if (!e.target.classList.contains('nf-disc-type')) return;
        e.target.closest('tr').querySelector('.nf-disc-value').value = '';
        recalc();
    });
    byId('nf-discount-type').addEventListener('change', function () { byId('nf-discount-value').value = ''; recalc(); });
    ['nf-use-discount', 'nf-use-tax', 'nf-use-pph', 'nf-force-pph22'].forEach(function (id) { byId(id).addEventListener('change', recalc); });
    ['nf-discount-value', 'nf-bayar'].forEach(function (id) { byId(id).addEventListener('input', recalc); });
    byId('nf-pay-full').addEventListener('click', function () { byId('nf-bayar').value = fmt(total); recalc(); });

    byId('nf-preview').addEventListener('click', function () {
        var form = byId('nf-form'), button = this;
        if (!tbody.children.length) return alert('Minimal pilih 1 barang.');
        if (!form.reportValidity()) return;
        window.rawCurrencyInputs(form);
        var payload = new FormData(form);
        window.initCurrencyInputs(form);
        payload.delete('_method');
        payload.append('nota_id', @json($nota->id));
        button.disabled = true;
        fetch(@json(route('nota-fiktif.preview')), { method: 'POST', body: payload, credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (r) {
                return r.json().then(function (res) {
                    if (!r.ok) throw new Error(res.errors ? Object.values(res.errors).join('\n') : res.message);
                    window.showNotaPreview(res.html);
                });
            })
            .catch(function (err) { alert(err.message || 'Preview gagal.'); })
            .finally(function () { button.disabled = false; });
    });

    document.getElementById('nf-outlet').addEventListener('change', function () {
        var o = this.options[this.selectedIndex];
        if (!o.value) return;
        document.getElementById('nf-outlet-nama').value = o.dataset.nama || '';
        document.getElementById('nf-outlet-alamat').value = o.dataset.alamat || '';
        if (o.dataset.footer) document.getElementById('nf-footer').value = o.dataset.footer;
    });

    document.getElementById('nf-form').addEventListener('submit', function (e) {
        if (!tbody.children.length) { e.preventDefault(); alert('Minimal pilih 1 barang.'); window.initCurrencyInputs(this); return; }
        var paid = money(byId('nf-bayar').value);
        if (!confirm(paid >= total ? 'Simpan nota LUNAS?' : 'Simpan sebagai TEMPO, sisa Rp ' + fmt(total - paid) + '?')) {
            e.preventDefault();
            window.initCurrencyInputs(this);
        }
    });
    // Enter di kolom isian jangan men-submit form tanpa sengaja
    document.getElementById('nf-form').addEventListener('keydown', function (e) {
        if (e.key === 'Enter' && e.target.tagName === 'INPUT') e.preventDefault();
    });

    init.forEach(addRow);
    recalc();
});
</script>