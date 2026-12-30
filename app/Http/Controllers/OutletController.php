<?php

namespace App\Http\Controllers;

use App\Http\Requests\OutletRequest;
use App\Models\AppSetting;
use App\Models\CashierSession;
use App\Services\SaleTaxCalculator;
use App\Models\Kas;
use App\Models\Outlet;
use App\Support\OutletAccess;
use App\Support\SaleDivision;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class OutletController extends Controller
{
    public function getKas($outlet_id)
    {
        $kas = Kas::where('outlet_id', $outlet_id)->get();

        return response()->json($kas);
    }

    public function index()
    {
        return view('outlets.index', [
            'outlets' => Outlet::get(),
        ]);
    }

    public function create()
    {
        return view('outlets.create', []);
    }

    public function store(OutletRequest $request)
    {
        $data = $request->validated();
        $data['jenis_outlet'] = 'toko';

        // Handle file upload
        if ($request->hasFile('logo')) {
            // Get the uploaded file
            $file = $request->file('logo');

            // Generate a unique file name
            $fileName = time().'.'.$file->getClientOriginalExtension();

            // Store the file
            $file->storeAs('public/logos', $fileName);

            // Add the file path to the data array
            $data['logo'] = 'storage/logos/'.$fileName;
        }

        Outlet::create($data);

        return redirect(route('outlet.index'))->with('toast_success', 'Berhasil Menyimpan Data!');
    }

    public function show(Request $request, Outlet $outlet)
    {
        $request->merge(['outlet_id' => $outlet->id]);
        OutletAccess::id($request);
        if ($request->user()->role !== 'kasir') {
            return redirect()->route('penjualan.create', ['outlet_id' => $outlet->id]);
        }
        $cashierSession = CashierSession::with([
            'drawerEntries' => fn ($query) => $query->latest('recorded_at'),
            'cashier', 'activeShifts',
        ])
            ->where('outlet_id', $outlet->id)
            ->where('cashier_id', $request->user()->getAuthIdentifier())
            ->where('status', 'open')
            ->latest('opened_at')
            ->first();
        $lastClosedSession = CashierSession::query()
            ->where('outlet_id', $outlet->id)
            ->where('cashier_id', $request->user()->getAuthIdentifier())
            ->where('status', 'closed')
            ->latest('closed_at')
            ->first();

        return view('outlets.show', [
            'posTax' => [
                'ppnRate' => AppSetting::ppnRate(),
                'pph22Min' => SaleTaxCalculator::PPH22_MIN_DPP,
            ],
            'divisions' => $request->user()->allowedDivisions($outlet->id),
            'currentDivision' => SaleDivision::current($request->user(), $outlet->id),
            'outlet' => $outlet,
            'cashierSession' => $cashierSession,
            'cashierSummary' => $cashierSession?->summary(),
            'suggestedOpeningCash' => $lastClosedSession?->carry_over_cash ?? 1000000,
        ]);
    }

    public function selectDivision(Request $request, Outlet $outlet)
    {
        $request->merge(['outlet_id' => $outlet->id]);
        OutletAccess::id($request);

        $id = (int) $request->input('division_id');
        abort_unless($request->user()->allowedDivisions($outlet->id)->contains('id', $id), 403, 'Divisi tidak diizinkan.');
        session([SaleDivision::sessionKey($outlet->id) => $id]);

        return redirect()->route('outlet.show', $outlet->id);
    }

    public function edit(Outlet $outlet)
    {
        return view('outlets.edit', [
            'outlet' => $outlet,
        ]);
    }

    public function update(OutletRequest $request, Outlet $outlet)
    {
        $data = $request->validated();
        $data['jenis_outlet'] = 'toko';
        if ($request->hasFile('logo')) {
            // Delete the old image file
            if ($outlet->logo) {
                Storage::delete(str_replace('storage', 'public', $outlet->logo));
            }
            // Store the new image file
            $file = $request->file('logo');
            $fileName = time().'.'.$file->getClientOriginalExtension();
            $file->storeAs('public/logos', $fileName);
            $data['logo'] = 'storage/logos/'.$fileName;
        }
        $outlet->update($data);

        return redirect(route('outlet.index'))->with('toast_success', 'Berhasil Menyimpan Data!');
    }

    public function destroy(Outlet $outlet)
    {
        // Tahap 4C.0: outlet yang masih menyimpan stok tidak boleh dihapus (stok akan yatim).
        $stock = (int) \App\Models\OwnerStock::where('owner_id', $outlet->id)->sum('qty');
        if ($stock > 0) {
            return redirect(route('outlet.index'))->with(
                'toast_error',
                "Outlet \"{$outlet->name}\" masih memiliki stok sebanyak {$stock}. Kosongkan/pindahkan stok terlebih dahulu."
            );
        }

        // Delete the image file
        if ($outlet->logo) {
            Storage::delete(str_replace('storage', 'public', $outlet->logo));
        }

        $outlet->delete();

        return redirect(route('outlet.index'))->with('toast_success', 'Berhasil Menghapus Data!');
    }
}