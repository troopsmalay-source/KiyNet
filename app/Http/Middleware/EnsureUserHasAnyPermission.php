<?php

namespace App\Http\Middleware;

use App\Support\Rbac;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Kebalikan dari EnsureUserHasPermission: meloloskan bila pengguna punya
 * SALAH SATU dari permission yang diminta (OR), bukan semuanya (AND).
 */
class EnsureUserHasAnyPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akses tidak diizinkan.');

        foreach ($permissions as $permission) {
            if (Rbac::allows($user->role?->name, $permission)) {
                return $next($request);
            }
        }

        abort(403, 'Akses tidak diizinkan.');
    }
}
