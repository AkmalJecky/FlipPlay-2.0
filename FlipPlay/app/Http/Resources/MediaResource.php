<?php

namespace App\Http\Resources;

use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

class MediaResource extends JsonResource
{
    /**
     * Transform the resource into an array.
     *
     * @return array<string, mixed>
     */
    public function toArray(Request $request): array
    {
        return [
            'id'                 => $this->id,
            'title'              => $this->title,
            'type'               => $this->type,
            'genre'              => $this->genre,
            'description'        => $this->when(!is_null($this->description), $this->description),
            'rating'             => (float) $this->rating,
            'year'               => (int) $this->year,
            'studio'             => $this->when(!is_null($this->studio), $this->studio),
            'author'             => $this->when(!is_null($this->author), $this->author),
            'country'            => $this->when(!is_null($this->country), $this->country),
            'episodes'           => $this->when(!is_null($this->episodes), $this->episodes),
            'chapters'           => $this->when(!is_null($this->chapters), $this->chapters),
            'status'             => $this->status,
            'cover_image'        => $this->cover_image,
            'cover_url'          => $this->cover_url,
            'created_by'         => $this->created_by,
            'creator'            => new UserResource($this->whenLoaded('creator')),
            'summary'            => $this->summary,
            'added_to_watchlist' => $this->whenPivotLoaded('media_user', fn () => [
                'added_at' => $this->pivot->created_at?->toISOString(),
                'notes'    => $this->pivot->notes,
            ]),
            'collected_by_users' => UserResource::collection($this->whenLoaded('users')),
            'collected_by_count' => $this->whenCounted('users'),
            'created_at'         => $this->created_at?->toISOString(),
            'updated_at'         => $this->updated_at?->toISOString(),
        ];
    }
}
