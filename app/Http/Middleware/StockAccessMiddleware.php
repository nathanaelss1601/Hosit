<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class StockAccessMiddleware
{
    public function handle(Request $request, Closure $next): Response
    {
        if (!auth()->check()) {
            return redirect()->route('login');
        }

        $user = auth()->user();

        if (!$user->isAdmin() && !$user->isStockist()) {
            abort(403, 'Akses produk, resep, dan stok hanya untuk admin atau stockist.');
        }

        return $next($request);
    }
}
