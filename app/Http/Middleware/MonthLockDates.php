<?php

namespace App\Http\Middleware;

use App\Support\MonthLock;
use Closure;
use Illuminate\Http\Request;

/**
 * Untuk role terkunci bulan: semua parameter tanggal di request GET (dashboard,
 * rekap, laporan, export, preview, link langsung) dipaksa ke bulan berjalan.
 */
class MonthLockDates
{
    public function handle(Request $request, Closure $next)
    {
        if ($request->isMethod('GET') && MonthLock::applies($request->user())) {
            $this->clamp($request);
        }

        return $next($request);
    }

    private function clamp(Request $request): void
    {
        $data = [];
        foreach (['tanggal_mulai', 'tanggal_selesai', 'hari'] as $key) {
            if ($request->filled($key)) {
                $data[$key] = MonthLock::clamp($request->input($key));
            }
        }

        // Format lama: "tanggal=awal - akhir" (atau satu tanggal).
        $range = $request->filled('tanggal') ? explode(' - ', (string) $request->input('tanggal')) : [];

        // Laporan tanpa tanggal berarti "semua data", jadi rentangnya wajib diisi.
        if ($request->routeIs('laporan.*')) {
            $data['tanggal_mulai'] ??= MonthLock::clamp($range[0] ?? null);
            $data['tanggal_selesai'] ??= MonthLock::clamp($range[1] ?? $range[0] ?? now()->toDateString());
            $data['tanggal'] = $data['tanggal_mulai'].' - '.$data['tanggal_selesai'];
        } elseif ($range) {
            $data['tanggal'] = implode(' - ', array_map([MonthLock::class, 'clamp'], $range));
        }

        $request->merge($data);
    }
}