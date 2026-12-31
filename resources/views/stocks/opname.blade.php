@extends('layouts.master')
@section('title', 'Stock Opname')
@section('container')
    <section class="content-header">
        <h1>Stock Opname</h1>
    </section>
    <section class="content">
        <div class="row">
            <div class="col-sm-12">
                <div class="box">
                    <div class="box-header">
                        <h3 class="box-title"><strong>STOCK OPNAME</strong></h3>
                    </div>
                    <div class="box-body">
                        <table class="table table-borderless mb-2" style="width: 70%">
                            <tr>
                                <td style="white-space:nowrap">Tanggal Stock Opname</td>
                                <td>
                                    <input type="date" id="tglStockOpname" class="form-control" value="{{ date('Y-m-d') }}" />
                                </td>
                                <td style="white-space:nowrap;padding-left:16px">Lokasi</td>
                                <td>
                                    <select id="filterLokasi" class="form-control select2">
                                        <option value="">-- Semua Lokasi --</option>
                                        @foreach($lokasiOptions as $lok)
                                            <option value="{{ $lok }}">{{ $lok }}</option>
                                        @endforeach
                                    </select>
                                </td>
                            </tr>
                            <tr>
                                <td style="white-space:nowrap">Kategori <span class="text-red">*</span></td>
                                <td colspan="3">
                                    <select id="filterCategory" class="form-control select2">
                                        <option value="">-- Pilih Kategori --</option>
                                        @foreach($categoryOptions as $cat)
                                            <option value="{{ $cat->id }}">{{ $cat->name }}</option>
                                        @endforeach
                                    </select>
                                    <small class="text-muted">Pilih kategori terlebih dahulu untuk memuat data stock.</small>
                                </td>
                            </tr>
                        </table>

                        <div class="table-responsive">
                            <table id="datatable" class="table table-bordered table-striped">
                                <thead>
                                    <tr>
                                        <th>No</th>
                                        <th>Barcode</th>
                                        <th>Product</th>
                                        <th>Satuan</th>
                                        <th>Stock Fisik</th>
                                        <th>Stock di Kartu</th>
                                        <th>Selisih</th>
                                        <th>Keterangan</th>
                                    </tr>
                                </thead>
                                <tbody id="tableBody">
                                    <tr>
                                        <td colspan="8" class="text-center">Silakan pilih Kategori terlebih dahulu.</td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>

                        <div class="mt-3 d-flex justify-content-between">
                            <button class="btn btn-success" id="btnSaveOpname" disabled>
                                <i class="fa fa-save"></i> Save Stock Opname
                            </button>
                            <a id="btnExportTemplate" href="{{ route('stock.opname.export-template') }}"
                               class="btn btn-sm btn-default">
                                <i class="fa fa-file-excel-o"></i> Export Template
                            </a>
                            <form method="GET" action="{{ route('laporan.stock-opname') }}" style="display:inline;">
                                <input type="hidden" name="tanggal" id="exportTanggal" value="{{ date('Y-m-d') }}" />
                                <input type="hidden" name="lokasi" id="exportLokasi" value="" />
                                <button type="submit" class="btn btn-sm btn-success">
                                    <i class="fa fa-file-excel-o"></i> Export Laporan
                                </button>
                            </form>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>
@endsection

