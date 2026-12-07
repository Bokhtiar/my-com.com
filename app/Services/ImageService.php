<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores uploaded images on the public disk (storage/app/public, served at /storage).
 */
class ImageService
{
    public function store(UploadedFile $file, string $folder): string
    {
        return $file->store($folder, 'public');
    }

    public function replace(?string $oldPath, UploadedFile $file, string $folder): string
    {
        $this->delete($oldPath);

        return $this->store($file, $folder);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::disk('public')->delete($path);
        }
    }
}
