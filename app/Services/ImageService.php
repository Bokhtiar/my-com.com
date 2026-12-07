<?php

namespace App\Services;

use App\Tenancy\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores uploaded images on the default disk (FILESYSTEM_DISK):
 *   public → storage/app/public, served at /storage (local)
 *   s3     → the S3 bucket (MinIO locally, AWS S3 live), served from AWS_URL
 * Each store gets its own folder: stores/{store id}/products/…
 */
class ImageService
{
    public function __construct(private CurrentStore $store) {}

    public function store(UploadedFile $file, string $folder): string
    {
        return $file->store($this->folder($folder));
    }

    public function replace(?string $oldPath, UploadedFile $file, string $folder): string
    {
        $this->delete($oldPath);

        return $this->store($file, $folder);
    }

    public function delete(?string $path): void
    {
        if ($path) {
            Storage::delete($path);
        }
    }

    private function folder(string $folder): string
    {
        $storeId = $this->store->id();

        return $storeId ? "stores/{$storeId}/{$folder}" : $folder;
    }
}
