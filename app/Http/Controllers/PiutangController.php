<?php

namespace App\Http\Controllers;

use App\Models\Division;
use App\Models\Penjualan;
use App\Services\SalePaymentService;
use App\Support\OutletAccess;
use App\Support\PenjualanFilter;
use App\Models\User;
use Illuminate\Http\Request;
use RuntimeException;

class PiutangController extends Controller
{
    /** label => [umur minimum, umur maksimum] dalam hari */
    private const AGES = [
        '0-30' => [0, 30],
        '31-60' => [31, 60],
        '61-90' => [61, 90],
        '90+' => [91, null],
    ];

    public function index(Request $request)
    {
        $this->denyKasir($request);
        $user = $request->user();
        $bound = PenjualanFilter::isOutletBound($user);
        $outletId = $bound ? (int) $user->outlet_id : ($request->integer('outlet_id') ?: null);
        $divisionIds = $user->assignedDivisionIds();

        // Batas akses: outlet (role terikat) dan divisi (user yang dibatasi).
        $scope = Penjualan::query()
            ->where('payment_status', '!=', 'lunas')
            ->when($bound, fn ($q) => $q->where('outlet_id', $outletId))
            ->when($divisionIds !== null, fn ($q) => $q->whereIn('division_id', $divisionIds));

        $customers = User::whereIn('id', (clone $scope)->select('customer_id'))->orderBy('name')->get(['id', 'name']);

        $query = (clone $scope)
            ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
            ->when($request->integer('division_id'), fn ($q, $id) => $q->where('division_id', $id))
            ->when($request->integer('customer_id'), fn ($q, $id) => $q->where('customer_id', $id));

        $age = (string) $request->input('age');
        if (isset(self::AGES[$age])) {
            [$min, $max] = self::AGES[$age];
            $query->whereDate('created_at', '<=', today()->subDays($min));
            if ($max !== null) {
                $query->whereDate('created_at', '>=', today()->subDays($max));
            }
        }

        $total = (float) (clone $query)->selectRaw('COALESCE(SUM(grand_total - COALESCE(paid_amount, 0)), 0) as sisa')->value('sisa');

        return view('piutang.index', [
            'sales' => $query->with(['outlet', 'division', 'customer'])->oldest()->paginate(50)->withQueryString(),
            'total' => $total,
            'customers' => $customers,
            'outlets' => OutletAccess::outlets(),
            'divisions' => Division::with('outlet')
                ->when($outletId, fn ($q) => $q->where('outlet_id', $outletId))
                ->when($divisionIds !== null, fn ($q) => $q->whereIn('id', $divisionIds))
                ->orderBy('name')->get(),
            'ages' => array_keys(self::AGES),
            'bound' => $bound,
        ]);
    }

    public function store(Request $request, Penjualan $penjualan, SalePaymentService $payments)
    {
        $this->denyKasir($request);
        $user = $request->user();

        if (PenjualanFilter::isOutletBound($user)) {
            abort_unless((int) $penjualan->outlet_id === (int) $user->outlet_id, 403);
        }
        $divisionIds = $user->assignedDivisionIds();
        abort_if($divisionIds !== null && ! in_array($penjualan->division_id, $divisionIds), 403);

        $data = $request->validate([
            'paid_at' => 'required|date|before_or_equal:today|after_or_equal:'.$penjualan->created_at->toDateString(),
            'amount' => 'required|integer|min:1',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'reference' => 'nullable|string|max:255',
        ], [
            'paid_at.before_or_equal' => 'Tanggal bayar tidak boleh di masa depan.',
            'paid_at.after_or_equal' => 'Tanggal bayar tidak boleh sebelum tanggal nota.',
            'amount.min' => 'Nominal minimal Rp1.',
        ]);

        try {
            $payments->add($penjualan, $data, $user);
        } catch (RuntimeException $e) {
            return back()->withInput()->with('toast_error', $e->getMessage());
        }

        if (! \App\Support\MonthLock::allowsSale($penjualan->refresh())) {
            return redirect()->route('piutang.index')->with('toast_success', 'Pembayaran disimpan. Nota sudah lunas.');
        }

        return back()->with('toast_success', 'Pembayaran disimpan.');
    }

    /** Kasir wajib lunas dan kas-nya dihitung per sesi, jadi pelunasan bukan lewat kasir. */
    private function denyKasir(Request $request): void
    {
        abort_if($request->user()->role === 'kasir', 403);
    }
}