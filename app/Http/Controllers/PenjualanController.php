<?php

namespace App\Http\Controllers;

use App\Http\Requests\PenjualanRequest;
use App\Models\Kas;
use App\Models\Outlet;
use App\Models\Penjualan;
use App\Models\OutletPrice;
use App\Models\OwnerStock;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\LatestHpp;
use App\Services\PriceCalculator;
use App\Models\Stock;
use App\Models\Voucher;
use App\Models\AppSetting;
use App\Services\CashierSaleService;
use App\Services\SaleTaxCalculator;
use App\Exports\PenjualanRekapExport;
use App\Services\OutletLaporanService;
use App\Services\SaleDeletionService;
use App\Support\OutletAccess;
use App\Support\PenjualanFilter;
use App\Support\SaleDivision;
use Maatwebsite\Excel\Facades\Excel;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use RuntimeException;

class PenjualanController extends Controller
{
    /** Outlet harus sesuai, dan user ber-divisi hanya boleh mengakses nota divisinya. */
    protected function authorizeSale(Penjualan $penjualan): void
    {
        \App\Support\DivisionScope::authorizeSale($penjualan);
    }

    public function getItems($penjualan_id)
    {
        $penjualan = Penjualan::find($penjualan_id);
        if ($penjualan) {
            $this->authorizeSale($penjualan);
            $items = $penjualan->items;

            return response()->json($items);
        } else {
            return response()->json([], 404);
        }
    }

    public function marketplace()
    {
        return view('penjualan.marketplace', [
            'penjualan' => \App\Support\MonthLock::restrictSales(\App\Support\DivisionScope::restrict(Penjualan::has('transaction')->whereNull('outlet_id')))->orderBy('created_at', 'desc')->get(),
        ]);
    }

    /**
     * Halaman hanya mengirim kerangka + pilihan filter. Data tabel & kartu ringkasan
     * diambil lewat AJAX (data() & summary()) memakai PenjualanFilter yang sama.
     */
    public function index(Request $request)
    {
        $filter = PenjualanFilter::fromRequest($request);

        return view('penjualan.index', [
            'filter'  => $filter,
            'options' => $filter->options($request->user()),
            'presets' => PenjualanFilter::presetsFor($request->user()),
            'bound'   => PenjualanFilter::isOutletBound($request->user()),
            'dateLocked' => $filter->dateLocked,
        ]);
    }

