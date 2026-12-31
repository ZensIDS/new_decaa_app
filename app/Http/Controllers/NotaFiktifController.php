<?php

namespace App\Http\Controllers;

use App\Models\AppSetting;
use App\Models\Category;
use App\Models\NotaFiktif;
use App\Models\NotaFiktifItem;
use App\Models\Outlet;
use App\Models\PaymentMethod;
use App\Models\Product;
use App\Models\User;
use App\Services\SaleTaxCalculator;
use App\Support\NotaPreview;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Nota Fiktif — superadmin & manager.
 * Hanya menulis ke tabel nota_fiktifs & nota_fiktif_items. Tidak menyentuh stok, penjualan,
 * kas, cashier session, maupun laporan apa pun.
 */
class NotaFiktifController extends Controller
{
    public function __construct()
    {
        // Lapis kedua selain middleware di routes/web.php.
        $this->middleware(function ($request, $next) {
            abort_unless(auth()->check() && auth()->user()->canUseNotaFiktif(), 403, 'Menu ini khusus superadmin dan manager.');

            return $next($request);
        });
    }

    public function index(Request $request)
    {
        $q = trim((string) $request->query('q', ''));

        $notas = NotaFiktif::query()
            ->withCount('items')
            ->when($q !== '', function ($query) use ($q) {
                $query->where(function ($w) use ($q) {
                    $w->where('code', 'like', "%{$q}%")
                        ->orWhere('customer_nama', 'like', "%{$q}%")
                        ->orWhere('outlet_nama', 'like', "%{$q}%");
                });
            })
            ->when($request->filled('dari'), fn ($query) => $query->whereDate('tanggal', '>=', $request->query('dari')))
            ->when($request->filled('sampai'), fn ($query) => $query->whereDate('tanggal', '<=', $request->query('sampai')))
            ->orderByDesc('tanggal')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('nota-fiktif.index', compact('notas', 'q'));
    }

    public function create()
    {
        return view('nota-fiktif.create', $this->formData(new NotaFiktif([
            'tanggal' => now(),
            'kasir_nama' => auth()->user()->name,
            'metode_bayar' => 'Tunai',
            'footer' => "Terima Kasih Atas Kunjungan Anda",
        ])));
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        [$header, $items] = $this->calculate($data);

        $nota = DB::transaction(function () use ($header, $items) {
            $nota = NotaFiktif::create($header + ['created_by' => auth()->id()]);
            $nota->items()->createMany($items);

            return $nota;
        });

        return redirect()->route('nota-fiktif.show', $nota)->with('toast_success', 'Nota fiktif tersimpan.');
    }

    public function show(NotaFiktif $notaFiktif)
    {
        $notaFiktif->load('items');

        return $this->notaView($notaFiktif);
    }

    /** Validasi dan hitungan sama dengan simpan, tetapi tidak menulis apa pun. */
    public function preview(Request $request)
    {
        // nota_id diisi saat edit, agar nomornya sendiri tidak dianggap dobel.
        $data = $this->validated($request, $request->integer('nota_id') ?: null);
        [$header, $items] = $this->calculate($data);

        $nota = new NotaFiktif($header);
        $nota->setRelation('items', collect($items)->map(fn ($item) => new NotaFiktifItem($item)));

        return NotaPreview::response($this->notaView($nota)->render());
    }

    private function notaView(NotaFiktif $nota)
    {
        if (in_array($nota->nota_type, ['arjuna', 'decaa'], true)) {
            return view('invoice.'.$nota->nota_type, [
                'doc' => \App\Support\InvoiceData::fromFiktif($nota),
                'back' => route('nota-fiktif.index'),
            ]);
        }

        return view('nota-fiktif.print', ['nota' => $nota]);
    }

    public function edit(NotaFiktif $notaFiktif)
    {
        $notaFiktif->load('items');

        return view('nota-fiktif.edit', $this->formData($notaFiktif));
    }

    public function update(Request $request, NotaFiktif $notaFiktif)
    {
        $data = $this->validated($request, $notaFiktif->id);

        [$header, $items] = $this->calculate($data);

        DB::transaction(function () use ($header, $items, $notaFiktif) {
            $notaFiktif->update($header);
            $notaFiktif->items()->delete();
            $notaFiktif->items()->createMany($items);
        });

        return redirect()->route('nota-fiktif.show', $notaFiktif)->with('toast_success', 'Nota fiktif diperbarui.');
    }

