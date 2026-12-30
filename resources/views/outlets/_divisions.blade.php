<div class="box box-success">
    <div class="box-header with-border">
        <h3 class="box-title">Divisi Outlet</h3>
    </div>
    <div class="box-body">
        @if ($errors->has('division_name') || $errors->has('division_code'))
            <div class="alert alert-danger">{{ $errors->first('division_name') ?: $errors->first('division_code') }}</div>
        @endif

        <form action="{{ route('division.store', $outlet->id) }}" method="POST" class="form-inline" style="margin-bottom:15px;">
            @csrf
            <input type="text" name="division_name" class="form-control" placeholder="Nama divisi" maxlength="100" required>
            <input type="text" name="division_code" class="form-control" placeholder="Kode (opsional)" maxlength="20">
            <button type="submit" class="btn btn-success"><i class="fa fa-plus"></i> Tambah Divisi</button>
        </form>

        <div class="table-responsive">
            <table class="table table-bordered table-striped">
                <thead>
                    <tr>
                        <th>Nama</th>
                        <th>Kode</th>
                        <th style="width:80px;">Aktif</th>
                        <th style="width:180px;">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @forelse ($outlet->divisions as $division)
                        <tr>
                            <td><input type="text" name="division_name" form="division-{{ $division->id }}" class="form-control" value="{{ $division->name }}" maxlength="100" required></td>
                            <td><input type="text" name="division_code" form="division-{{ $division->id }}" class="form-control" value="{{ $division->code }}" maxlength="20"></td>
                            <td class="text-center">
                                <input type="checkbox" name="is_active" value="1" form="division-{{ $division->id }}" {{ $division->is_active ? 'checked' : '' }}>
                            </td>
                            <td>
                                <form id="division-{{ $division->id }}" action="{{ route('division.update', $division->id) }}" method="POST" style="display:inline;">
                                    @csrf
                                    @method('PUT')
                                    <button type="submit" class="btn btn-xs btn-primary"><i class="fa fa-save"></i> Simpan</button>
                                </form>
                                <form action="{{ route('division.destroy', $division->id) }}" method="POST" style="display:inline;"
                                    data-delete-label="divisi {{ $division->name }}">
                                    @csrf
                                    @method('delete')
                                    <button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="4" class="text-center text-muted">Belum ada divisi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
</div>