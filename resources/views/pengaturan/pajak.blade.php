@extends('layouts.master')

@section('title', 'Pengaturan Pajak')

@section('container')
<section class="content-header"><h1>Pengaturan Pajak</h1></section>
<section class="content">
    <div class="box box-primary">
        <form action="{{ route('pengaturan.pajak.update') }}" method="POST">
            @csrf
            @method('PUT')
            <div class="box-body">
                <div class="form-group" style="max-width:240px">
                    <label for="ppn_rate">Tarif PPN (%)</label>
                    <input type="number" step="0.01" min="0" max="100" class="form-control" name="ppn_rate" id="ppn_rate" value="{{ old('ppn_rate', $ppnRate) }}" required>
                    @error('ppn_rate') <span class="help-block text-danger">{{ $message }}</span> @enderror
                </div>
                <p class="help-block">Hanya berlaku untuk penjualan baru. Nota lama tetap memakai tarif saat disimpan.</p>
            </div>
            <div class="box-footer"><button type="submit" class="btn btn-primary">Simpan</button></div>
        </form>
    </div>
</section>
@endsection