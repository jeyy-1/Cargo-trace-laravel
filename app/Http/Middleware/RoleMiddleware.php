<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Usage: ->middleware('role:admin,operator')
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if ($user === null) {
            abort(401);
        }

        $allowed = in_array($user->role->value, $roles, true);

        if (! $allowed || ! $user->is_active) {
            abort(403, 'You do not have permission to access this resource.');
        }

        return $next($request);
    }
}
