<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class CheckPermission
{
    public function handle(
        Request $request,
        Closure $next,
        string $permission
    ): Response {
        $user = $request->user();

        // Pastikan pengguna sudah login
        if (!$user) {
            abort(401, 'Silakan login terlebih dahulu.');
        }

        // Periksa apakah role pengguna memiliki permission
        $hasPermission = $user->role()
            ->whereHas('permissions', function ($query) use ($permission) {
                $query->where('slug', $permission);
            })
            ->exists();

        // Tolak akses jika permission tidak dimiliki
        if (!$hasPermission) {
            abort(403, 'Anda tidak memiliki hak akses untuk halaman ini.');
        }

        return $next($request);
    }
}