@section('page-script')
    <script>
        let allStockData = [];

        $(document).ready(function() {
            const params = new URLSearchParams(window.location.search);
            const initialCategory = params.get('category_id') || '';
            const initialLokasi   = params.get('lokasi') || '';

            // Preselect dropdown sesuai URL
            if (initialCategory) $('#filterCategory').val(initialCategory).trigger('change.select2');
            if (initialLokasi)   $('#filterLokasi').val(initialLokasi).trigger('change.select2');

            updateExportTemplateUrl();
            $('#exportLokasi').val(initialLokasi);

            if (initialCategory) {
                loadStockData();
            } else {
                renderEmptyState('Silakan pilih Kategori terlebih dahulu.');
            }

            function renderEmptyState(message) {
                $('#tableBody').html(`<tr><td colspan="8" class="text-center">${message}</td></tr>`);
                $('#btnSaveOpname').prop('disabled', true);
                allStockData = [];
            }

            function loadStockData() {
                const categoryId = $('#filterCategory').val();

                if (!categoryId) {
                    renderEmptyState('Silakan pilih Kategori terlebih dahulu.');
                    return;
                }

                const lokasi = $('#filterLokasi').val();

                renderEmptyState('Memuat data...');

                $.get('{{ route('stock.opname.data') }}', {
                    lokasi:      lokasi,
                    category_id: categoryId,
                }, function(data) {
                    allStockData = data.stocks;
                    renderInitialRows();
                    $('#btnSaveOpname').prop('disabled', false);
                }).fail(function() {
                    alert('Gagal memuat data stock');
                    renderEmptyState('Gagal memuat data. Silakan coba lagi.');
                });
            }

            function renderInitialRows() {
                const tbody = $('#tableBody');
                tbody.empty();

                if (allStockData.length === 0) {
                    tbody.html('<tr><td colspan="8" class="text-center">Tidak ada data stock untuk kategori ini.</td></tr>');
                    return;
                }

                allStockData.forEach((item, index) => {
                    const newRow = `
                <tr>
                    <td>${index + 1}</td>
                    <td><input type="text" class="form-control sku" value="${item.product_code}" disabled /></td>
                    <td><input type="text" class="form-control product-name" value="${String(item.product_name).replace(/"/g, '&quot;')}" data-product-id="${item.product_id}" disabled /></td>
                    <td><input type="text" class="form-control satuan" value="${item.satuan}" disabled /></td>
                    <td><input type="number" step="0.01" class="form-control stock_fisik" value="${item.qty}" /></td>
                    <td><input type="number" class="form-control stock_dikartu" value="${item.qty}" disabled /></td>
                    <td><input type="number" step="0.01" class="form-control selisih" value="0" disabled /></td>
                    <td><input type="text" class="form-control keterangan" value="" /></td>
                </tr>
            `;
                    tbody.append(newRow);
                });

                attachEventListeners();
            }

            function attachEventListeners() {
                $('.stock_fisik').off('input').on('input', function() {
                    const row = $(this).closest('tr');
                    const stockFisik = parseFloat($(this).val()) || 0;
                    const stockKartu = parseFloat(row.find('.stock_dikartu').val()) || 0;
                    const selisih = (stockFisik - stockKartu).toFixed(2);
                    row.find('.selisih').val(selisih);
                });
            }

            function updateNomorUrut() {
                $('#tableBody tr').each(function(index) {
                    $(this).find('td:first').text(index + 1);
                });
            }

            function updateExportTemplateUrl() {
                const lokasi     = $('#filterLokasi').val();
                const categoryId = $('#filterCategory').val();
                const base       = '{{ route('stock.opname.export-template') }}';

                const exportParams = new URLSearchParams();
                if (lokasi)     exportParams.append('lokasi', lokasi);
                if (categoryId) exportParams.append('category_id', categoryId);

                const query = exportParams.toString();
                $('#btnExportTemplate').attr('href', query ? base + '?' + query : base);
            }

            function reloadWithParams() {
                const categoryId = $('#filterCategory').val();
                const lokasi     = $('#filterLokasi').val();

                const newParams = new URLSearchParams();
                if (categoryId) newParams.append('category_id', categoryId);
                if (lokasi)     newParams.append('lokasi', lokasi);

                const query = newParams.toString();
                window.location.href = window.location.pathname + (query ? '?' + query : '');
            }

            $('#tglStockOpname').on('change', function() {
                $('#exportTanggal').val($(this).val());
            });

            // Ganti Kategori -> reload halaman
            $('#filterCategory').on('change', function() {
                reloadWithParams();
            });

            // Ganti Lokasi -> reload halaman juga (biar konsisten sumbernya dari URL)
            $('#filterLokasi').on('change', function() {
                reloadWithParams();
            });

            $('#btnSaveOpname').on('click', function() {
                if (!$('#filterCategory').val()) {
                    alert('Pilih Kategori terlebih dahulu.');
                    return;
                }

                const tglStockOpname = $('#tglStockOpname').val();
                if (!tglStockOpname) {
                    alert('Tanggal Stock Opname harus diisi!');
                    return;
                }

                const items = [];
                $('#tableBody tr').each(function() {
                    const row          = $(this);
                    const productInput = row.find('.product-name');

                    const productId = productInput.data('product-id');

                    const selisih     = parseFloat(row.find('.selisih').val()) || 0;
                    const keterangan  = row.find('.keterangan').val().trim();
                    const systemQty   = parseFloat(row.find('.stock_dikartu').val()) || 0;
                    const physicalQty = parseFloat(row.find('.stock_fisik').val()) || 0;

                    if (productId && selisih !== 0) {
                        items.push({
                            product_id:   productId,
                            selisih:      selisih,
                            system_qty:   systemQty,
                            physical_qty: physicalQty,
                            keterangan:   keterangan,
                        });
                    }
                });

                if (items.length === 0) {
                    alert('Tidak ada perubahan stock untuk disimpan!');
                    return;
                }

                if (!confirm(`Simpan ${items.length} penyesuaian stock?`)) {
                    return;
                }

                $.ajax({
                    url: '{{ route('stock.opname.save') }}',
                    method: 'POST',
                    contentType: 'application/json',
                    data: JSON.stringify({
                        _token: '{{ csrf_token() }}',
                        adjustment_date: tglStockOpname,
                        items: items
                    }),
                    success: function(data) {
                        if (data.success) {
                            alert('Stock opname berhasil disimpan!');
                            location.reload();
                        } else {
                            alert('Gagal menyimpan: ' + data.message);
                        }
                    },
                    error: function(xhr) {
                        alert('Terjadi kesalahan saat menyimpan data');
                        console.error(xhr.responseText);
                    }
                });
            });
        });
    </script>
@endsection