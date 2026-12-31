@extends('invoice._base')

{{-- Dibuat di view anak: isi section dijalankan sebelum layout. --}}
@php
    $money = fn ($n) => ($n < 0 ? '-' : '').number_format(abs($n), 0, ',', '.').',-';
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $date = $doc['date']->copy()->locale('id')->translatedFormat('j F Y');
@endphp

@section('style')
    .head td { padding-bottom: 3mm; }
    .brand { font-size: 16pt; font-weight: bold; }
    .company { font-size: 11pt; }
    .title { font-size: 24pt; font-weight: bold; color: #2f5496; line-height: 1.1; }
    .rule { border-top: 2px solid #000; margin: 0 0 3mm; }
    .grid { margin-top: 5mm; }
    .grid th { background: #1f3864; color: #fff; padding: 2mm; text-transform: uppercase; vertical-align: middle; }
    .grid td { border: 1px solid #bfbfbf; padding: 2.2mm 2mm; }
    .grid th { border: 1px solid #bfbfbf; }
    .grid .sum td { border-left: 0; border-right: 0; padding: 1.5mm 2mm; text-align: right; }
    .grid .sum td:last-child { border: 1px solid #bfbfbf; }
@endsection

@section('body')
    @php
        $co = config('nota.arjuna');
        $hasDiscount = $doc['items']->sum('discount') > 0;
        $span = $hasDiscount ? 5 : 4;
    @endphp
    <table class="head">
        <tr>
            <td><div class="brand">{{ $co['brand'] }}</div><div class="company">{{ $co['company'] }}</div></td>
            <td class="right">
                <div class="title">INVOICE</div>
                @foreach ($co['address'] as $line)<div>{{ $line }}</div>@endforeach
                <div>Phone: {{ $co['phone'] }}</div>
            </td>
        </tr>
    </table>
    <div class="rule"></div>

    <table>
        <tr>
            <td style="width:58%">
                <b>BILLED TO:</b>
                <div>Customer : {{ $doc['customer'] }}</div>
                <div>Address : {{ $doc['address'] ?: '-' }}</div>
                <div>Phone : {{ $doc['phone'] ?: '-' }}</div>
            </td>
            <td>
                <div>Invoice #: <b>{{ $doc['code'] }}</b></div>
                <div>Invoice Date: <b>{{ $date }}</b></div>
            </td>
        </tr>
    </table>

    <table class="grid center">
        <thead><tr><th>Sales Person</th><th>P.O. Number</th><th>Requisitioner</th><th>Shipped Via</th><th>Terms</th></tr></thead>
        <tbody><tr><td>{{ $doc['sales'] ?: '-' }}</td><td>-</td><td>{{ $doc['customer'] }}</td><td>{{ $doc['shipped'] ?: '-' }}</td><td>{{ $doc['terms'] ?: '-' }}</td></tr></tbody>
    </table>

    <table class="grid">
        <thead><tr><th style="width:8%">No</th><th>Description</th><th style="width:14%">Qty</th><th style="width:17%">Price</th>@if ($hasDiscount)<th style="width:15%">Diskon</th>@endif<th style="width:19%">Amount</th></tr></thead>
        <tbody>
            @foreach ($doc['items'] as $item)
                <tr>
                    <td class="center">{{ $loop->iteration }}</td>
                    <td>{{ $item['name'] }}</td>
                    <td class="center">{{ $qty($item['qty']) }} {{ $item['unit'] }}</td>
                    <td class="right">{{ $money($item['price']) }}</td>
                    @if ($hasDiscount)<td class="right">{{ $item['discount'] > 0 ? $money(-$item['discount']) : '-' }}</td>@endif
                    <td class="right">{{ $money($item['amount']) }}</td>
                </tr>
            @endforeach
            <tr class="sum"><td colspan="{{ $span }}">SUB TOTAL</td><td>{{ $money($doc['subtotal']) }}</td></tr>
            @foreach ($doc['rows'] as $label => $value)
                <tr class="sum"><td colspan="{{ $span }}">{{ $label }}</td><td>{{ $money($value) }}</td></tr>
            @endforeach
            <tr class="sum"><td colspan="{{ $span }}"><b>TOTAL</b></td><td><b>{{ $money($doc['total']) }}</b></td></tr>
            @if ($doc['remaining'] > 0 || ($doc['show_paid'] ?? false))
                <tr class="sum"><td colspan="{{ $span }}">TERBAYAR</td><td>{{ $money($doc['paid']) }}</td></tr>
                <tr class="sum"><td colspan="{{ $span }}"><b>SISA</b></td><td><b>{{ $money($doc['remaining']) }}</b></td></tr>
            @endif
        </tbody>
    </table>

    <div class="rule" style="margin-top:3mm"></div>
    <table class="keep">
        <tr>
            <td style="width:65%">
                <b style="font-size:11pt">PAYMENT INFORMATION :</b>
                <div style="margin:3mm 0 0 5mm">
                    <b>Pembayaran dapat melalui transfer</b>
                    @foreach ($co['banks'] as $bank)
                        <div>{{ $bank['bank'] }}</div><div>No. Rek {{ $bank['number'] }}</div><div>A.N {{ $bank['holder'] }}</div>
                    @endforeach
                </div>
            </td>
            <td>
                <div class="sign">
                    Best Regards,
                    <img src="{{ asset($co['qr']) }}" alt="Tanda tangan">
                    <div>{{ $co['signer'] }}</div><div>{{ $co['signer_title'] }}</div>
                </div>
            </td>
        </tr>
    </table>
@endsection