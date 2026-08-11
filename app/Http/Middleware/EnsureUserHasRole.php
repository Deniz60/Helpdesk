<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Rol bazlı erişim kontrolü.
 *
 * Kullanım:
 *   Route::middleware('role:admin')
 *   Route::middleware('role:admin,agent')   <- birden fazla rol
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        if (! $request->user()) {
            return redirect()->route('login');
        }

        $userRole = $request->user()->role->value;

        if (! in_array($userRole, $roles, strict: true)) {
            abort(403, 'Bu sayfaya erişim yetkiniz bulunmuyor.');
        }

        return $next($request);
    }
}
