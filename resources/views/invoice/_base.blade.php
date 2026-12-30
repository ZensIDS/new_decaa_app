<!doctype html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Invoice {{ $doc['code'] }}</title>
    <style>
        @page { size: A4; margin: 15mm 18mm; }
        * { box-sizing: border-box; }
        html { -webkit-print-color-adjust: exact; print-color-adjust: exact; }
        body { margin: 0 auto; max-width: 174mm; font-family: 'Times New Roman', Times, serif; font-size: 10pt; color: #000; line-height: 1.35; }
        table { width: 100%; border-collapse: collapse; }
        td, th { vertical-align: top; }
        thead { display: table-header-group; }
        tr, .keep { break-inside: avoid; }
        .right { text-align: right; }
        .center { text-align: center; }
        .sign { width: 45mm; margin: 6mm 0 0 auto; font-size: 11pt; }
        .sign img { display: block; width: 24mm; height: 24mm; }
        .toolbar { margin: 10mm 0; text-align: center; font-family: Arial, sans-serif; }
        .toolbar a, .toolbar button { display: inline-block; margin: 0 4px; padding: 8px 18px; border: 1px solid #777; border-radius: 4px; background: #fff; color: #000; font: 14px Arial, sans-serif; text-decoration: none; cursor: pointer; }
        @media screen { body { padding: 10mm 4mm; } }
        @media print { .toolbar { display: none; } }
        @yield('style')
    </style>
</head>
<body>
    @yield('body')

    <div class="toolbar">
        <a href="{{ $back }}">Kembali</a>
        <button type="button" onclick="window.print()">Print A4</button>
    </div>

    @if (request('auto'))
        <script>
            window.addEventListener('afterprint', function () { window.location.href = @json($back); });
            window.addEventListener('load', function () { setTimeout(function () { window.print(); }, 150); });
        </script>
    @endif
</body>
</html>