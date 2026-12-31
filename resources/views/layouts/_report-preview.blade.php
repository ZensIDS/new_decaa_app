{{-- Preview laporan (Excel/PDF) di layar; unduh hanya jika diminta. --}}
<style>
    #rp-overlay{display:none;position:fixed;inset:0;z-index:20000;background:rgba(0,0,0,.6);padding:12px}
    #rp-box{display:flex;flex-direction:column;height:100%;background:#fff;color:#222;border-radius:6px;overflow:hidden}
    #rp-head{display:flex;flex-wrap:wrap;align-items:center;gap:8px;padding:8px 12px;border-bottom:1px solid #ddd}
    #rp-title{flex:1;min-width:140px;font-weight:600;word-break:break-word}
    #rp-tabs{padding:6px 12px 0}
    #rp-body{flex:1;overflow:auto;-webkit-overflow-scrolling:touch;background:#f4f4f4}
    #rp-body table{border-collapse:collapse;background:#fff;font-size:12px}
    #rp-body td{border:1px solid #ddd;padding:3px 6px;white-space:pre-wrap;vertical-align:top}
    #rp-body td.n{text-align:right;white-space:nowrap}
    #rp-body iframe{width:100%;height:100%;border:0}
    .rp-msg{padding:24px;text-align:center}
</style>
<div id="rp-overlay" role="dialog" aria-modal="true" aria-labelledby="rp-title">
    <div id="rp-box">
        <div id="rp-head">
            <span id="rp-title"></span>
            <a id="rp-open" class="btn btn-default btn-sm" target="_blank">Buka di tab baru</a>
            <a id="rp-download" class="btn btn-primary btn-sm"><i class="fa fa-download"></i> Unduh</a>
            <button type="button" id="rp-close" class="btn btn-default btn-sm">Tutup</button>
        </div>
        <div id="rp-tabs"></div>
        <div id="rp-body"></div>
    </div>
