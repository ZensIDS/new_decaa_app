<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Role yang hanya boleh melihat penjualan: aksi transaksi ditolak di server. */
class ViewOnlySales
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        abort_if(
            $user && ! $user->canTransactSales() && $request->routeIs(...config('roles.view_only_blocked_routes', [])),
            403,
            'Akun ini hanya dapat melihat data penjualan.'
        );

        return $next($request);
    }
}