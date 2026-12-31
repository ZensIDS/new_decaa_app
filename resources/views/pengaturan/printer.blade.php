@extends('layouts.master')

@section('title', 'Setting Printer')

@section('container')
    <section class="content-header">
        <h1>Setting Printer</h1>
    </section>
    <section class="content">
        <div class="box box-primary" style="max-width: 480px;">
            <div class="box-body">
                <p>Status: <b id="bt-status">Memeriksa...</b></p>
                <button type="button" class="btn btn-primary btn-block btn-lg" data-connect="serial">Hubungkan printer (Classic)</button>
                <button type="button" class="btn btn-default btn-block btn-lg" data-connect="ble">Hubungkan printer (LE)</button>
                <div class="form-group" style="margin-top: 12px;">
                    <label for="pos-paper">Kertas printer</label>
                    <select id="pos-paper" class="form-control">
                        <option value="58">58mm</option>
                        <option value="80">80mm</option>
                    </select>
                </div>
                <button type="button" id="bt-test" class="btn btn-success btn-block btn-lg">Tes Cetak</button>
                <p id="bt-message" role="status" style="margin-top: 10px;"></p>
                <p class="text-muted small">Pengaturan ini berlaku untuk perangkat ini saja.</p>
            </div>
        </div>
    </section>

    @vite('resources/js/printer-page.js')
@endsection