</div>
<script src="https://cdnjs.cloudflare.com/ajax/libs/xlsx/0.18.5/xlsx.full.min.js"></script>
<script>
(function () {
    var MAX_ROWS = 1000;
    var blobUrl = null, request = 0;
    var el = function (id) { return document.getElementById(id); };

    function message(text) {
        el('rp-body').innerHTML = '';
        var d = document.createElement('div');
        d.className = 'rp-msg';
        d.textContent = text;
        el('rp-body').appendChild(d);
    }

    function reset() {
        if (blobUrl) { URL.revokeObjectURL(blobUrl); blobUrl = null; }
        el('rp-tabs').innerHTML = '';
        el('rp-download').style.display = 'none';
        el('rp-open').style.display = 'none';
    }

    function close() {
        request++;
        reset();
        el('rp-body').innerHTML = '';
        el('rp-overlay').style.display = 'none';
    }

    function fileName(cd) {
        var m = /filename\*=UTF-8''([^;]+)/i.exec(cd);
        if (m) { try { return decodeURIComponent(m[1]); } catch (e) {} }
        m = /filename="?([^";]+)"?/i.exec(cd);
        return m ? m[1] : null;
    }

    // File Excel tidak menyimpan hasil rumus TOTAL, jadi dihitung di sini.
    function cellText(ws, cell) {
        if (!cell) { return ''; }
        var m = cell.f && /^SUBTOTAL\(109,([A-Z]+\d+:[A-Z]+\d+)\)$/i.exec(cell.f);
        if (m) {
            var r = XLSX.utils.decode_range(m[1]), sum = 0;
            for (var i = r.s.r; i <= r.e.r; i++) {
                var c = ws[XLSX.utils.encode_cell({ r: i, c: r.s.c })];
                if (c && c.t === 'n') { sum += c.v; }
            }
            cell.t = 'n';
            return cell.z ? XLSX.SSF.format(cell.z, sum) : String(sum);
        }
        if (cell.t === 'z') { return ''; }
        return cell.w !== undefined ? cell.w : String(cell.v === undefined ? '' : cell.v);
    }

    function renderSheet(ws) {
        var body = el('rp-body');
        body.innerHTML = '';
        body.scrollTop = 0;
        if (!ws['!ref']) { message('Tidak ada data.'); return; }

        var range = XLSX.utils.decode_range(ws['!ref']);
        var last = Math.min(range.e.r, MAX_ROWS - 1);
        var spans = {}, skip = {};
        (ws['!merges'] || []).forEach(function (m) {
            spans[m.s.r + ':' + m.s.c] = m;
            for (var r = m.s.r; r <= m.e.r; r++) {
                for (var c = m.s.c; c <= m.e.c; c++) {
                    if (r !== m.s.r || c !== m.s.c) { skip[r + ':' + c] = true; }
                }
            }
        });

        var table = document.createElement('table');
        function addRow(r) {
            var tr = table.insertRow();
            for (var c = 0; c <= range.e.c; c++) {
                if (skip[r + ':' + c]) { continue; }
                var td = tr.insertCell();
                var cell = ws[XLSX.utils.encode_cell({ r: r, c: c })];
                td.textContent = cellText(ws, cell);
                if (cell && cell.t === 'n') { td.className = 'n'; }
                var m = spans[r + ':' + c];
                if (m) {
                    td.colSpan = m.e.c - m.s.c + 1;
                    td.rowSpan = m.e.r - m.s.r + 1;
                }
            }
        }
        for (var r = 0; r <= last; r++) { addRow(r); }
        // Baris paling bawah (TOTAL) tetap ditampilkan walau data dipotong.
        if (range.e.r > last) { addRow(range.e.r); }
        body.appendChild(table);

        if (range.e.r > last) {
            var note = document.createElement('div');
            note.className = 'rp-msg';
            note.textContent = 'Preview menampilkan ' + MAX_ROWS + ' baris pertama dan baris terakhir. Unduh file untuk melihat semuanya.';
            body.appendChild(note);
        }
    }

    function renderWorkbook(buffer) {
        var wb = XLSX.read(new Uint8Array(buffer), { type: 'array', cellNF: true, sheetStubs: true });
        if (wb.SheetNames.length > 1) {
            wb.SheetNames.forEach(function (name) {
                var b = document.createElement('button');
                b.type = 'button';
                b.className = 'btn btn-default btn-xs';
                b.textContent = name;
                b.onclick = function () { renderSheet(wb.Sheets[name]); };
                el('rp-tabs').appendChild(b);
            });
        }
        renderSheet(wb.Sheets[wb.SheetNames[0]]);
    }

    function open(url, title) {
        var current = ++request;
        reset();
        el('rp-title').textContent = title || 'Preview Laporan';
        el('rp-overlay').style.display = 'block';
        message('Laporan sedang dibuat, mohon tunggu...');

        fetch(url, { credentials: 'same-origin', headers: { 'X-Requested-With': 'XMLHttpRequest' } })
            .then(function (res) {
                if (!res.ok) { throw { status: res.status }; }
                var cd = res.headers.get('Content-Disposition') || '';
                var type = res.headers.get('Content-Type') || '';
                var isPdf = type.indexOf('application/pdf') > -1;
                if (!cd && !isPdf) { throw { status: 500 }; }
                return res.blob().then(function (blob) {
                    if (current !== request) { return; }
                    var name = fileName(cd) || (isPdf ? 'laporan.pdf' : 'laporan.xlsx');
                    blobUrl = URL.createObjectURL(blob);
                    el('rp-title').textContent = title || name;
                    el('rp-download').href = blobUrl;
                    el('rp-download').download = name;
                    el('rp-download').style.display = '';

                    if (isPdf) {
                        el('rp-open').href = blobUrl;
                        el('rp-open').style.display = '';
                        el('rp-body').innerHTML = '';
                        var frame = document.createElement('iframe');
                        frame.src = blobUrl;
                        el('rp-body').appendChild(frame);
                        return;
                    }
                    return blob.arrayBuffer().then(function (buffer) {
                        if (current !== request) { return; }
                        if (!window.XLSX) { message('Komponen preview gagal dimuat. File tetap bisa diunduh.'); return; }
                        try { renderWorkbook(buffer); }
                        catch (e) { message('File tidak bisa ditampilkan. Silakan unduh.'); }
                    });
                });
            })
            .catch(function (err) {
                if (current !== request) { return; }
                var s = err && err.status;
                message(s === 401 || s === 419 ? 'Sesi login berakhir. Muat ulang halaman lalu login kembali.'
                    : s === 403 ? 'Anda tidak memiliki akses ke laporan ini.'
                    : s === 404 ? 'Laporan tidak ditemukan.'
                    : 'Laporan gagal dibuat. Periksa filter atau coba lagi.');
            });
    }

    // Link/form yang menghasilkan file laporan (template impor tidak ikut).
    function isReport(url) {
        var path = new URL(url, window.location.href).pathname;
        if (/export-template/.test(path)) { return false; }
        return /\/laporan\/(?!outlet\/?$)./.test(path) || /\/export\/?$/.test(path);
    }

    window.ReportPreview = { open: open };
    el('rp-close').onclick = close;
    document.addEventListener('keydown', function (e) { if (e.key === 'Escape') { close(); } });

    document.addEventListener('click', function (e) {
        var a = e.target.closest ? e.target.closest('a[href]') : null;
        if (!a || a.closest('#rp-overlay') || a.getAttribute('href').charAt(0) === '#') { return; }
        if (e.ctrlKey || e.metaKey || e.shiftKey || !isReport(a.href)) { return; }
        e.preventDefault();
        open(a.href, a.getAttribute('title'));
    });

    document.addEventListener('submit', function (e) {
        var f = e.target;
        var action = f.getAttribute('action');
        if (e.defaultPrevented || f.method.toLowerCase() !== 'get' || !action || !isReport(action)) { return; }
        e.preventDefault();
        var url = new URL(action, window.location.href);
        new FormData(f).forEach(function (v, k) { url.searchParams.append(k, v); });
        open(url.href);
    });
})();
</script>