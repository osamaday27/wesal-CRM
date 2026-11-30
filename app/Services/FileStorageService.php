<?php

namespace App\Services;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Stores user uploads on the private "local" disk under a random name,
 * so files can only be served through authorized controller actions.
 */
class FileStorageService
{
    public const DISK = 'local';

    public function store(UploadedFile $file, string $directory): string
    {
        $name = now()->format('Ymd_His') . '_' . Str::random(16) . '.' . strtolower($file->getClientOriginalExtension() ?: $file->extension());

        return $file->storeAs($directory . '/' . now()->format('Y/m'), $name, self::DISK);
    }

    public function delete(?string $path): void
    {
        if ($path && Storage::disk(self::DISK)->exists($path)) {
            Storage::disk(self::DISK)->delete($path);
        }
    }

    /** Resolves a stored path on the private disk, falling back to the legacy public disk. */
    public function locate(?string $path): ?array
    {
        if (! $path) {
            return null;
        }

        foreach ([self::DISK, 'public'] as $disk) {
            if (Storage::disk($disk)->exists($path)) {
                return [$disk, $path];
            }
        }

        return null;
    }
}
