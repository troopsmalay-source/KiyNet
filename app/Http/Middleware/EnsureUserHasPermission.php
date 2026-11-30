<?php

namespace App\Http\Middleware;

use App\Support\Rbac;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureUserHasPermission
{
    public function handle(Request $request, Closure $next, string ...$permissions): Response
    {
        $user = $request->user();

        abort_unless($user && $user->is_active, 403, 'Akses tidak diizinkan.');

        foreach ($permissions as $permission) {
            abort_unless(Rbac::allows($user->role?->name, $permission), 403, 'Akses tidak diizinkan.');
        }

        return $next($request);
    }
}
