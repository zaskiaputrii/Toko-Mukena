<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CustomerMiddleware
{
    /**
     * Handle an incoming request.
     * @param \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)

     */
    public function handle(Request $request, Closure $next): Response
    {
        // Cek apakah user sudah login dan memiliki user_group = 'customer'
        if (auth()->check() && auth()->user()->user_group == 'customer') {
            return $next($request); // lanjut request
        }

        // Jika bukan customer
        return abort(403, 'Anda tidak memiliki akses');
    }
}