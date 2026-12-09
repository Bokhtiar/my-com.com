<?php

namespace App\Services;

use App\Services\Platform\StoreProvisioningService;
use App\Tenancy\CurrentStore;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;

/**
 * Stores uploaded images on this server (FILESYSTEM_DISK=public → storage/app/public, served at /storage).
 * Each store gets its own folder: stores/{store id}/products/…
 * Only files in the current store's folder are ever deleted, so the shared sample
 * pictures (sample/…, used by every new shop) and other stores' files stay.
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
        if ($path && $this->ownedByStore($path)) {
            Storage::delete($path);
        }
    }

    private function ownedByStore(string $path): bool
    {
        if (str_starts_with($path, StoreProvisioningService::SAMPLE_FOLDER.'/')) {
            return false;
        }

        $storeId = $this->store->id();

        return ! $storeId || str_starts_with($path, "stores/{$storeId}/");
    }

    private function folder(string $folder): string
    {
        $storeId = $this->store->id();

        return $storeId ? "stores/{$storeId}/{$folder}" : $folder;
    }
}
