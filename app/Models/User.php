<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;
    use SoftDeletes;

    /** Username tetap untuk customer bawaan "Customer Umum" (default penjualan). */
    public const DEFAULT_CUSTOMER_USERNAME = 'customer-umum';

    protected $fillable = [
        'name',
        'username',
        'role',
        'status',
        'email',
        'alamat',
        'no_telp',
        'password',
        'limit_discount',
        'outlet_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
        // Saldo customer hanya untuk superadmin: jangan pernah ikut ter-serialize
        // ke JSON (mis. daftar customer yang dimuat halaman kasir).
        'wallet',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
    ];

    public function cart()
    {
        return $this->belongsToMany(Product::class, 'user_cart')
            ->withPivot('qty', 'serial_number', 'stock_id', 'owner_stock_id', 'outlet_id')
            ->withTimestamps();
    }

    public function wishlist()
    {
        return $this->belongsToMany(Product::class, 'user_wishlist')
            ->withPivot('qty', 'name', 'customer_id', 'outlet_id', 'stock_id', 'owner_stock_id')
            ->withTimestamps();
    }

    // public function reviews()
    // {
    //     return $this->hasMany(Review::class);
    // }

    public function outlet()
    {
        return $this->belongsTo(Outlet::class);
    }

    /*
    |--------------------------------------------------------------------------
    | Divisi
    |--------------------------------------------------------------------------
    */

    public function divisions()
    {
        return $this->belongsToMany(Division::class, 'division_user')->orderBy('name');
    }

    /**
     * true = superadmin sudah menetapkan divisi untuk user ini, sehingga divisi lain tertutup.
     * Dicek langsung ke tabel pivot: kalau divisi yang ditetapkan dihapus/nonaktif,
     * user TIDAK boleh otomatis jadi bebas.
     */
    public function isDivisionRestricted(): bool
    {
        if ($this->seesAllDivisions()) {
            return false;
        }

        // Role wajib divisi selalu dibatasi: tanpa divisi = tidak melihat apa pun.
        return $this->hasRole(config('roles.division_required'))
            || \Illuminate\Support\Facades\DB::table('division_user')->where('user_id', $this->id)->exists();
    }

    /** ID divisi yang membatasi data penjualan user ini. null = tidak dibatasi. */
    public function assignedDivisionIds(): ?array
    {
        if (! $this->isDivisionRestricted()) {
            return null;
        }

        return \Illuminate\Support\Facades\DB::table('division_user')
            ->where('user_id', $this->id)->pluck('division_id')->all();
    }

    /** Divisi aktif yang boleh dipakai user ini (opsional dibatasi satu outlet). */
    public function allowedDivisions(?int $outletId = null)
    {
        // Role yang terikat outlet tidak boleh melihat divisi outlet lain.
        if (! $this->seesAllDivisions() && $this->outlet_id) {
            abort_if($outletId && $outletId !== (int) $this->outlet_id, 403, 'Anda tidak memiliki akses ke outlet tersebut.');
            $outletId = (int) $this->outlet_id;
        }

        $query = $this->isDivisionRestricted() ? $this->divisions() : Division::query()->orderBy('name');

        return $query->where('divisions.is_active', true)
            ->when($outletId, fn ($q) => $q->where('divisions.outlet_id', $outletId))
            ->get();
    }

    /** Saldo customer (catatan mutasi; hanya dikelola superadmin, tidak dipakai kasir). */
    public function wallet()
    {
        return $this->hasOne(CustomerWallet::class, 'customer_id');
    }

    public function walletEntries()
    {
        return $this->hasMany(CustomerWalletEntry::class, 'customer_id')
            ->orderBy('tanggal')
            ->orderBy('id');
    }

    /** Customer sungguhan (bukan Customer Umum) yang boleh punya catatan saldo. */
    public function canHaveWallet(): bool
    {
        return $this->role === 'customer' && ! $this->isDefaultCustomer();
    }

    /** Transaksi penjualan milik customer ini (penjualans.customer_id bertipe string). */
    public function penjualans()
    {
        return $this->hasMany(Penjualan::class, 'customer_id');
    }

    /*
    |--------------------------------------------------------------------------
    | Helper role (daftar role ada di config/roles.php)
    |--------------------------------------------------------------------------
    */

    /** Cek apakah role user termasuk salah satu role yang diberikan. */
    public function hasRole(string|array ...$roles): bool
    {
        $roles = collect($roles)->flatten()->all();

        return in_array($this->role, $roles, true);
    }

    public function isSuperadmin(): bool
    {
        return $this->role === 'superadmin';
    }

    public function seesAllDivisions(): bool
    {
        return $this->hasRole(config('roles.all_divisions'));
    }

    /** Akses seluruh menu. Batas divisi/outlet dicek terpisah. */
    public function hasFullAccess(): bool
    {
        return $this->hasRole(config('roles.full_access'));
    }

    /** false = hanya melihat penjualan & piutang. */
    public function canTransactSales(): bool
    {
        return ! $this->hasRole(config('roles.sales_view_only', []));
    }

    public function canApprovePoAndTax(): bool
    {
        return $this->hasRole(config('roles.approve_po_tax'));
    }

    public function canUseNotaFiktif(): bool
    {
        return $this->hasRole(config('roles.nota_fiktif'));
    }

    /** Boleh hapus langsung tanpa persetujuan. */
    public function canDeleteDirectly(): bool
    {
        return $this->hasRole(config('roles.delete_direct', ['superadmin']));
    }

    /** Boleh menyetujui/menolak permintaan hapus. */
    public function canApproveDeletion(): bool
    {
        return $this->hasRole(config('roles.delete_approver', ['superadmin']));
    }

    /** Role yang hapusnya harus menunggu persetujuan superadmin. */
    public function mustRequestDeletion(): bool
    {
        return $this->hasRole(config('roles.delete_request'));
    }

    /**
     * Boleh mengakses fitur yang diperuntukkan bagi role tertentu.
     * Akses penuh (superadmin & admin) selalu lolos; role lain harus ada di daftar.
     * Dipakai di Blade/controller sebagai pengganti in_array($role, ['superadmin', ...]).
     */
    public function canAccess(string|array ...$roles): bool
    {
        return $this->hasFullAccess() || $this->hasRole(...$roles);
    }

    /** Superadmin: semua role staf. Lainnya: hanya role di bawahnya. Kasir: tidak ada. */
    public function assignableRoles(): array
    {
        $roles = array_values(array_diff(config('roles.all', []), ['customer']));

        if ($this->isSuperadmin()) {
            return $roles;
        }

        $rank = array_search($this->role, $roles, true);

        return $rank === false ? [] : array_slice($roles, $rank + 1);
    }

    /** Boleh membuat/mengubah/menghapus akun $target lewat menu kelola user. */
    public function canManageUser(self $target): bool
    {
        return $this->isSuperadmin() || in_array($target->role, $this->assignableRoles(), true);
    }

    public function roleLabel(): string
    {
        return config('roles.labels.'.$this->role, ucfirst((string) $this->role));
    }

    public function isDefaultCustomer(): bool
    {
        return $this->role === 'customer' && $this->username === self::DEFAULT_CUSTOMER_USERNAME;
    }

    /**
     * Customer Umum: dibuat otomatis kalau belum ada, supaya penjualan tanpa
     * customer yang dipilih selalu tercatat ke satu customer yang sama.
     */
    public static function defaultCustomer(): self
    {
        return static::withTrashed()
            ->where('role', 'customer')
            ->where('username', self::DEFAULT_CUSTOMER_USERNAME)
            ->first()
            ?->restoreIfTrashed()
            ?? static::create([
                'name' => 'Umum',
                'username' => self::DEFAULT_CUSTOMER_USERNAME,
                'role' => 'customer',
                'status' => 'active',
                'password' => \Illuminate\Support\Facades\Hash::make(\Illuminate\Support\Str::random(40)),
            ]);
    }

    protected function restoreIfTrashed(): self
    {
        if ($this->trashed()) {
            $this->restore();
        }

        return $this;
    }
}