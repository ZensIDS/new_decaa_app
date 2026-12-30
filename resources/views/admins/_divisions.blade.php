{{-- Penetapan divisi: hanya superadmin. Kosong = user memilih divisi saat penjualan. --}}
<div class="form-group" id="division-group">
    <label>Divisi</label>
    @foreach ($outlets as $outlet)
        <div class="division-outlet" data-outlet="{{ $outlet->id }}" style="display:none;">
            @forelse ($outlet->divisions as $division)
                <label class="checkbox-inline" style="margin:0 15px 5px 0;">
                    <input type="checkbox" name="division_ids[]" value="{{ $division->id }}"
                        {{ in_array($division->id, array_map('intval', (array) $selectedDivisions), true) ? 'checked' : '' }}>
                    {{ $division->name }}{{ $division->is_active ? '' : ' (nonaktif)' }}
                </label>
            @empty
                <p class="text-muted">Outlet ini belum punya divisi.</p>
            @endforelse
        </div>
    @endforeach
    <p class="help-block">
        Pilih outlet dulu. Jika ada yang dicentang, user hanya bisa mengakses divisi tersebut.
        Jika kosong, user memilih divisi saat penjualan. Superadmin dan Admin selalu bebas.
    </p>
    @error('division_ids')
        <div class="invalid-feedback text-danger">{{ $message }}</div>
    @enderror
</div>

@section('page-script')
    <script>
        $(function () {
            var $outlet = $('select[name="outlet_id"]');
            var $role = $('select[name="role"]');

            function refreshDivisions() {
                var outletId = String($outlet.val() || '');
                $('.division-outlet').each(function () {
                    var active = String($(this).data('outlet')) === outletId;
                    $(this).toggle(active).find('input').prop('disabled', !active);
                });
                $('#division-group').toggle(['superadmin', 'admin'].indexOf($role.val()) === -1);
            }

            $outlet.add($role).on('change', refreshDivisions);
            refreshDivisions();
        });
    </script>
@endsection