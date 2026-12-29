<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Stores uploads under random file names. Extension is derived from the
 * detected MIME type (never the client-supplied name) to prevent executable
 * uploads and path traversal. Sensitive documents go to the private disk.
 */
class FileUploadService
{
    protected const MIME_EXTENSIONS = [
        'image/jpeg' => 'jpg',
        'image/png' => 'png',
        'image/webp' => 'webp',
        'application/pdf' => 'pdf',
    ];

    public function storePublicImage(UploadedFile $file, string $folder): string
    {
        return $this->store($file, $folder, 'public', ['image/jpeg', 'image/png', 'image/webp']);
    }

    public function storePrivateDocument(UploadedFile $file, string $folder): string
    {
        return $this->store($file, $folder, 'local', ['image/jpeg', 'image/png', 'application/pdf']);
    }

    public function storePrivateImage(UploadedFile $file, string $folder): string
    {
        return $this->store($file, $folder, 'local', ['image/jpeg', 'image/png']);
    }

    public function delete(?string $path, string $disk = 'public'): void
    {
        if ($path && ! str_contains($path, '..')) {
            Storage::disk($disk)->delete($path);
        }
    }

    protected function store(UploadedFile $file, string $folder, string $disk, array $allowedMimes): string
    {
        $mime = $file->getMimeType();   // detected from file contents
        if (! in_array($mime, $allowedMimes, true) || ! isset(self::MIME_EXTENSIONS[$mime])) {
            throw new InvalidArgumentException('Unsupported file type.');
        }
        $folder = trim(preg_replace('/[^a-z0-9_\-\/]/i', '', $folder), '/');
        $name = Str::random(40).'.'.self::MIME_EXTENSIONS[$mime];

        return $file->storeAs($folder, $name, $disk);
    }
}
