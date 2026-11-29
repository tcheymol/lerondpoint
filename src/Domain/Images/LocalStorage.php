<?php

namespace App\Domain\Images;

use Symfony\Component\HttpFoundation\File\File;

readonly class LocalStorage implements AttachmentStorage
{
    public function __construct(private string $storageDir)
    {
    }

    public function put(File $file, string $key): string
    {
        $path = $this->path($key);
        if (!is_dir($this->storageDir) && !mkdir($this->storageDir, 0750, true) && !is_dir($this->storageDir)) {
            throw new \RuntimeException('Cannot create storage dir');
        }
        if (!copy($file->getPathname(), $path)) {
            throw new \RuntimeException(sprintf('Cannot store %s', $key));
        }

        return $key;
    }

    public function download(string $key, string $destination): void
    {
        if (!copy($this->path($key), $destination)) {
            throw new \RuntimeException(sprintf('Cannot read %s', $key));
        }
    }

    /** Keys are UUIDs: anything else is refused, which also rules out path traversal. */
    public function path(string $key): string
    {
        if (!preg_match('/^[0-9a-f]{8}(-[0-9a-f]{4}){3}-[0-9a-f]{12}$/', $key)) {
            throw new \InvalidArgumentException('Invalid storage key');
        }

        return $this->storageDir.'/'.$key; // ponytail: flat dir, shard by prefix if it ever holds 100k+ files
    }

    public function delete(string $key): void
    {
        @unlink($this->path($key));
    }
}
