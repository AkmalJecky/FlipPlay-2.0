<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CreatorStudioController;
use App\Http\Controllers\Api\MediaController;
use App\Http\Controllers\Api\UserCollectionController;
use App\Http\Controllers\Api\UserController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| FlipPlay REST API Routes (Module 5: JWT Auth, RBAC, Creator Studio, Upload & CORS)
|--------------------------------------------------------------------------
| All endpoints here are prefixed with /api
*/

// =========================================================================
// 1. PUBLIC ROUTES (No JWT Required)
// =========================================================================

Route::get('/', function () {
    return response()->json([
        'name'        => 'FlipPlay API',
        'version'     => '2.0.0',
        'description' => 'REST API for FlipPlay Media Library, JWT Auth, Role-Based Creator Studio & Asset Storage',
        'endpoints'   => [
            'auth' => [
                'POST /api/register' => 'Register user/creator and receive JWT (public)',
                'POST /api/login'    => 'Authenticate and receive JWT (public)',
                'GET /api/me'        => 'Get authenticated user profile (protected: jwt.auth)',
                'POST /api/logout'   => 'Revoke current JWT token (protected: jwt.auth)',
            ],
            'public_media' => [
                'GET /api/media'      => 'Browse & search media catalog (public)',
                'GET /api/media/{id}' => 'View media details & cover URL (public)',
            ],
            'collection' => [
                'GET /api/collection'                       => 'View authenticated user watchlist (protected: jwt.auth)',
                'POST /api/collection'                      => 'Add media to own watchlist (protected: jwt.auth)',
                'DELETE /api/collection/{media}'            => 'Remove media from own watchlist (protected: jwt.auth)',
                'GET /api/users/{user}/collection'          => 'View user collection (protected: jwt.auth, owner only)',
                'POST /api/users/{user}/collection'         => 'Add to user collection (protected: jwt.auth, owner only)',
                'DELETE /api/users/{user}/collection/{media}' => 'Remove from user collection (protected: jwt.auth, owner only)',
            ],
            'creator_studio' => [
                'GET /api/creator/studio/media'              => 'List creator media & stats (protected: jwt.auth + role:creator)',
                'POST /api/creator/studio/media'             => 'Publish new media, optional cover_image (protected: jwt.auth + role:creator)',
                'GET /api/creator/studio/media/{media}'      => 'Show creator media detail (protected: jwt.auth + role:creator)',
                'PUT/PATCH /api/creator/studio/media/{media}' => 'Update creator media (protected: jwt.auth + role:creator)',
                'DELETE /api/creator/studio/media/{media}'   => 'Delete creator media & cover asset (protected: jwt.auth + role:creator)',
                'POST /api/creator/studio/media/{media}/cover' => 'Upload/replace media cover image (protected: jwt.auth + role:creator)',
            ],
            'users' => [
                'GET /api/users'      => 'List users (protected: jwt.auth)',
                'GET /api/users/{id}' => 'Show user detail (protected: jwt.auth)',
            ],
        ],
    ]);
});

// Authentication (Public)
Route::post('/register', [AuthController::class, 'register']);
Route::post('/login', [AuthController::class, 'login']);

// Public Media Catalog (Read-only)
Route::get('/media', [MediaController::class, 'index']);
Route::get('/media/{media}', [MediaController::class, 'show']);

// =========================================================================
// 2. PROTECTED ROUTES (Requires valid Bearer JWT via jwt.auth middleware)
// =========================================================================

Route::middleware('jwt.auth')->group(function () {
    // Authenticated User Profile & Logout
    Route::get('/me', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    // Personal Watchlist / Collection (Self-service shortcuts)
    Route::prefix('collection')->group(function () {
        Route::get('/', [UserCollectionController::class, 'myCollection']);
        Route::post('/', [UserCollectionController::class, 'addToMyCollection']);
        Route::delete('/{media}', [UserCollectionController::class, 'removeFromMyCollection']);
    });

    // User Collection by ID (Authenticated & owner-checked)
    Route::prefix('users/{user}/collection')->group(function () {
        Route::get('/', [UserCollectionController::class, 'index']);
        Route::post('/', [UserCollectionController::class, 'store']);
        Route::delete('/{media}', [UserCollectionController::class, 'destroy']);
    });

    // Users listing/profile (Authenticated)
    Route::apiResource('users', UserController::class)->only(['index', 'show', 'update', 'destroy']);

    // =====================================================================
    // 3. CREATOR-ONLY PROTECTED ROUTES (Requires jwt.auth + role:creator)
    // =====================================================================
    Route::middleware('role:creator')->group(function () {
        // Creator Studio CRUD & Cover File Upload
        Route::prefix('creator/studio')->group(function () {
            Route::get('/media', [CreatorStudioController::class, 'index']);
            Route::post('/media', [CreatorStudioController::class, 'store']);
            Route::get('/media/{media}', [CreatorStudioController::class, 'show']);
            Route::match(['put', 'patch'], '/media/{media}', [CreatorStudioController::class, 'update']);
            Route::delete('/media/{media}', [CreatorStudioController::class, 'destroy']);
            Route::post('/media/{media}/cover', [CreatorStudioController::class, 'uploadCover']);
        });

        // Direct Media Write Endpoints also restricted to creator role
        Route::post('/media', [MediaController::class, 'store']);
        Route::match(['put', 'patch'], '/media/{media}', [MediaController::class, 'update']);
        Route::delete('/media/{media}', [MediaController::class, 'destroy']);
    });
});
