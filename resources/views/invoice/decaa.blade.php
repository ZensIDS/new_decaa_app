@extends('invoice._base')

{{-- Dibuat di view anak: isi section dijalankan sebelum layout. --}}
@php
    $money = fn ($n) => ($n < 0 ? '-' : '').number_format(abs($n), 0, ',', '.').',-';
    $qty = fn ($n) => rtrim(rtrim(number_format((float) $n, 2, ',', '.'), '0'), ',');
    $date = $doc['date']->copy()->locale('id')->translatedFormat('j F Y');
@endphp

@section('style')
    .title { font-size: 26pt; font-weight: bold; line-height: 1.1; }
    .meta { font-size: 11pt; }
    .logo { width: 20mm; height: 20mm; }
    .rule { border-top: 2px solid #000; margin: 3mm 0; }
    .grid { margin-top: 7mm; }
    .grid th { background: #e7e6e6; padding: 3.5mm 2mm; }
    .grid td { border-bottom: 1px solid #d0cece; padding: 1.8mm 2mm; }
@endsection

@section('body')
    @php
        $co = config('nota.decaa');
        $hasDiscount = $doc['items']->sum('discount') > 0;
    @endphp
    <table>
        <tr>
            <td>
                <div class="title">INVOICE</div>
                <div class="meta">INVOICE# <b>{{ $doc['code'] }}</b></div>
                <div class="meta">DATE : <b>{{ $date }}</b></div>
            </td>
            <td class="right"><img class="logo" src="{{ asset($co['logo']) }}" alt="Logo"></td>
        </tr>
    </table>
    <div class="rule"></div>

    <table>
        <tr>
            <td style="width:53%; padding-right:4mm">
                <b>Billed to :</b>
                <div>{{ $doc['customer'] }}</div>
                @if ($doc['address'])<div>{{ $doc['address'] }}</div>@endif
                @if ($doc['phone'])<div>Phone: {{ $doc['phone'] }}</div>@endif
            </td>
            <td>
                <b>From :</b>
                <div>{{ $co['company'] }}</div>
                @foreach ($co['address'] as $line)<div>{{ $line }}</div>@endforeach
                <div>Phone: {{ $co['phone'] }}</div>
            </td>
        </tr>
    </table>

    <table class="grid">
        <thead><tr><th>DESCRIPTION</th><th style="width:16%">QUANTITY</th><th style="width:18%">PRICE</th>@if ($hasDiscount)<th style="width:15%">DISKON</th>@endif<th style="width:20%">AMOUNT</th></tr></thead>
        <tbody>
            @foreach ($doc['items'] as $item)
                <tr>
                    <td>{{ $item['name'] }}</td>
                    <td class="center">{{ $qty($item['qty']) }}</td>
                    <td class="right">{{ $money($item['price']) }}</td>
                    @if ($hasDiscount)<td class="right">{{ $item['discount'] > 0 ? $money(-$item['discount']) : '-' }}</td>@endif
                    <td class="right">{{ $money($item['amount']) }}</td>
                </tr>
            @endforeach
            @if ($doc['rows'])
                <tr><td></td><td></td>@if ($hasDiscount)<td></td>@endif<td class="right"><b>SUB TOTAL</b></td><td class="right">{{ $money($doc['subtotal']) }}</td></tr>
            @endif
            @foreach ($doc['rows'] as $label => $value)
                <tr><td></td><td></td>@if ($hasDiscount)<td></td>@endif<td class="right"><b>{{ $label }}</b></td><td class="right">{{ $money($value) }}</td></tr>
            @endforeach
            <tr><td></td><td></td>@if ($hasDiscount)<td></td>@endif<td class="right"><b>TOTAL</b></td><td class="right">{{ $money($doc['total']) }}</td></tr>
            @if ($doc['remaining'] > 0 || ($doc['show_paid'] ?? false))
                <tr><td></td><td></td>@if ($hasDiscount)<td></td>@endif<td class="right"><b>TERBAYAR</b></td><td class="right">{{ $money($doc['paid']) }}</td></tr>
                <tr><td></td><td></td>@if ($hasDiscount)<td></td>@endif<td class="right"><b>SISA</b></td><td class="right"><b>{{ $money($doc['remaining']) }}</b></td></tr>
            @endif
        </tbody>
    </table>

    <div class="keep">
        <p style="margin-top:9mm"><b>TERBILANG :</b> <i>{{ \App\Support\Terbilang::rupiah($doc['total']) }}</i></p>
        <b>Pembayaran dapat melalui transfer:</b><br>
        @foreach ($co['banks'] as $bank)
            <b>{{ $bank['bank'] }}<br>No Rek. {{ $bank['number'] }}<br>An. {{ $bank['holder'] }}</b><br><br>
        @endforeach
        <div class="sign">
            Best Regards,
            <img src="{{ asset($co['qr']) }}" alt="Tanda tangan">
            <div>{{ $co['signer'] }}</div><div>{{ $co['signer_title'] }}</div>
        </div>
    </div>
@endsection