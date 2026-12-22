<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Restrict route access to users having one of the allowed roles.
     *
     * Usage in routes: ->middleware(['jwt.auth', 'role:creator'])
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Unauthorized. Authentication required.',
            ], 401);
        }

        if (empty($roles) || !$user->hasRole($roles)) {
            return response()->json([
                'status'        => 'forbidden',
                'message'       => 'Forbidden. You do not have the required role to access this resource.',
                'required_role' => $roles,
                'your_role'     => $user->role,
            ], 403);
        }

        return $next($request);
    }
}