    public function destroy(NotaFiktif $notaFiktif)
    {
        $notaFiktif->delete(); // soft delete, hanya mempengaruhi arsip nota fiktif

        return redirect()->route('nota-fiktif.index')->with('toast_success', 'Nota fiktif dihapus.');
    }

    /** Pencarian barang untuk form (hanya BACA tabel produk). */
    public function products(Request $request)
    {
        $words = preg_split('/\s+/', trim((string) $request->query('q', '')), -1, PREG_SPLIT_NO_EMPTY);

        if (! $words) {
            return response()->json([]);
        }

        $rows = Product::query()
            ->where(function ($query) use ($words) {
                foreach ($words as $word) {
                    $query->where(function ($w) use ($word) {
                        $w->where('name', 'like', "%{$word}%")->orWhere('code', 'like', "%{$word}%");
                    });
                }
            })
            ->orderBy('name')
            ->limit(20)
            ->with('category')
            ->get(['id', 'code', 'name', 'satuan', 'harga_jual', 'category_id']);

        return response()->json($rows->map(fn ($p) => [
            'id' => $p->id,
            'code' => $p->code,
            'name' => $p->name,
            'satuan' => $p->satuan,
            'harga' => (float) ($p->harga_jual ?? 0),
            'pph_type' => $p->category?->pph_type ?? Category::PPH_NONE,
        ])->values());
    }

    private function formData(NotaFiktif $nota): array
    {
        return [
            'nota' => $nota,
            'ppnRate' => AppSetting::ppnRate(),
            'pph22Min' => SaleTaxCalculator::PPH22_MIN_DPP,
            'outlets' => Outlet::orderBy('name')->get(['id', 'name', 'alamat', 'footer']),
            'customers' => User::where('role', 'customer')->orderBy('name')->limit(1000)->get(['name', 'alamat', 'no_telp']),
            'payments' => PaymentMethod::orderBy('name')->pluck('name'),
        ];
    }

    private function validated(Request $request, ?int $ignoreId = null): array
    {
        return $request->validate([
            'nota_type' => ['required', 'in:'.implode(',', array_keys(\App\Services\NotaNumberService::TYPES))],
            'customer_alamat' => ['nullable', 'string', 'max:500'],
            'customer_telp' => ['nullable', 'string', 'max:50'],
            'sales_person' => ['nullable', 'string', 'max:100'],
            'shipped_via' => ['nullable', 'string', 'max:100'],
            'code' => ['required', 'string', 'max:60', 'unique:nota_fiktifs,code' . ($ignoreId ? ",{$ignoreId}" : '')],
            'tanggal' => ['required', 'date'],
            'outlet_nama' => ['required', 'string', 'max:255'],
            'outlet_alamat' => ['nullable', 'string', 'max:1000'],
            'customer_nama' => ['nullable', 'string', 'max:255'],
            'kasir_nama' => ['nullable', 'string', 'max:255'],
            'metode_bayar' => ['nullable', 'string', 'max:255'],
            'use_discount' => ['nullable', 'boolean'],
            'use_tax' => ['nullable', 'boolean'],
            'use_pph' => ['nullable', 'boolean'],
            'force_pph22' => ['nullable', 'boolean'],
            'discount_type' => ['nullable', 'in:nominal,percentage'],
            'discount_value' => ['nullable', 'numeric', 'min:0'],
            'due_date' => ['nullable', 'date'],
            'bayar' => ['nullable', 'numeric', 'min:0'],
            'catatan' => ['nullable', 'string', 'max:2000'],
            'footer' => ['nullable', 'string', 'max:2000'],
            'items' => ['required', 'array', 'min:1'],
            'items.*.product_id' => ['nullable', 'integer'],
            'items.*.nama' => ['required', 'string', 'max:255'],
            'items.*.satuan' => ['nullable', 'string', 'max:40'],
            'items.*.qty' => ['required', 'numeric', 'gt:0'],
            'items.*.harga' => ['required', 'numeric', 'min:0'],
            'items.*.discount_type' => ['nullable', 'in:nominal,percentage'],
            'items.*.discount_value' => ['nullable', 'numeric', 'min:0'],
            'items.*.pph_type' => ['nullable', 'in:'.implode(',', array_keys(Category::PPH_RATES))],
        ], [
            'code.required' => 'Nomor nota wajib diisi.',
            'items.required' => 'Minimal pilih 1 barang.',
            'items.min' => 'Minimal pilih 1 barang.',
            'items.*.nama.required' => 'Nama barang wajib diisi.',
            'items.*.qty.gt' => 'Qty harus lebih dari 0.',
        ]);
    }

