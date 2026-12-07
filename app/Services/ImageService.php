<?php

namespace App\Services;

use App\Tenancy\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores uploaded images on the public disk (storage/app/public, served at /storage).
 * Each store gets its own folder: stores/{store id}/products/…
 */
class ImageService
{
    public function __construct(private CurrentStore $store) {}

    public function store(UploadedFile $file, string $folder): string
    {
        return $file->store($this->folder($folder), 'public');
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

    private function folder(string $folder): string
    {
        $storeId = $this->store->id();

        return $storeId ? "stores/{$storeId}/{$folder}" : $folder;
    }
}
