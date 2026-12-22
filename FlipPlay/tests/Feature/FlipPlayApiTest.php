<?php

namespace Tests\Feature;

use App\Models\Media;
use App\Models\User;
use App\Services\JwtService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class FlipPlayApiTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed();
    }

    private function bearerFor(User $user): array
    {
        $token = app(JwtService::class)->generateToken($user)['access_token'];

        return ['Authorization' => "Bearer {$token}"];
    }

    public function test_api_root_returns_welcome_and_endpoints(): void
    {
        $response = $this->getJson('/api');

        $response->assertStatus(200)
            ->assertJsonPath('name', 'FlipPlay API')
            ->assertJsonStructure(['endpoints' => ['auth', 'public_media', 'collection', 'creator_studio', 'users']]);
    }

    public function test_get_all_media_list(): void
    {
        $response = $this->getJson('/api/media');

        $response->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => [
                        'id',
                        'title',
                        'type',
                        'genre',
                        'rating',
                        'year',
                        'status',
                        'cover_url',
                        'summary',
                    ],
                ],
                'meta' => ['total'],
            ])
            ->assertJsonPath('meta.total', 6);
    }

    public function test_search_media_by_title_query(): void
    {
        $response = $this->getJson('/api/media?search=demon');
        $response->assertStatus(200)
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Demon Slayer');

        $response = $this->getJson('/api/media?search=naruto');
        $response->assertStatus(200)
            ->assertJsonCount(0, 'data');
    }

    public function test_show_media_details_along_with_users_who_collected_it(): void
    {
        $media = Media::where('title', 'Attack on Titan')->first();

        $response = $this->getJson("/api/media/{$media->id}");

        $response->assertStatus(200)
            ->assertJsonPath('data.id', $media->id)
            ->assertJsonPath('data.title', 'Attack on Titan')
            ->assertJsonStructure([
                'data' => [
                    'collected_by_users' => [
                        '*' => ['id', 'name', 'email', 'membership', 'role'],
                    ],
                ],
            ]);

        $this->assertStringContainsString('Akmal', json_encode($response->json('data.collected_by_users')));
    }

    public function test_create_media_validation_and_success(): void
    {
        $creator = User::where('email', 'creator@flipplay.com')->first();
        $headers = $this->bearerFor($creator);

        // Validation failure (missing required title)
        $invalidResponse = $this->withHeaders($headers)->postJson('/api/media', [
            'type'   => 'Anime',
            'genre'  => 'Fantasy',
            'rating' => 8.5,
            'year'   => 2024,
        ]);
        $invalidResponse->assertStatus(422)
            ->assertJsonValidationErrors(['title']);

        // Duplicate title validation failure (returns 409 Conflict)
        $duplicateResponse = $this->withHeaders($headers)->postJson('/api/media', [
            'title'  => 'Attack on Titan',
            'type'   => 'Anime',
            'genre'  => 'Action',
            'rating' => 9.0,
            'year'   => 2013,
        ]);
        $duplicateResponse->assertStatus(409)
            ->assertJsonPath('status', 'conflict');

        // Success creation by creator
        $validResponse = $this->withHeaders($headers)->postJson('/api/media', [
            'title'    => 'Jujutsu Kaisen',
            'type'     => 'Anime',
            'genre'    => 'Supernatural',
            'rating'   => 8.6,
            'year'     => 2020,
            'studio'   => 'MAPPA',
            'episodes' => 47,
            'status'   => 'Ongoing',
        ]);

        $validResponse->assertStatus(201)
            ->assertJsonPath('data.title', 'Jujutsu Kaisen')
            ->assertJsonPath('data.type', 'Anime');

        $this->assertDatabaseHas('media', ['title' => 'Jujutsu Kaisen']);
    }

    public function test_update_and_delete_media(): void
    {
        $creator = User::where('email', 'creator@flipplay.com')->first();
        $headers = $this->bearerFor($creator);
        $media = Media::where('title', 'Berserk')->first();

        $updateResponse = $this->withHeaders($headers)->patchJson("/api/media/{$media->id}", [
            'rating' => 9.5,
        ]);
        $updateResponse->assertStatus(200)
            ->assertJsonPath('data.rating', 9.5);

        $deleteResponse = $this->withHeaders($headers)->deleteJson("/api/media/{$media->id}");
        $deleteResponse->assertStatus(200)
            ->assertJsonPath('message', "Media 'Berserk' deleted successfully.");

        $this->assertDatabaseMissing('media', ['title' => 'Berserk']);
    }

    public function test_user_media_collection_flows(): void
    {
        $akmal = User::where('email', 'akmal@gmail.com')->first();
        $headers = $this->bearerFor($akmal);
        $demonSlayer = Media::where('title', 'Demon Slayer')->first();

        // 1. Display user personal media collection
        $collectionResponse = $this->withHeaders($headers)->getJson("/api/users/{$akmal->id}/collection");
        $collectionResponse->assertStatus(200)
            ->assertJsonStructure([
                'data' => [
                    '*' => ['id', 'title', 'type', 'genre', 'added_to_watchlist'],
                ],
                'user' => ['id', 'name', 'membership', 'role'],
            ]);

        // 2. Add media to personal collection
        $addResponse = $this->withHeaders($headers)->postJson("/api/users/{$akmal->id}/collection", [
            'media_id' => $demonSlayer->id,
            'notes'    => 'Watching next week',
        ]);
        $addResponse->assertStatus(201)
            ->assertJsonPath('status', 'success');

        $this->assertTrue($akmal->fresh()->media->contains('id', $demonSlayer->id));

        // 3. Prevent duplicate addition to collection
        $duplicateAddResponse = $this->withHeaders($headers)->postJson("/api/users/{$akmal->id}/collection", [
            'media_id' => $demonSlayer->id,
        ]);
        $duplicateAddResponse->assertStatus(409)
            ->assertJsonPath('status', 'duplicate');

        // 4. Remove media from user collection
        $removeResponse = $this->withHeaders($headers)->deleteJson("/api/users/{$akmal->id}/collection/{$demonSlayer->id}");
        $removeResponse->assertStatus(200)
            ->assertJsonPath('status', 'success');

        $this->assertFalse($akmal->fresh()->media->contains('id', $demonSlayer->id));
    }
}
