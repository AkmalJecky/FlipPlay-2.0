<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

class MediaCoverService
{
    private const DISK = 'public';
    private const DIRECTORY = 'covers';

    /**
     * Store a validated cover image on the public disk and remove any previous cover.
     */
    public function storeCover(UploadedFile $file, ?string $previousPath = null): string
    {
        $this->deleteCover($previousPath);

        return $file->store(self::DIRECTORY, self::DISK);
    }

    /**
     * Delete an existing cover image from the public disk.
     */
    public function deleteCover(?string $path): void
    {
        if (!empty($path) && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }
}
