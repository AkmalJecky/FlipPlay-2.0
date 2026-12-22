<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\MediaCoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class MediaController extends Controller
{
    public function __construct(
        private readonly MediaCoverService $coverService
    ) {}
    /**
     * Display a listing of all media available on FlipPlay, with optional search and filters.
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $query = Media::query();

        // 1. General search (by title, genre, or type)
        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        // 2. Specific title search query filter
        if ($request->filled('title')) {
            $query->where('title', 'like', '%' . $request->query('title') . '%');
        }

        // 3. Filter by type (Anime, Movie, Manga)
        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        // 4. Filter by genre
        if ($request->filled('genre')) {
            $query->where('genre', 'like', '%' . $request->query('genre') . '%');
        }

        // 5. Optionally include users who added each media
        if ($request->boolean('include_users') || $request->query('include') === 'users') {
            $query->with('users');
        }

        // Sort order
        $sortBy = $request->query('sort_by', 'id');
        $sortOrder = $request->query('sort_order', 'asc');
        if (in_array(strtolower($sortOrder), ['asc', 'desc'])) {
            $query->orderBy($sortBy, $sortOrder);
        }

        $mediaList = $query->get();

        return MediaResource::collection($mediaList)->additional([
            'meta' => [
                'total' => $mediaList->count(),
                'filters_applied' => array_filter([
                    'search' => $request->query('search'),
                    'title'  => $request->query('title'),
                    'type'   => $request->query('type'),
                    'genre'  => $request->query('genre'),
                ]),
            ],
        ]);
    }

    /**
     * Store a newly created media in storage.
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();

        if ($request->user()) {
            $data['created_by'] = $request->user()->id;
        }

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->coverService->storeCover($request->file('cover_image'));
        }

        $media = Media::create($data);

        return (new MediaResource($media))
            ->additional(['message' => "Media '{$media->title}' created successfully."])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Display the specified media along with the users who added it to their collection.
     */
    public function show(Media $media): MediaResource
    {
        // Always eager load users when viewing media details as required by FlipPlay specification
        $media->load(['users', 'creator']);

        return (new MediaResource($media))->additional([
            'message' => "Details for '{$media->title}' retrieved successfully.",
        ]);
    }

    /**
     * Update the specified media in storage.
     */
    public function update(UpdateMediaRequest $request, Media $media): MediaResource
    {
        $data = $request->validated();

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->coverService->storeCover(
                $request->file('cover_image'),
                $media->cover_image
            );
        }

        $media->update($data);

        return (new MediaResource($media))->additional([
            'message' => "Media '{$media->title}' updated successfully.",
        ]);
    }

    /**
     * Remove the specified media from storage.
     */
    public function destroy(Media $media): JsonResponse
    {
        $title = $media->title;
        $this->coverService->deleteCover($media->cover_image);
        $media->delete();

        return response()->json([
            'message' => "Media '{$title}' deleted successfully.",
        ], 200);
    }
}
