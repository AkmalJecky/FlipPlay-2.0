<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreMediaRequest;
use App\Http\Requests\UpdateMediaRequest;
use App\Http\Requests\UploadMediaCoverRequest;
use App\Http\Resources\MediaResource;
use App\Models\Media;
use App\Services\MediaCoverService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;

class CreatorStudioController extends Controller
{
    public function __construct(
        private readonly MediaCoverService $coverService
    ) {}

    /**
     * List all media created by the authenticated creator along with studio summary metrics.
     * GET /api/creator/studio/media
     */
    public function index(Request $request): AnonymousResourceCollection
    {
        $creator = $request->user();

        $query = Media::where('created_by', $creator->id)->with('creator');

        if ($request->filled('search')) {
            $query->search($request->query('search'));
        }

        if ($request->filled('type')) {
            $query->where('type', $request->query('type'));
        }

        $items = $query->latest('id')->get();

        return MediaResource::collection($items)->additional([
            'status' => 'success',
            'studio' => [
                'creator_id'       => $creator->id,
                'creator_name'     => $creator->name,
                'role'             => $creator->role,
                'total_created'    => $items->count(),
                'with_cover_count' => $items->whereNotNull('cover_image')->count(),
            ],
        ]);
    }

    /**
     * Create a new media item in Creator Studio (supports optional cover_image file upload).
     * POST /api/creator/studio/media
     */
    public function store(StoreMediaRequest $request): JsonResponse
    {
        $data = $request->validated();
        $data['created_by'] = $request->user()->id;

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->coverService->storeCover($request->file('cover_image'));
        }

        $media = Media::create($data)->load('creator');

        return (new MediaResource($media))
            ->additional([
                'status'  => 'success',
                'message' => "Creator Studio: '{$media->title}' published successfully.",
            ])
            ->response()
            ->setStatusCode(201);
    }

    /**
     * Show details of a specific media item owned by the authenticated creator.
     * GET /api/creator/studio/media/{media}
     */
    public function show(Request $request, Media $media): MediaResource|JsonResponse
    {
        if ($denied = $this->ensureOwnership($request, $media)) {
            return $denied;
        }

        $media->load(['creator', 'users']);

        return (new MediaResource($media))->additional([
            'status'  => 'success',
            'message' => "Creator Studio details for '{$media->title}'.",
        ]);
    }

    /**
     * Update a media item owned by the authenticated creator.
     * PUT/PATCH /api/creator/studio/media/{media}
     */
    public function update(UpdateMediaRequest $request, Media $media): MediaResource|JsonResponse
    {
        if ($denied = $this->ensureOwnership($request, $media)) {
            return $denied;
        }

        $data = $request->validated();

        if ($request->hasFile('cover_image')) {
            $data['cover_image'] = $this->coverService->storeCover(
                $request->file('cover_image'),
                $media->cover_image
            );
        }

        $media->update($data);

        return (new MediaResource($media->load('creator')))->additional([
            'status'  => 'success',
            'message' => "Creator Studio: '{$media->title}' updated successfully.",
        ]);
    }

    /**
     * Delete a media item owned by the authenticated creator along with its cover asset.
     * DELETE /api/creator/studio/media/{media}
     */
    public function destroy(Request $request, Media $media): JsonResponse
    {
        if ($denied = $this->ensureOwnership($request, $media)) {
            return $denied;
        }

        $title = $media->title;
        $this->coverService->deleteCover($media->cover_image);
        $media->delete();

        return response()->json([
            'status'  => 'success',
            'message' => "Creator Studio: '{$title}' deleted successfully.",
        ], 200);
    }

    /**
     * Upload or replace the cover image for a media item owned by the creator.
     * POST /api/creator/studio/media/{media}/cover
     */
    public function uploadCover(UploadMediaCoverRequest $request, Media $media): JsonResponse
    {
        if ($denied = $this->ensureOwnership($request, $media)) {
            return $denied;
        }

        $file = $request->file('cover_image');
        $path = $this->coverService->storeCover($file, $media->cover_image);

        $media->update(['cover_image' => $path]);
        $media->load('creator');

        return response()->json([
            'status'      => 'success',
            'message'     => "Cover image uploaded successfully for '{$media->title}'.",
            'cover_image' => $media->cover_image,
            'cover_url'   => $media->cover_url,
            'file_info'   => [
                'original_name' => $file->getClientOriginalName(),
                'mime_type'     => $file->getClientMimeType(),
                'size_bytes'    => $file->getSize(),
            ],
            'data'        => new MediaResource($media),
        ], 200);
    }

    /**
     * Ensure the authenticated creator owns the target media item.
     */
    private function ensureOwnership(Request $request, Media $media): ?JsonResponse
    {
        if ((int) $media->created_by !== (int) $request->user()->id) {
            return response()->json([
                'status'  => 'forbidden',
                'message' => 'Forbidden. You can only manage media items that you created.',
            ], 403);
        }

        return null;
    }
}
