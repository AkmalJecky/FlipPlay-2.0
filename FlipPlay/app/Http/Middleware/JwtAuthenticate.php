<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\JwtService;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use RuntimeException;
use Symfony\Component\HttpFoundation\Response;

class JwtAuthenticate
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {}

    /**
     * Handle an incoming request by validating the Bearer JWT token.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();

        if (empty($token)) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Unauthorized. Bearer JWT token is required.',
            ], 401);
        }

        try {
            $payload = $this->jwtService->decodeAndVerify($token);
        } catch (RuntimeException $e) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Unauthorized. ' . $e->getMessage(),
            ], 401);
        }

        $user = User::find($payload['sub']);

        if (!$user) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Unauthorized. User associated with token not found.',
            ], 401);
        }

        // Hydrate Laravel's Auth context and request->user() for downstream controllers/middleware
        Auth::setUser($user);
        $request->setUserResolver(fn () => $user);
        $request->attributes->set('jwt_payload', $payload);
        $request->attributes->set('jwt_token', $token);

        return $next($request);
    }
}