    /**
     * Hitung di server dengan rumus yang sama seperti penjualan.
     *
     * @return array [header, items]
     */
    private function calculate(array $data): array
    {
        $useDiscount = ! empty($data['use_discount']);
        $useTax = ! empty($data['use_tax']);
        $usePph = ! empty($data['use_pph']);
        $rows = array_values($data['items']);

        // PPh barang dari master mengikuti kategorinya; barang manual memakai pilihan di form.
        $pphByProduct = Product::withTrashed()->with('category')
            ->whereIn('id', array_filter(array_column($rows, 'product_id')))
            ->get()
            ->mapWithKeys(fn ($p) => [$p->id => $p->category?->pph_type ?? Category::PPH_NONE]);

        $lines = [];
        foreach ($rows as $row) {
            $lines[] = [
                'amount' => (int) round((float) $row['qty'] * (float) $row['harga']),
                'pph_type' => ! empty($row['product_id'])
                    ? ($pphByProduct[$row['product_id']] ?? Category::PPH_NONE)
                    : ($row['pph_type'] ?? Category::PPH_NONE),
                'discount_type' => $useDiscount ? ($row['discount_type'] ?? null) : null,
                'discount_value' => $useDiscount ? (float) ($row['discount_value'] ?? 0) : 0,
            ];
        }

        $tax = app(SaleTaxCalculator::class)->calculate($lines, [
            'discount_type' => $useDiscount ? ($data['discount_type'] ?? null) : null,
            'discount_value' => $useDiscount ? (float) ($data['discount_value'] ?? 0) : 0,
            'use_tax' => $useTax,
            'use_pph' => $usePph,
            'ppn_rate' => AppSetting::ppnRate(),
            'force_pph22' => ! empty($data['force_pph22']),
        ]);

        $items = [];
        foreach ($rows as $i => $row) {
            $items[] = [
                'product_id' => $row['product_id'] ?? null,
                'nama' => $row['nama'],
                'satuan' => $row['satuan'] ?? null,
                'qty' => (float) $row['qty'],
                'harga' => (float) $row['harga'],
                'subtotal' => $lines[$i]['amount'],
                'discount_type' => $lines[$i]['discount_type'],
                'discount_value' => $lines[$i]['discount_value'],
                'item_discount' => $tax['lines'][$i]['item_discount'],
                'pph_type' => $lines[$i]['pph_type'],
            ];
        }

        $total = $tax['grand_total'];
        $paid = (float) ($data['bayar'] ?? 0);

        $header = [
            'code' => trim($data['code']),
            'nota_type' => $data['nota_type'],
            'sales_person' => $data['sales_person'] ?? null,
            'shipped_via' => $data['shipped_via'] ?? null,
            'customer_alamat' => $data['customer_alamat'] ?? null,
            'customer_telp' => $data['customer_telp'] ?? null,
            'tanggal' => $data['tanggal'],
            'outlet_nama' => $data['outlet_nama'],
            'outlet_alamat' => $data['outlet_alamat'] ?? null,
            'customer_nama' => $data['customer_nama'] ?? null,
            'kasir_nama' => $data['kasir_nama'] ?? null,
            'metode_bayar' => $data['metode_bayar'] ?? null,
            'subtotal' => array_sum(array_column($lines, 'amount')),
            'use_discount' => $useDiscount,
            'use_tax' => $useTax,
            'use_pph' => $usePph,
            'force_pph22' => ! empty($data['force_pph22']),
            'discount_type' => $useDiscount ? ($data['discount_type'] ?? null) : null,
            'discount_value' => $useDiscount ? (float) ($data['discount_value'] ?? 0) : 0,
            'item_discount_total' => $tax['item_discount_total'],
            'diskon' => $tax['nota_discount_total'],
            'ppn_rate' => $tax['ppn_rate'],
            'ppn' => $tax['ppn_amount'],
            'pph22_amount' => $tax['pph22_amount'],
            'pph23_amount' => $tax['pph23_amount'],
            'total' => $total,
            'bayar' => $paid,
            'kembali' => max(0, $paid - $total),
            'due_date' => $paid < $total ? ($data['due_date'] ?? null) : null,
            'catatan' => $data['catatan'] ?? null,
            'footer' => $data['footer'] ?? null,
        ];

        return [$header, $items];
    }
}