    /** Server-side DataTables: hanya satu halaman data yang dimuat. */
    public function data(Request $request)
    {
        $filter = PenjualanFilter::fromRequest($request);

        $draw = (int) $request->input('draw');
        $start = max((int) $request->input('start', 0), 0);
        $length = (int) $request->input('length', 25);
        $length = $length > 0 ? min($length, 100) : 25;

        $grandSql = 'COALESCE(penjualans.grand_total, penjualans.total - COALESCE(penjualans.discount, 0), 0)';
        $methodSql = "COALESCE(payment_methods.name, penjualans.payment_method_name, 'Tunai')";

        // kolom tabel => [ekspresi urut, tabel join yang dibutuhkan]
        $sortable = [
            1 => ['penjualans.created_at', null],
            2 => ['penjualans.code', null],
            3 => ['users.name', 'users'],
            4 => ["COALESCE(cashier_shifts.name, shift_users.name)", 'cashier_shifts'],
            6 => [$methodSql, 'payment_methods'],
            7 => [$grandSql, null],
        ];
        $orderCol = (int) $request->input('order.0.column', 1);
        $orderDir = strtolower((string) $request->input('order.0.dir', 'desc')) === 'asc' ? 'asc' : 'desc';
        [$orderExpr, $joinTable] = $sortable[$orderCol] ?? $sortable[1];

        $base = $filter->query();
        $recordsFiltered = (clone $base)->count();

        // Join hanya bila dipakai untuk mengurutkan, supaya query tetap ringan.
        switch ($joinTable) {
            case 'users': // kolom Customer
                $base->leftJoin('users', 'users.id', '=', 'penjualans.customer_id');
                break;
            case 'cashier_shifts':
                $base->leftJoin('cashier_shifts', 'cashier_shifts.id', '=', 'penjualans.cashier_shift_id')
                    ->leftJoin('users as shift_users', fn ($join) => $join->on('shift_users.id', '=', 'penjualans.kasir_id')->where('shift_users.role', '!=', 'kasir'));
                break;
            case 'payment_methods':
                $base->leftJoin('payment_methods', 'payment_methods.id', '=', 'penjualans.payment_method_id');
                break;
        }

        $pageIds = $base
            ->orderByRaw($orderExpr.' '.$orderDir)
            ->orderBy('penjualans.id', 'desc')
            ->offset($start)
            ->limit($length)
            ->pluck('penjualans.id')
            ->all();

        // Relasi hanya dimuat untuk baris di halaman ini.
        $rows = Penjualan::query()
            ->with(['customer', 'cashierShift', 'kasir', 'paymentMethod'])
            ->withCount(['items'])
            ->whereIn('id', $pageIds)
            ->get()
            ->sortBy(fn ($p) => array_search($p->id, $pageIds))
            ->values();

        // Tombol Hapus: superadmin langsung, admin -> permintaan hapus (modal alasan oleh
        // layouts/_deletion-guard). Role operasional tidak melihat tombol (server juga menolak, 4C.0).
        $me = auth()->user();
        $canDelete = (bool) ($me && ($me->canDeleteDirectly() || $me->mustRequestDeletion()));

        $data = $rows->map(function (Penjualan $p) use ($canDelete) {
            $grand = $p->grand_total ?? ((float) $p->total - (float) $p->discount);

            $aksi = '<a class="btn btn-xs btn-info" href="'.e(route('penjualan.show', $p->id)).'"><i class="fa fa-eye"></i> Show</a> '
                .'<a class="btn btn-xs btn-warning" href="'.e(route('penjualan.print', $p->id)).'"><i class="fa fa-print"></i> Re-Print</a>';
            if ($canDelete) {
                $aksi .= ' <form action="'.e(route('penjualan.destroy', $p->id)).'" method="post" style="display:inline;" data-delete-label="penjualan '.e($p->code).'">'
                    .csrf_field().method_field('delete')
                    .'<button type="submit" class="btn btn-xs btn-danger"><i class="fa fa-trash"></i> Hapus</button>'
                    .'</form>';
            }

            return [
                'id'          => $p->id,
                'tanggal'     => $p->created_at?->format('d/m/Y H:i') ?? '-',
                'code'        => $p->code,
                'customer'    => $p->customer?->name ?? 'Umum',
                'shift'       => $p->shift_name ?? '-',
                'item_count'  => (int) $p->items_count,
                'metode'      => $p->paymentMethod?->name ?? $p->payment_method_name ?? 'Tunai',
                'grand'       => (float) $grand,
                'bayar'       => $p->payment_status ?? 'lunas',
                'aksi_html'   => $aksi,
            ];
        });

        return response()->json([
            'draw'            => $draw,
            'recordsTotal'    => $recordsFiltered, // total & terfilter sama: hindari COUNT penuh tiap draw
            'recordsFiltered' => $recordsFiltered,
            'data'            => $data->values(),
        ]);
    }

    /** Kartu ringkasan: angka dari filter yang sama dengan tabel. */
    public function summary(Request $request)
    {
        $filter = PenjualanFilter::fromRequest($request);

        return response()->json($filter->summary() + ['periode' => $filter->periodLabel()]);
    }

    /** Detail item satu nota (dibuka saat baris di-expand). */
    public function detail(Penjualan $penjualan)
    {
        $this->authorizeSale($penjualan);

        $penjualan->load([
            // withTrashed: produk yang sudah di-soft-delete tetap tampil di riwayat penjualan
            'items.product' => fn ($q) => $q->withTrashed(),
            'cashierShift', 'kasir', 'customer', 'paymentMethod', 'refundPenjualans',
        ]);

        return response()->json([
            'html' => view('penjualan._detail', ['penjualan' => $penjualan])->render(),
        ]);
    }

    /**
     * Download Rekap (Excel) memakai filter aktif: sheet Ringkasan + sheet Transaksi.
     */
    public function rekap(Request $request, OutletLaporanService $laporan)
    {
        $filter = PenjualanFilter::fromRequest($request);

        $count = (clone $filter->query())->count();
        abort_if(
            $count > PenjualanRekapExport::MAX_ROWS,
            422,
            "Data terlalu banyak untuk satu unduhan ({$count} nota, maksimal ".PenjualanRekapExport::MAX_ROWS.'). Persempit rentang tanggal.'
        );

        @ini_set('memory_limit', '1024M');
        @set_time_limit(300);

        // Bon & setoran memakai definisi yang sama dengan Laporan Penjualan Outlet
        // (periode + outlet + kasir; tidak mengikuti filter metode/status/pencarian).
        $export = new PenjualanRekapExport(
            $filter,
            $laporan->bonTotal($filter->start, $filter->end, $filter->outletId, $filter->kasirId),
            $laporan->setoranTotal($filter->start, $filter->end, $filter->outletId, $filter->kasirId),
        );

        return Excel::download($export, $export->fileName());
    }

