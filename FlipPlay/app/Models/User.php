<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'password', 'membership', 'role'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    public const ROLE_USER = 'user';
    public const ROLE_CREATOR = 'creator';

    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * The media items in the user's personal collection (watchlist).
     */
    public function media(): BelongsToMany
    {
        return $this->belongsToMany(Media::class, 'media_user')
            ->withPivot('notes')
            ->withTimestamps();
    }

    /**
     * Alias for media relationship representing the user's collection.
     */
    public function mediaCollection(): BelongsToMany
    {
        return $this->media();
    }

    /**
     * Alias for media relationship representing watchlist (Module 3 terminology).
     */
    public function watchlist(): BelongsToMany
    {
        return $this->media();
    }

    /**
     * Media content created/published by this user in Creator Studio.
     */
    public function createdMedia(): HasMany
    {
        return $this->hasMany(Media::class, 'created_by');
    }

    /**
     * Check whether the user holds a specific role or any of the given roles.
     */
    public function hasRole(string|array $roles): bool
    {
        $roles = array_map('strtolower', (array) $roles);

        return in_array(strtolower($this->role ?? self::ROLE_USER), $roles, true);
    }

    /**
     * Check whether the user has the creator role.
     */
    public function isCreator(): bool
    {
        return $this->hasRole(self::ROLE_CREATOR);
    }
}
