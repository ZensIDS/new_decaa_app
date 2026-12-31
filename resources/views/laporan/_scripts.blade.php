<script>
$(function () {
    var FMT_VIEW = 'DD/MM/YYYY';
    var FMT_API  = 'YYYY-MM-DD';

    var LOCALE = {
        format: FMT_VIEW, separator: ' - ',
        applyLabel: 'Terapkan', cancelLabel: 'Batal', customRangeLabel: 'Custom',
        fromLabel: 'Dari', toLabel: 'Sampai', firstDay: 1,
        daysOfWeek: ['Mg', 'Sn', 'Sl', 'Rb', 'Km', 'Jm', 'Sb'],
        monthNames: ['Januari', 'Februari', 'Maret', 'April', 'Mei', 'Juni', 'Juli', 'Agustus', 'September', 'Oktober', 'November', 'Desember']
    };

    var MONTH_LOCKED = @json(\App\Support\MonthLock::applies());

    function presetRanges() {
        if (MONTH_LOCKED) {
            return {
                'Hari Ini': [moment(), moment()],
                'Bulan Ini': [moment().startOf('month'), moment()]
            };
        }
        return {
            'Hari Ini': [moment(), moment()],
            'Kemarin': [moment().subtract(1, 'days'), moment().subtract(1, 'days')],
            '7 Hari Terakhir': [moment().subtract(6, 'days'), moment()],
            '30 Hari Terakhir': [moment().subtract(29, 'days'), moment()],
            'Bulan Ini': [moment().startOf('month'), moment()],
            'Bulan Lalu': [moment().subtract(1, 'month').startOf('month'), moment().subtract(1, 'month').endOf('month')],
            'Tahun Ini': [moment().startOf('year'), moment()]
        };
    }

    /* ---------- Pencarian & filter kategori ----------
       Catatan perbaikan bug: dulu grup dihitung dengan `.rpt-item:visible`.
       Item di dalam grup yang sedang disembunyikan selalu dianggap tidak
       terlihat, sehingga grup itu tidak pernah muncul lagi saat pindah tab.
       Sekarang jumlah item per grup dihitung dari hasil filter itu sendiri. */
    var activeCat = 'all';

    function applyFilter() {
        var q = $.trim($('#rpt-search').val()).toLowerCase();
        var any = false;

        $('.rpt-group').each(function () {
            var $group = $(this);
            var shown = 0;

            $group.find('.rpt-item').each(function () {
                var $item = $(this);
                var okCat = (activeCat === 'all' || String($item.data('cat')) === activeCat);
                var okTxt = (!q || String($item.data('search')).indexOf(q) > -1);
                var show = okCat && okTxt;
                $item.toggleClass('is-hidden', !show);
                if (show) { shown++; }
            });

            $group.toggleClass('is-hidden', shown === 0);
            if (shown > 0) { any = true; }
        });

        $('#rpt-empty').toggleClass('is-hidden', any);
    }

    function setCategory(cat) {
        activeCat = String(cat);
        $('.rpt-chip').removeClass('active').filter(function () {
            return String($(this).data('cat')) === activeCat;
        }).addClass('active');
        applyFilter();
    }

    $('#rpt-search').on('input', applyFilter);
    $(document).on('click', '.rpt-chip', function () { setCategory($(this).data('cat')); });
    $(document).on('click', '#rpt-reset', function () { $('#rpt-search').val(''); setCategory('all'); });

    applyFilter();

    /* ---------- Daterangepicker di setiap modal ---------- */
    $('.rpt-range').each(function () {
        var $el = $(this);
        var $modal = $el.closest('.rpt-modal');
        var start = moment($el.data('start'), FMT_API);
        var end = moment($el.data('end'), FMT_API);

        $el.daterangepicker({
            startDate: start,
            endDate: end,
            ranges: presetRanges(),
            minDate: MONTH_LOCKED ? moment().startOf('month') : false,
            maxDate: MONTH_LOCKED ? moment() : false,
            autoUpdateInput: false,
            parentEl: '#' + $modal.attr('id') + ' .modal-body',
            opens: 'center',
            locale: LOCALE
        }).on('apply.daterangepicker', function (ev, picker) {
            $(this).val(picker.startDate.format(FMT_VIEW) + ' - ' + picker.endDate.format(FMT_VIEW));
            hideError($modal);
        });

        $el.val(start.format(FMT_VIEW) + ' - ' + end.format(FMT_VIEW));
    });

    $('.rpt-modal').on('hidden.bs.modal', function () {
        var picker = $(this).find('.rpt-range').data('daterangepicker');
        if (picker) { picker.hide(); }
        hideError($(this));
    });

    /* ---------- Daftar divisi mengikuti outlet terpilih ---------- */
    $('.rpt-division').each(function () {
        var $division = $(this);
        var $all = $division.find('option[data-outlet]').clone();
        $division.closest('.rpt-modal').find('select[id^="outlet_"]').on('change', function () {
            var outlet = $(this).val();
            $division.find('option[data-outlet]').remove();
            $division.append($all.filter(function () { return !outlet || String($(this).data('outlet')) === String(outlet); }));
            $division.val('');
        });
    });

    /* ---------- Helper ---------- */
    function showError($modal, msg) { $modal.find('.rpt-error').text(msg).show(); }
    function hideError($modal) { $modal.find('.rpt-error').hide().text(''); }

    function collectParams($modal) {
        var id = $modal.data('report-id');
        var p = {};
        var $range = $modal.find('.rpt-range');
        if ($range.length) {
            var dp = $range.data('daterangepicker');
            p.tanggal_mulai = dp.startDate.format(FMT_API);
            p.tanggal_selesai = dp.endDate.format(FMT_API);
        }
        var outlet = $('#outlet_' + id).val();
        var kasir = $('#kasir_' + id).val();
        var promo = $('#promotion_' + id).val();
        var division = $('#division_' + id).val();
        if (division) { p.division_id = division; }
        if (outlet) { p.outlet_id = outlet; }
        if (kasir) { p.kasir_id = kasir; }
        if (promo) { p.promotion_id = promo; }
        return p;
    }

    function validate($modal) {
        var $range = $modal.find('.rpt-range');
        if (!$range.length) { return ''; }
        var dp = $range.data('daterangepicker');
        if (dp.endDate.isBefore(dp.startDate)) {
            return 'Tanggal mulai tidak boleh setelah tanggal selesai.';
        }
        var max = parseInt($modal.data('max-days'), 10);
        if (max) {
            var days = dp.endDate.clone().startOf('day').diff(dp.startDate.clone().startOf('day'), 'days') + 1;
            if (days > max) {
                return 'Rentang tanggal terlalu panjang (' + days + ' hari). Maksimal ' + max + ' hari per laporan.';
            }
        }
        return '';
    }

    function buildUrl(base, params) {
        var q = $.param(params);
        return q ? base + (base.indexOf('?') > -1 ? '&' : '?') + q : base;
    }

    /* ---------- Preview laporan (unduh dari dalam preview) ---------- */
    $(document).on('click', '.rpt-xls', function () {
        var $modal = $(this).closest('.rpt-modal');
        hideError($modal);
        var invalid = validate($modal);
        if (invalid) { showError($modal, invalid); return; }
        window.ReportPreview.open(buildUrl($(this).data('url'), collectParams($modal)), $(this).data('title'));
    });

    /* ---------- Preview PDF (hanya muncul jika LAPORAN_SHOW_PDF=true) ---------- */
    $(document).on('click', '.rpt-pdf', function () {
        var $modal = $(this).closest('.rpt-modal');
        hideError($modal);
        var invalid = validate($modal);
        if (invalid) { showError($modal, invalid); return; }
        window.ReportPreview.open(buildUrl($(this).data('url'), collectParams($modal)));
    });
});
</script>