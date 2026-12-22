<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Media extends Model
{
    use HasFactory;

    protected $table = 'media';

    protected $fillable = [
        'title',
        'type',
        'genre',
        'description',
        'rating',
        'year',
        'studio',
        'author',
        'country',
        'episodes',
        'chapters',
        'status',
        'cover_image',
        'created_by',
    ];

    protected $casts = [
        'rating' => 'float',
        'year' => 'integer',
        'episodes' => 'integer',
        'chapters' => 'integer',
        'created_by' => 'integer',
    ];

    /**
     * Creator (user with role 'creator') who published this media.
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Public URL for the uploaded cover image, if any.
     */
    public function getCoverUrlAttribute(): ?string
    {
        if (empty($this->cover_image)) {
            return null;
        }

        return asset('storage/' . ltrim($this->cover_image, '/'));
    }

    /**
     * Users who have added this media to their collection.
     */
    public function users(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'media_user')
            ->withPivot('notes')
            ->withTimestamps();
    }

    /**
     * Search scope to filter by title, genre, or type.
     */
    public function scopeSearch(Builder $query, ?string $term): Builder
    {
        if (empty($term)) {
            return $query;
        }

        return $query->where(function (Builder $q) use ($term) {
            $q->where('title', 'like', "%{$term}%")
              ->orWhere('genre', 'like', "%{$term}%")
              ->orWhere('type', 'like', "%{$term}%");
        });
    }

    /**
     * Formatted summary string matching Module 3 OOP style.
     */
    public function getSummaryAttribute(): string
    {
        $extra = match (strtolower($this->type)) {
            'anime' => "{$this->studio} | {$this->episodes} eps | {$this->status}",
            'movie' => "{$this->country} | {$this->episodes} eps | {$this->status}",
            'manga' => "{$this->author} | {$this->chapters} ch | {$this->status}",
            default => "{$this->year} | {$this->status}",
        };

        return "[{$this->type}] {$this->title} ({$this->year}) - {$this->genre} - {$this->rating}/10 ({$extra})";
    }
}
