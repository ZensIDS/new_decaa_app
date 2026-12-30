<div class="form-group">
    <label for="pph_type">Jenis PPh</label>
    <select class="form-control" name="pph_type" id="pph_type">
        @foreach (\App\Models\Category::PPH_LABELS as $key => $label)
            <option value="{{ $key }}" {{ old('pph_type', $selected) === $key ? 'selected' : '' }}>{{ $label }}</option>
        @endforeach
    </select>
    <p class="help-block">Berlaku untuk semua barang di kategori ini.</p>
    @error('pph_type')
        <div class="invalid-feedback text-danger">{{ $message }}</div>
    @enderror
</div>