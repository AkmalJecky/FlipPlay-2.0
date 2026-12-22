<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\LoginRequest;
use App\Http\Requests\RegisterRequest;
use App\Http\Resources\UserResource;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;

class AuthController extends Controller
{
    public function __construct(
        private readonly JwtService $jwtService
    ) {}

    /**
     * Register a new user (role defaults to 'user', or 'creator' if requested) and return a JWT.
     * POST /api/register
     */
    public function register(RegisterRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::create([
            'name'       => $validated['name'],
            'email'      => $validated['email'],
            'password'   => Hash::make($validated['password']),
            'role'       => strtolower($validated['role'] ?? User::ROLE_USER),
            'membership' => ucfirst(strtolower($validated['membership'] ?? 'Free')),
        ]);

        $tokenData = $this->jwtService->generateToken($user);

        return response()->json([
            'status'       => 'success',
            'message'      => "User '{$user->name}' registered successfully.",
            'user'         => new UserResource($user),
            'access_token' => $tokenData['access_token'],
            'token_type'   => $tokenData['token_type'],
            'expires_in'   => $tokenData['expires_in'],
        ], 201);
    }

    /**
     * Authenticate a user by email and password and issue a JWT token.
     * POST /api/login
     */
    public function login(LoginRequest $request): JsonResponse
    {
        $validated = $request->validated();

        $user = User::where('email', $validated['email'])->first();

        if (!$user || !Hash::check($validated['password'], (string) $user->password)) {
            return response()->json([
                'status'  => 'unauthorized',
                'message' => 'Invalid email or password.',
            ], 401);
        }

        $tokenData = $this->jwtService->generateToken($user);

        return response()->json([
            'status'       => 'success',
            'message'      => "Login successful. Welcome back, {$user->name}.",
            'user'         => new UserResource($user),
            'access_token' => $tokenData['access_token'],
            'token_type'   => $tokenData['token_type'],
            'expires_in'   => $tokenData['expires_in'],
        ], 200);
    }

    /**
     * Get the currently authenticated user's profile from the JWT token.
     * GET /api/me
     */
    public function me(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        $user->load(['media', 'createdMedia']);

        return response()->json([
            'status' => 'success',
            'user'   => new UserResource($user),
            'stats'  => [
                'watchlist_count'     => $user->media->count(),
                'created_media_count' => $user->createdMedia->count(),
            ],
        ], 200);
    }

    /**
     * Logout the authenticated user by revoking their active JWT token.
     * POST /api/logout
     */
    public function logout(Request $request): JsonResponse
    {
        $token = $request->bearerToken();

        if ($token) {
            $this->jwtService->revokeToken($token);
        }

        return response()->json([
            'status'  => 'success',
            'message' => 'Logged out successfully. Your JWT token has been revoked.',
        ], 200);
    }
}
