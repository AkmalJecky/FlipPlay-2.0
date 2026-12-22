<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\AddToCollectionRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class UserCollectionController extends Controller
{
    /**
     * Display the media collection owned by a specific user.
     * GET /api/users/{user}/collection
     */
    public function index(Request $request, User $user): AnonymousResourceCollection|JsonResponse
    {
        if ($denied = $this->ensureSelf($request, $user)) {
            return $denied;
        }

        return $this->collectionResponse($user);
    }

    /**
     * Add media into a user's personal collection (watchlist).
     * POST /api/users/{user}/collection
     */
    public function store(AddToCollectionRequest $request, User $user): JsonResponse
    {
        if ($denied = $this->ensureSelf($request, $user)) {
            return $denied;
        }

        return $this->addMediaToUser($request, $user);
    }

    /**
     * Remove media from a user's collection.
     * DELETE /api/users/{user}/collection/{media}
     */
    public function destroy(Request $request, User $user, Media $media): JsonResponse
    {
        if ($denied = $this->ensureSelf($request, $user)) {
            return $denied;
        }

        return $this->removeMediaFromUser($user, $media);
    }

    /**
     * Display the authenticated user's own watchlist.
     * GET /api/collection
     */
    public function myCollection(Request $request): AnonymousResourceCollection
    {
        return $this->collectionResponse($request->user());
    }

    /**
     * Add media to the authenticated user's own watchlist.
     * POST /api/collection
     */
    public function addToMyCollection(AddToCollectionRequest $request): JsonResponse
    {
        return $this->addMediaToUser($request, $request->user());
    }

    /**
     * Remove media from the authenticated user's own watchlist.
     * DELETE /api/collection/{media}
     */
    public function removeFromMyCollection(Request $request, Media $media): JsonResponse
    {
        return $this->removeMediaFromUser($request->user(), $media);
    }

    private function collectionResponse(User $user): AnonymousResourceCollection
    {
        $collection = $user->media()->get();

        return MediaResource::collection($collection)->additional([
            'user' => [
                'id'         => $user->id,
                'name'       => $user->name,
                'email'      => $user->email,
                'role'       => $user->role,
                'membership' => $user->membership,
            ],
            'meta' => [
                'total_items' => $collection->count(),
            ],
            'message' => "Watchlist / collection for {$user->name} ({$user->membership}).",
        ]);
    }

    private function addMediaToUser(AddToCollectionRequest $request, User $user): JsonResponse
    {
        $mediaId = $request->input('media_id');
        $media = Media::findOrFail($mediaId);

        if ($user->media()->where('media_id', $mediaId)->exists()) {
            return response()->json([
                'status'  => 'duplicate',
                'message' => "\"{$media->title}\" sudah ada di watchlist.",
                'media'   => new MediaResource($media),
            ], 409);
        }

        $user->media()->attach($mediaId, [
            'notes' => $request->input('notes'),
        ]);

        return response()->json([
            'status'  => 'success',
            'message' => "\"{$media->title}\" ditambahkan ke watchlist {$user->name}.",
            'media'   => new MediaResource($media),
        ], 201);
    }

    private function removeMediaFromUser(User $user, Media $media): JsonResponse
    {
        if (! $user->media()->where('media_id', $media->id)->exists()) {
            return response()->json([
                'status'  => 'not_found',
                'message' => "\"{$media->title}\" tidak ditemukan di watchlist {$user->name}.",
            ], 404);
        }

        $user->media()->detach($media->id);

        return response()->json([
            'status'  => 'success',
            'message' => "\"{$media->title}\" berhasil dihapus dari watchlist {$user->name}.",
        ], 200);
    }

    private function ensureSelf(Request $request, User $targetUser): ?JsonResponse
    {
        $authUser = $request->user();
        if (!$authUser || (int) $authUser->id !== (int) $targetUser->id) {
            return response()->json([
                'status'  => 'forbidden',
                'message' => 'Forbidden. You can only access or modify your own collection.',
            ], 403);
        }

        return null;
    }
}
