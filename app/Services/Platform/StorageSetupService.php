<?php

namespace App\Services\Platform;

use Illuminate\Support\Facades\Storage;

/**
 * Makes sure the S3 bucket exists (local SeaweedFS starts empty). On AWS the bucket is usually
 * made in the AWS console with a "public read" policy; then this only confirms it is reachable.
 */
class StorageSetupService
{
    /** @return string what happened, for the command output */
    public function ensureBucket(string $disk = 's3'): string
    {
        $bucket = config("filesystems.disks.{$disk}.bucket");
        $client = Storage::disk($disk)->getClient();

        if ($client->doesBucketExist($bucket)) {
            return "Bucket {$bucket} is ready.";
        }

        $client->createBucket(['Bucket' => $bucket]);

        return "Bucket {$bucket} created.";
    }
}
