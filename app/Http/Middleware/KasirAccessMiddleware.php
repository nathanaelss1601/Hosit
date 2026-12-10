<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class KasirAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if ($user->isStockist()) {
            if (!$request->routeIs('transactions.*')) {
                abort(403, 'Stockist tidak memiliki akses POS.');
            }

            return $next($request);
        }

        if (!$user->isAdmin() && !$user->isKasir()) {
            abort(403, 'Akses transaksi hanya untuk admin atau kasir.');
        }

        return $next($request);
    }
}