    public function create(Request $request)
    {
        $user = $request->user();

        // Tampilan kasir (buka/tutup kasir) hanya untuk role kasir.
        if ($user->role === 'kasir') {
            abort_unless($user->outlet_id, 422, 'User belum memiliki outlet.');

            return redirect()->route('outlet.show', $user->outlet_id);
        }

        $outlets = OutletAccess::outlets();
        if (! $user->seesAllDivisions() && $user->outlet_id) {
            $outlets = $outlets->where('id', $user->outlet_id)->values();
        }

        return view('penjualan.create', [
            'outlets' => $outlets,
            'divisions' => $outlets->mapWithKeys(fn ($o) => [
                $o->id => $user->allowedDivisions($o->id)->map(fn ($d) => ['id' => $d->id, 'name' => $d->name])->values(),
            ]),
            'customers' => User::where('role', 'customer')->orderBy('name')->get(['id', 'name']),
            'methods' => PaymentMethod::orderBy('name')->get(['id', 'name']),
            'ppnRate' => AppSetting::ppnRate(),
            'pph22Min' => SaleTaxCalculator::PPH22_MIN_DPP,
        ]);
    }

    /** Cari barang berstok di outlet untuk form penjualan biasa. */
    public function products(Request $request, PriceCalculator $calculator, LatestHpp $latestHpp)
    {
        $outletId = $this->plainOutletId($request);
        $term = trim((string) $request->input('q'));

        $stocks = OwnerStock::where('owner_id', $outletId)->where('qty', '>', 0)
            ->where(fn ($q) => $q->whereNull('expired_at')->orWhereDate('expired_at', '>=', today()))
            ->selectRaw('product_id, SUM(qty) AS total')->groupBy('product_id')
            ->pluck('total', 'product_id');

        $products = Product::whereIn('id', $stocks->keys())
            ->where(fn ($q) => $q->where('name', 'like', "%{$term}%")->orWhere('code', 'like', "%{$term}%"))
            ->with('category:id,pph_type')->orderBy('name')->limit(20)->get();
        $rules = OutletPrice::where('outlet_id', $outletId)->currentlyActive()->get()->keyBy('product_id');
        $hpp = $latestHpp->forProducts($outletId, $products->pluck('id'));

        return response()->json($products->map(fn ($p) => [
            'id' => $p->id,
            'name' => $p->name,
            'code' => $p->code,
            'stock' => (int) $stocks[$p->id],
            'pph_type' => $p->category?->pph_type ?? 'none',
            'price' => $calculator->calculateItem($hpp[$p->id] ?? 0.0, $rules->get($p->id), $p)['price'],
        ])->values());
    }

    private function plainOutletId(Request $request): int
    {
        $user = $request->user();
        $outletId = OutletAccess::id($request);
        abort_if(! $user->seesAllDivisions() && $user->outlet_id && (int) $user->outlet_id !== $outletId, 403);

        return $outletId;
    }

    private function storePlain(Request $request, CashierSaleService $sales)
    {
        $data = $request->validate([
            'tanggal' => 'nullable|date|before_or_equal:today',
            'division_id' => 'nullable|integer',
            'customer_id' => 'nullable|exists:users,id',
            'paid_amount' => 'nullable|numeric|min:0',
            'nota_type' => 'nullable|in:'.implode(',', array_keys(\App\Services\NotaNumberService::TYPES)),
            'sales_person' => 'nullable|string|max:100',
            'shipped_via' => 'nullable|string|max:100',
            'due_date' => 'nullable|date',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'payment_reference' => 'nullable|string|max:255',
            'items' => 'required|array|min:1',
            'items.*.product_id' => 'required|integer|exists:products,id',
            'items.*.qty' => 'required|integer|min:1',
            'items.*.discount_type' => 'nullable|in:nominal,percentage',
            'items.*.discount_value' => 'nullable|numeric|min:0',
            'use_discount' => 'nullable|boolean',
            'discount_type' => 'nullable|required_with:discount_value|in:nominal,percentage',
            'discount_value' => 'nullable|numeric|min:0',
            'use_tax' => 'nullable|boolean',
            'use_pph' => 'nullable|boolean',
            'force_pph22' => 'nullable|boolean',
        ], ['items.required' => 'Tambahkan minimal satu barang.']);

        $user = $request->user();
        $data['outlet_id'] = $this->plainOutletId($request);
        $data['paid_amount'] = $data['paid_amount'] ?? 0;

        $allowed = $user->allowedDivisions($data['outlet_id']);
        $division = $allowed->firstWhere('id', (int) ($data['division_id'] ?? 0));
        if (! $division && SaleDivision::isRequired($user, $data['outlet_id'])) {
            return $this->saleError($request, 'Pilih divisi penjualan terlebih dahulu.');
        }
        $data['division_id'] = $division?->id;

        if ($request->attributes->get('preview')) {
            return $this->renderPreview($user, $data, $sales);
        }

        try {
            $order = $sales->checkout($user, $data);
        } catch (RuntimeException $e) {
            return $this->saleError($request, $e->getMessage());
        }

        return redirect()->route('penjualan.show', $order->id)->with('toast_success', 'Penjualan tersimpan.');
    }

