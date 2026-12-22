<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class Module5AuthAndCreatorStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    public function test_user_can_register_login_access_me_and_logout(): void
    {
        // 1. Register a new standard user
        $registerResponse = $this->postJson('/api/register', [
            'name'     => 'Budi Santoso',
            'email'    => 'budi@flipplay.com',
            'password' => 'secret123',
        ]);

        $registerResponse->assertStatus(201)
            ->assertJsonPath('user.email', 'budi@flipplay.com')
            ->assertJsonPath('user.role', 'user')
            ->assertJsonPath('token_type', 'Bearer')
            ->assertJsonStructure(['access_token', 'token_type', 'expires_in', 'user']);

        // 2. Login with wrong password fails with 401
        $badLogin = $this->postJson('/api/login', [
            'email'    => 'budi@flipplay.com',
            'password' => 'wrongpassword',
        ]);
        $badLogin->assertStatus(401);

        // 3. Login with valid credentials issues a JWT
        $loginResponse = $this->postJson('/api/login', [
            'email'    => 'budi@flipplay.com',
            'password' => 'secret123',
        ]);

        $loginResponse->assertStatus(200)
            ->assertJsonPath('user.role', 'user')
            ->assertJsonStructure(['access_token']);

        $token = $loginResponse->json('access_token');
        $this->assertCount(3, explode('.', $token));

        // 4. Access /api/me with Bearer token
        $meResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');

        $meResponse->assertStatus(200)
            ->assertJsonPath('user.email', 'budi@flipplay.com')
            ->assertJsonPath('user.role', 'user');

        // 5. Logout revokes token
        $logoutResponse = $this->withHeader('Authorization', "Bearer {$token}")
            ->postJson('/api/logout');
        $logoutResponse->assertStatus(200);

        // 6. Subsequent /api/me using revoked token is rejected with 401
        $revokedMe = $this->withHeader('Authorization', "Bearer {$token}")
            ->getJson('/api/me');
        $revokedMe->assertStatus(401)
            ->assertJsonPath('status', 'unauthorized');
    }

    public function test_protected_routes_reject_missing_or_tampered_jwt(): void
    {
        $this->getJson('/api/me')->assertStatus(401);
        $this->postJson('/api/logout')->assertStatus(401);
        $this->getJson('/api/collection')->assertStatus(401);
        $this->getJson('/api/creator/studio/media')->assertStatus(401);

        $this->withHeader('Authorization', 'Bearer invalid.jwt.token')
            ->getJson('/api/me')
            ->assertStatus(401);
    }

    public function test_role_based_access_control_restricts_creator_studio_to_creator_role(): void
    {
        // Standard user logs in
        $userLogin = $this->postJson('/api/login', [
            'email'    => 'akmal@gmail.com',
            'password' => 'password',
        ]);
        $userToken = $userLogin->json('access_token');

        // User CAN access their own watchlist
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/collection')
            ->assertStatus(200);

        // User CANNOT access Creator Studio -> 403 Forbidden
        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->getJson('/api/creator/studio/media')
            ->assertStatus(403)
            ->assertJsonPath('status', 'forbidden')
            ->assertJsonPath('your_role', 'user');

        $this->withHeader('Authorization', "Bearer {$userToken}")
            ->postJson('/api/creator/studio/media', [
                'title'  => 'Unauthorized Anime',
                'type'   => 'Anime',
                'genre'  => 'Action',
                'rating' => 8.0,
                'year'   => 2024,
            ])
            ->assertStatus(403);
    }

    public function test_creator_studio_crud_and_ownership_enforcement(): void
    {
        // Creator 1 logs in
        $creatorLogin = $this->postJson('/api/login', [
            'email'    => 'creator@flipplay.com',
            'password' => 'password',
        ]);
        $creatorToken = $creatorLogin->json('access_token');

        // 1. List Creator Studio media
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->getJson('/api/creator/studio/media')
            ->assertStatus(200)
            ->assertJsonPath('studio.role', 'creator')
            ->assertJsonPath('studio.total_created', 6);

        // 2. Create media via Creator Studio
        $createRes = $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->postJson('/api/creator/studio/media', [
                'title'       => 'Solo Leveling',
                'type'        => 'Anime',
                'genre'       => 'Action, Fantasy',
                'description' => 'E-rank hunter Sung Jinwoo awakens the System.',
                'rating'      => 8.8,
                'year'        => 2024,
                'studio'      => 'A-1 Pictures',
                'episodes'    => 12,
                'status'      => 'Completed',
            ]);

        $createRes->assertStatus(201)
            ->assertJsonPath('data.title', 'Solo Leveling');

        $mediaId = $createRes->json('data.id');

        // 3. Update media via Creator Studio
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->patchJson("/api/creator/studio/media/{$mediaId}", [
                'rating' => 9.1,
            ])
            ->assertStatus(200)
            ->assertJsonPath('data.rating', 9.1);

        // 4. Another creator cannot modify Creator 1's media (403)
        $otherCreatorReg = $this->postJson('/api/register', [
            'name'     => 'Other Creator',
            'email'    => 'othercreator@flipplay.com',
            'password' => 'password123',
            'role'     => 'creator',
        ]);
        $otherToken = $otherCreatorReg->json('access_token');

        $this->withHeader('Authorization', "Bearer {$otherToken}")
            ->patchJson("/api/creator/studio/media/{$mediaId}", ['rating' => 5.0])
            ->assertStatus(403);

        // 5. Original creator can delete media
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->deleteJson("/api/creator/studio/media/{$mediaId}")
            ->assertStatus(200);

        $this->assertDatabaseMissing('media', ['id' => $mediaId]);
    }

    public function test_file_upload_validation_storage_and_public_url_access(): void
    {
        Storage::fake('public');

        $creatorLogin = $this->postJson('/api/login', [
            'email'    => 'creator@flipplay.com',
            'password' => 'password',
        ]);
        $creatorToken = $creatorLogin->json('access_token');
        $media = Media::first();

        // 1. Invalid file type (e.g. pdf/txt) rejected with 422
        $invalidTypeFile = UploadedFile::fake()->create('document.pdf', 100, 'application/pdf');
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->postJson("/api/creator/studio/media/{$media->id}/cover", [
                'cover_image' => $invalidTypeFile,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cover_image']);

        // 2. Oversized image (> 2048 KB) rejected with 422
        $oversizedFile = UploadedFile::fake()->image('huge_cover.jpg')->size(3000);
        $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->postJson("/api/creator/studio/media/{$media->id}/cover", [
                'cover_image' => $oversizedFile,
            ])
            ->assertStatus(422)
            ->assertJsonValidationErrors(['cover_image']);

        // 3. Valid image upload succeeds and is stored on public disk
        $validImage = UploadedFile::fake()->image('aot_cover.png', 600, 900);
        $uploadRes = $this->withHeader('Authorization', "Bearer {$creatorToken}")
            ->postJson("/api/creator/studio/media/{$media->id}/cover", [
                'cover_image' => $validImage,
            ]);

        $uploadRes->assertStatus(200)
            ->assertJsonPath('status', 'success')
            ->assertJsonStructure(['cover_image', 'cover_url', 'file_info', 'data']);

        $storedPath = $uploadRes->json('cover_image');
        $coverUrl = $uploadRes->json('cover_url');

        Storage::disk('public')->assertExists($storedPath);
        $this->assertStringContainsString('/storage/' . $storedPath, $coverUrl);

        // 4. Uploaded asset is accessible via public URL
        $this->get('/storage/' . $storedPath)->assertStatus(200);

        // 5. Public media detail includes cover_url
        $this->getJson("/api/media/{$media->id}")
            ->assertStatus(200)
            ->assertJsonPath('data.cover_url', $coverUrl);
    }

    public function test_cors_headers_are_returned_for_allowed_origins(): void
    {
        $preflight = $this->withHeaders([
            'Origin'                        => 'http://localhost:3000',
            'Access-Control-Request-Method' => 'POST',
            'Access-Control-Request-Headers' => 'Authorization, Content-Type',
        ])->options('/api/login');

        $preflight->assertStatus(204)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:3000');

        $getResponse = $this->withHeader('Origin', 'http://localhost:5173')
            ->getJson('/api/media');

        $getResponse->assertStatus(200)
            ->assertHeader('Access-Control-Allow-Origin', 'http://localhost:5173');
    }
}
