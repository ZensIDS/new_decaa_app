<?php

namespace App\Http\Controllers;

use App\Models\CashierDrawerEntry;
use App\Models\CashierSession;
use App\Models\CashierShift;
use App\Models\Outlet;
use App\Models\Penjualan;
use App\Support\MonthLock;
use App\Support\OutletAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Models\Activity;

class CashierSessionController extends Controller
{
    /** Transaksi sesi kasir yang masih buka, untuk cetak ulang. */
    public function sales(Request $request, Outlet $outlet)
    {
        $request->merge(['outlet_id' => $outlet->id]);
        OutletAccess::id($request);

        $session = CashierSession::query()
            ->where('outlet_id', $outlet->id)
            ->where('cashier_id', $request->user()->getAuthIdentifier())
            ->where('status', 'open')
            ->first();

        if (! $session) {
            return response()->json([]);
        }

        return response()->json($session->sales()->with('customer')->latest('id')->get()->map(fn ($sale) => [
            'id' => $sale->id,
            'code' => $sale->code,
            'time' => $sale->created_at->format('H:i'),
            'customer' => $sale->customer?->name ?? 'Umum',
            'total' => (float) $sale->grand_total,
            'nota_type' => $sale->nota_type,
            'print' => route('penjualan.print', $sale->id),
        ]));
    }

    public function open(Request $request, Outlet $outlet)
    {
        $request->merge(['outlet_id' => $outlet->id]);
        OutletAccess::id($request);
        $request->merge([
            'opening_cashier_name' => trim((string) $request->input('opening_cashier_name')),
        ]);

        $data = $request->validate([
            'opening_cash' => ['required', 'numeric', 'min:0'],
            'opening_note' => ['nullable', 'string', 'max:1000'],
            'opening_cashier_name' => ['required', 'string', 'max:150'],
        ]);

        if (CashierSession::query()
            ->where('outlet_id', $outlet->id)
            ->where('cashier_id', $request->user()->getAuthIdentifier())
            ->where('status', 'open')
            ->exists()) {
            return redirect()->route('outlet.show', $outlet)
                ->with('toast_error', 'Kasir untuk user ini sudah terbuka.');
        }

        DB::transaction(function () use ($request, $outlet, $data): void {
            $session = CashierSession::create([
                'outlet_id' => $outlet->id,
                'cashier_id' => $request->user()->getAuthIdentifier(),
                'status' => 'open',
                'opening_cash' => $data['opening_cash'],
                'opening_note' => $data['opening_note'] ?? null,
                'opened_at' => now(),
            ]);

            CashierShift::create([
                'cashier_session_id' => $session->id,
                'created_by' => $request->user()->getAuthIdentifier(),
                'name' => trim($data['opening_cashier_name']),
                'started_at' => now(),
            ]);
        });

        return redirect()->route('outlet.show', $outlet)
            ->with('toast_success', 'Kasir berhasil dibuka. Periksa cash drawer sebelum mulai menjual.');
    }

    public function changeShift(Request $request, CashierSession $cashierSession)
    {
        $this->ensureOperationAccess($cashierSession);
        abort_unless($cashierSession->status === 'open', 422, 'Sesi kasir sudah ditutup.');
        $request->merge(['name' => trim((string) $request->input('name'))]);

        $data = $request->validate([
            'name' => ['required', 'string', 'max:150'],
        ]);

        DB::transaction(function () use ($request, $cashierSession, $data): void {
            $session = CashierSession::query()->lockForUpdate()->findOrFail($cashierSession->id);
            abort_unless($session->status === 'open', 422, 'Sesi kasir sudah ditutup.');

            $now = now();
            CashierShift::query()
                ->where('cashier_session_id', $session->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => $now]);

            CashierShift::create([
                'cashier_session_id' => $session->id,
                'created_by' => $request->user()->getAuthIdentifier(),
                'name' => trim($data['name']),
                'started_at' => $now,
            ]);
        });