    /** Validasi dan hitungan sama persis dengan simpan, tetapi tidak ada yang disimpan. */
    public function preview(Request $request, CashierSaleService $sales)
    {
        $request->attributes->set('preview', true);

        return $this->store($request, $sales);
    }

    /** Jalankan checkout di dalam transaksi, render notanya, lalu rollback. */
    private function renderPreview($user, array $data, CashierSaleService $sales)
    {
        DB::beginTransaction();
        try {
            $order = $sales->checkout($user, $data);
            // Harus dirender sebelum rollback, selagi datanya masih ada.
            $html = $this->notaView($order)->render();
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        } finally {
            DB::rollBack();
        }

        return \App\Support\NotaPreview::response($html);
    }

    private function saleError(Request $request, string $message)
    {
        return $request->expectsJson()
            ? response()->json(['message' => $message], 422)
            : back()->withInput()->with('toast_error', $message);
    }

    public function store(Request $request, CashierSaleService $sales)
    {
        if ($request->user()->role !== 'kasir') {
            return $this->storePlain($request, $sales);
        }

        // Total, subtotal, diskon, promo, dan kembalian dihitung server dari keranjang
        // (CashierSaleService), jadi tidak diterima dari client. customer_id boleh kosong
        // (pelanggan Umum).
        $data = $request->validate([
            'outlet_id' => 'nullable|integer|exists:outlets,id',
            'customer_id' => 'nullable|exists:users,id',
            'salesman_id' => 'nullable',
            'sales_person' => 'nullable|string|max:100',
            'shipped_via' => 'nullable|string|max:100',
            'nota_type' => 'nullable|in:'.implode(',', array_keys(\App\Services\NotaNumberService::TYPES)),
            'paid_amount' => 'required|numeric|min:0',
            'payment_method_id' => 'nullable|integer|exists:payment_methods,id',
            'payment_method_name' => 'nullable|string|max:255',
            'payment_reference' => 'nullable|string|max:255',
            'voucher_codes' => 'nullable|array',
            'voucher_codes.*' => 'string|max:100',
            'promotion_codes' => 'nullable|array',
            'promotion_codes.*' => 'string|max:100',
            'use_discount' => 'nullable|boolean',
            'discount_type' => 'nullable|required_with:discount_value|in:nominal,percentage',
            'discount_value' => 'nullable|numeric|min:0',
            'item_discounts' => 'nullable|array',
            'item_discounts.*.product_id' => 'required|integer',
            'item_discounts.*.discount_type' => 'required|in:nominal,percentage',
            'item_discounts.*.discount_value' => 'required|numeric|min:0',
            'use_tax' => 'nullable|boolean',
            'use_pph' => 'nullable|boolean',
            'force_pph22' => 'nullable|boolean',
        ]);

        // Kasir / staff outlet hanya boleh bertransaksi di outletnya sendiri.
        $data['outlet_id'] = OutletAccess::id($request);

        // Divisi ditentukan server dari pilihan di kasir, bukan dari input client.
        $division = SaleDivision::current($request->user(), $data['outlet_id']);
        if (! $division && SaleDivision::isRequired($request->user(), $data['outlet_id'])) {
            return response()->json(['message' => 'Pilih divisi penjualan terlebih dahulu.'], 422);
        }
        $data['division_id'] = $division?->id;

        if ($request->attributes->get('preview')) {
            return $this->renderPreview($request->user(), $data, $sales);
        }

        try {
            $order = $sales->checkout($request->user(), $data);
        } catch (RuntimeException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Pesanan berhasil dibuat.',
            'redirect' => route('outlet.show', $order->outlet_id),
            'print' => route('penjualan.print', [$order]),
            'order' => $order,
        ], 201);
    }

    public function show(Penjualan $penjualan)
    {
        $this->authorizeSale($penjualan);

        // dd($penjualan->load(['kasir', 'customer', 'items.product'])->toArray());
        // $pdf = PDF::loadView('penjualan.penjualan_pdf', ['penjualan' => $penjualan]);

        // return $pdf->download('penjualan_'.$penjualan->id.'.pdf');
        return view('penjualan.show', [
            'penjualan' => $penjualan,
        ]);
    }

    public function print(Penjualan $penjualan)
    {
        $this->authorizeSale($penjualan);

        // Kasir tidak bisa mengakses nota dari sesi yang sudah ditutup.
        abort_if(
            auth()->user()->role === 'kasir'
                && $penjualan->cashier_session_id
                && $penjualan->cashierSession?->status !== 'open',
            403,
            'Sesi kasir transaksi ini sudah ditutup.'
        );

        $penjualan->asOfPayment(request()->integer('pembayaran') ?: null);

        return $this->notaView($penjualan);
    }

    private function notaView(Penjualan $penjualan)
    {
        if (in_array($penjualan->nota_type, ['arjuna', 'decaa'], true)) {
            return view('invoice.'.$penjualan->nota_type, [
                'doc' => \App\Support\InvoiceData::fromSale($penjualan),
                'back' => auth()->user()->role === 'kasir'
                    ? route('outlet.show', $penjualan->outlet_id)
                    : route('penjualan.show', $penjualan->id),
            ]);
        }

        return view('penjualan.print', [
            'penjualan' => $penjualan,
        ]);
    }

    /** Ganti jenis nota: semua role selain kasir, wajib alasan. */
    public function changeNota(Request $request, Penjualan $penjualan, \App\Services\NotaNumberService $notaNumbers)
    {
        abort_if($request->user()->role === 'kasir', 403);
        $this->authorizeSale($penjualan);

        $data = $request->validate([
            'nota_type' => 'required|in:'.implode(',', array_keys(\App\Services\NotaNumberService::TYPES)),
            'reason' => 'required|string|max:255',
            'sales_person' => 'nullable|string|max:100',
            'shipped_via' => 'nullable|string|max:100',
        ]);

        try {
            $sale = $notaNumbers->changeType($penjualan, $data['nota_type'], $data['reason'], $request->user()->id);
        } catch (RuntimeException $e) {
            return back()->with('toast_error', $e->getMessage());
        }
        $sale->update(\Illuminate\Support\Arr::only($data, ['sales_person', 'shipped_via']));

        return redirect()->route('penjualan.show', $sale->id)->with('toast_success', 'Jenis nota diganti. Nomor: '.$sale->code);
    }

    // public function edit(Penjualan $penjualan)
    // {
    //     return view('penjualan.edit', [
    //         'penjualan' => $penjualan,
    //     ]);
    // }

    // public function update(PenjualanRequest $request, Penjualan $penjualan)
    // {
    //     $data = $request->validated();

    //     $penjualan->update($data);

    //     return redirect(route('penjualan.index'))->with('toast_success', 'Berhasil Menyimpan Data!');
    // }

    /**
     * Hapus penjualan = soft delete + koreksi stok outlet + hitung ulang closing kasir
     * (Tahap 4C.0, K18/K19/K22). Hanya superadmin yang boleh menghapus langsung; admin lewat
     * permintaan hapus (deletion.guard) dan dieksekusi memakai method ini oleh superadmin.
     * Role operasional (kasir/staff-outlet/owner/admin-gudang) ditolak di server.
     */
    public function destroy(Penjualan $penjualan, SaleDeletionService $deletion)
    {
        abort_unless(auth()->user()?->canDeleteDirectly(), 403, 'Hapus penjualan hanya lewat persetujuan superadmin.');
        $this->authorizeSale($penjualan);

        try {
            $deletion->delete($penjualan, auth()->user());
        } catch (RuntimeException $e) {
            return redirect()->route('penjualan.index')->with('toast_error', $e->getMessage());
        }

        return redirect(route('penjualan.index'))
            ->with('toast_success', 'Penjualan dihapus, stok dikembalikan dan closing kasir dihitung ulang.');
    }
}