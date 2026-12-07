<?php

namespace App\Services\Platform;

use Illuminate\Support\Facades\Storage;

/**
 * Copies store files (stores/…) from one disk to another, e.g. from this server to S3
 * before switching FILESYSTEM_DISK. Files already there are skipped, so it can run again.
 */
class MediaCopyService
{
    /** @return array{copied: int, skipped: int} */
    public function copy(string $from, string $to, ?callable $progress = null): array
    {
        $source = Storage::disk($from);
        $target = Storage::disk($to);
        $counts = ['copied' => 0, 'skipped' => 0];

        foreach ($source->allFiles('stores') as $path) {
            if ($target->exists($path)) {
                $counts['skipped']++;

                continue;
            }

            $target->writeStream($path, $source->readStream($path), ['mimetype' => $source->mimeType($path)]);
            $counts['copied']++;
            $progress && $progress($path);
        }

        return $counts;
    }
}
