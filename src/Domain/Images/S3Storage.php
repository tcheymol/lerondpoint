<?php

namespace App\Domain\Images;

use Reconnect\S3Bundle\Service\FlysystemS3Client;
use Symfony\Component\HttpFoundation\File\File;

// ponytail: legacy backend, deleted with the s3bundle once every attachment is local
readonly class S3Storage implements AttachmentStorage
{
    public function __construct(private FlysystemS3Client $client)
    {
    }

    public function put(File $file, string $key): string
    {
        return $this->client->uploadFile($file, $key);
    }

    public function download(string $key, string $destination): void
    {
        $this->client->downloadFile($key, $destination);
    }

    public function delete(string $key): void
    {
        $this->client->deleteFile($key);
    }

    public function presignedUrl(?string $key): ?string
    {
        return $this->client->getPreSignedUrl($key);
    }
}
