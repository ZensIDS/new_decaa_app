<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Outlet;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class DivisionController extends Controller
{
    public function store(Request $request, Outlet $outlet)
    {
        $outlet->divisions()->create($this->validated($request, $outlet->id) + ['is_active' => true]);

        return redirect()->route('outlet.edit', $outlet->id)->with('toast_success', 'Divisi ditambahkan.');
    }

    public function update(Request $request, Division $division)
    {
        $data = $this->validated($request, $division->outlet_id, $division->id);
        $data['is_active'] = $request->boolean('is_active');

        $division->update($data);

        return redirect()->route('outlet.edit', $division->outlet_id)->with('toast_success', 'Divisi diperbarui.');
    }

    public function destroy(Division $division)
    {
        // Soft delete: riwayat penjualan tetap menunjuk ke divisi ini.
        $division->delete();

        return redirect()->route('outlet.edit', $division->outlet_id)->with('toast_success', 'Divisi dihapus.');
    }

    /** Nama input diawali "division_" agar tidak bentrok dengan form edit outlet di halaman yang sama. */
    private function validated(Request $request, int $outletId, ?int $ignoreId = null): array
    {
        $data = $request->validate([
            'division_name' => [
                'required', 'string', 'max:100',
                Rule::unique('divisions', 'name')
                    ->where('outlet_id', $outletId)
                    ->whereNull('deleted_at')
                    ->ignore($ignoreId),
            ],
            'division_code' => ['nullable', 'string', 'max:20'],
        ], [
            'division_name.required' => 'Nama divisi wajib diisi.',
            'division_name.unique' => 'Nama divisi sudah ada di outlet ini.',
        ]);

        return ['name' => $data['division_name'], 'code' => $data['division_code'] ?? null];
    }
}