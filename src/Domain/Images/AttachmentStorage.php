<?php

namespace App\Domain\Images;

use Symfony\Component\HttpFoundation\File\File;

interface AttachmentStorage
{
    /** @throws \Exception */
    public function put(File $file, string $key): string;

    /** @throws \Exception */
    public function download(string $key, string $destination): void;

    public function delete(string $key): void;
}