        return redirect()->route('outlet.show', $cashierSession->outlet_id)
            ->with('toast_success', 'Shift berhasil diganti tanpa logout dari akun kassa.');
    }

    public function entry(Request $request, CashierSession $cashierSession)
    {
        $this->ensureOperationAccess($cashierSession);
        abort_unless($cashierSession->status === 'open', 422, 'Sesi kasir sudah ditutup.');

        $data = $request->validate([
            'type' => ['required', 'in:bon,check'],
            'amount' => ['required', 'numeric', 'min:0'],
            'note' => ['required', 'string', 'max:1000'],
        ]);

        $summary = $cashierSession->summary();
        $isCheck = $data['type'] === 'check';

        CashierDrawerEntry::create([
            'cashier_session_id' => $cashierSession->id,
            'outlet_id' => $cashierSession->outlet_id,
            'cashier_id' => $request->user()->getAuthIdentifier(),
            'type' => $data['type'],
            'amount' => $data['amount'],
            'expected_cash' => $isCheck ? $summary['expected_cash'] : null,
            'difference' => $isCheck ? ((float) $data['amount'] - $summary['expected_cash']) : null,
            'note' => $data['note'],
            'recorded_at' => now(),
        ]);

        return redirect()->route('outlet.show', $cashierSession->outlet_id)
            ->with('toast_success', $isCheck ? 'Cek cash drawer berhasil dicatat.' : 'BON / uang keluar berhasil dicatat.');
    }

    public function close(Request $request, CashierSession $cashierSession)
    {
        $this->ensureOperationAccess($cashierSession);
        abort_unless($cashierSession->status === 'open', 422, 'Sesi kasir sudah ditutup.');

        $data = $request->validate([
            'closing_cash' => ['required', 'numeric', 'min:0'],
            'carry_over_cash' => ['required', 'numeric', 'min:0'],
            'closing_note' => ['nullable', 'string', 'max:1000'],
        ]);

        if ((float) $data['carry_over_cash'] > (float) $data['closing_cash']) {
            return redirect()->back()
                ->withInput()
                ->with('toast_error', 'Saldo yang disisakan untuk besok tidak boleh lebih besar dari uang fisik saat tutup.');
        }

        $closingCash = (float) $data['closing_cash'];

        DB::transaction(function () use ($cashierSession, $data, $closingCash) {
            $cashierSession = CashierSession::query()->lockForUpdate()->findOrFail($cashierSession->id);
            abort_unless($cashierSession->status === 'open', 422, 'Sesi kasir sudah ditutup.');
            $summary = $cashierSession->summary();
            CashierShift::query()
                ->where('cashier_session_id', $cashierSession->id)
                ->whereNull('ended_at')
                ->update(['ended_at' => now()]);
            $cashierSession->update([
                'status' => 'closed',
                'closing_cash' => $closingCash,
                'expected_cash' => $summary['expected_cash'],
                'cash_sales' => $summary['cash_sales'],
                'cash_in' => $summary['cash_in'],
                'cash_out' => $summary['cash_out'],
                'cash_removed' => $closingCash - (float) $data['carry_over_cash'],
                'carry_over_cash' => $data['carry_over_cash'],
                'discrepancy' => $closingCash - $summary['expected_cash'],
                'closing_note' => $data['closing_note'] ?? null,
                'closed_at' => now(),
            ]);
        });

        return redirect()->route('penjualan.index')
            ->with('toast_success', 'Kasir ditutup. Ringkasan cash drawer tersimpan di history kasir.');
    }

    public function history(Request $request)
    {
        $outletId = OutletAccess::id($request, false);
        $query = CashierSession::with([
            'outlet', 'cashier', 'shifts', 'drawerEntries',
        ])
            ->orderByDesc('opened_at');
        if ($outletId) {
            $query->where('outlet_id', $outletId);
        }

        // User ber-divisi: hanya sesi milik sendiri / kasir divisinya, dan yang tidak
        // memuat nota divisi lain (total dan cash drawer dihitung per sesi utuh).
        $divisionIds = $request->user()->assignedDivisionIds();
        if ($divisionIds !== null) {
            $query->whereNotExists(function ($sale) use ($divisionIds) {
                $sale->select(DB::raw(1))->from('penjualans')
                    ->whereColumn('penjualans.cashier_session_id', 'cashier_sessions.id')
                    ->whereNull('penjualans.deleted_at')
                    ->where(fn ($q) => $q->whereNull('penjualans.division_id')
                        ->orWhereNotIn('penjualans.division_id', $divisionIds));
            })->where(function ($scope) use ($divisionIds, $request) {
                $scope->where('cashier_sessions.cashier_id', $request->user()->id)
                    ->orWhereExists(function ($pivot) use ($divisionIds) {
                        $pivot->select(DB::raw(1))->from('division_user')
                            ->whereColumn('division_user.user_id', 'cashier_sessions.cashier_id')
                            ->whereIn('division_user.division_id', $divisionIds);
                    });
            });
        }

        $sessions = MonthLock::restrict($query, 'opened_at')->get();

        $sessionIds = $sessions->pluck('id');

        // Jumlah transaksi & total penjualan (semua metode bayar) per sesi dan per
        // nama kasir (shift), dihitung dalam satu query.
        $saleRows = Penjualan::query()
            ->whereIn('cashier_session_id', $sessionIds->all() ?: [0])
            ->where('status', 'paid')
            ->selectRaw('cashier_session_id, cashier_shift_id, COUNT(*) as sale_count, SUM(COALESCE(grand_total, total, 0)) as sale_total')
            ->groupBy('cashier_session_id', 'cashier_shift_id')
            ->get();
        $sessionSales = $saleRows->groupBy('cashier_session_id')->map(fn ($rows) => [
            'count' => (int) $rows->sum('sale_count'),
            'total' => (float) $rows->sum('sale_total'),
        ]);
        $shiftSales = $saleRows->whereNotNull('cashier_shift_id')
            ->keyBy('cashier_shift_id')
            ->map(fn ($row) => [
                'count' => (int) $row->sale_count,
                'total' => (float) $row->sale_total,
            ]);

        $entryIds = $sessions->flatMap(fn (CashierSession $session) => $session->drawerEntries->pluck('id'));
        $activities = Activity::query()
            ->where('log_name', 'Cashier')
            ->with('causer')
            ->when($outletId, function ($activityQuery) use ($sessionIds, $entryIds) {
                $activityQuery->where(function ($query) use ($sessionIds, $entryIds) {
                    $query->where(function ($subjectQuery) use ($sessionIds) {
                        $subjectQuery->where('subject_type', CashierSession::class)
                            ->whereIn('subject_id', $sessionIds->all() ?: [0]);
                    })->orWhere(function ($subjectQuery) use ($entryIds) {
                        $subjectQuery->where('subject_type', CashierDrawerEntry::class)
                            ->whereIn('subject_id', $entryIds->all() ?: [0]);
                    });
                });
            })
            ->latest()
            ->limit(100)
            ->get();

        return view('cashier.history', compact('sessions', 'activities', 'sessionSales', 'shiftSales'));
    }

    private function ensureOperationAccess(CashierSession $cashierSession): void
    {
        $user = auth()->user();
        if (\App\Support\PenjualanFilter::isOutletBound($user)) {
            abort_unless((int) $cashierSession->cashier_id === (int) $user->getAuthIdentifier(), 403);
            abort_unless((int) $cashierSession->outlet_id === (int) $user->outlet_id, 403);
        }
    }
}