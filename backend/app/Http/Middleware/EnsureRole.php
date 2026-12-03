<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/**
 * Batasi route ke role tertentu. Pakai: ->middleware('role:1,2')
 * Role: 1 = super admin, 2 = laboran, 3 = guru, 4 = siswa.
 */
class EnsureRole
{
    public function handle(Request $request, Closure $next, ...$roles)
    {
        $user = $request->user();

        if (!$user || !in_array((int) $user->role_id, array_map('intval', $roles), true)) {
            return response()->json(['message' => 'Anda tidak memiliki akses'], 403);
        }

        return $next($request);
    }
}
