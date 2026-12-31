<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use Illuminate\Http\Request;

class TaxSettingController extends Controller
{
    public function edit(Request $request)
    {
        abort_unless($request->user()->canApprovePoAndTax(), 403);

        return view('pengaturan.pajak', ['ppnRate' => AppSetting::ppnRate()]);
    }

    public function update(Request $request)
    {
        abort_unless($request->user()->canApprovePoAndTax(), 403);
        $data = $request->validate(['ppn_rate' => 'required|numeric|min:0|max:100']);

        AppSetting::updateOrCreate(['key' => AppSetting::PPN_RATE], ['value' => $data['ppn_rate']]);

        return redirect()->route('pengaturan.pajak')->with('toast_success', 'Tarif PPN disimpan.');
    }
}