<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Throwable;

class MediaStorage
{
    public static function spacesConfigured(): bool
    {
        return ! empty(config('filesystems.disks.spaces.key'))
            && ! empty(config('filesystems.disks.spaces.secret'))
            && ! empty(config('filesystems.disks.spaces.bucket'));
    }

    public static function publicDisk(): string
    {
        return self::spacesConfigured() ? 'spaces' : 'public';
    }

    public static function privateDisk(): string
    {
        return self::spacesConfigured() ? 'spaces' : 'local';
    }

    public static function storePublic(UploadedFile $file, string $directory): string
    {
        $disk = self::publicDisk();

        if ($disk === 'spaces') {
            $path = $file->storePublicly($directory, 'spaces');
            if ($path !== false) {
                return $path;
            }
        }

        return $file->store($directory, 'public');
    }

    /**
     * @return array{path: string, disk: string}
     */
    public static function storePrivate(UploadedFile $file, string $directory): array
    {
        $disk = self::privateDisk();

        if ($disk === 'spaces') {
            $path = $file->store($directory, 'spaces');
            if ($path !== false) {
                return ['path' => $path, 'disk' => 'spaces'];
            }
        }

        return ['path' => $file->store($directory, 'local'), 'disk' => 'local'];
    }

    public static function publicUrl(?string $path): ?string
    {
        if (! $path) {
            return null;
        }

        if (str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return $path;
        }

        // Preserve any legacy files already stored on local public disk
        try {
            if (Storage::disk('public')->exists($path)) {
                return Storage::disk('public')->url($path);
            }
        } catch (Throwable) {
            // Fall through to Spaces URL resolution
        }

        if (self::spacesConfigured()) {
            $baseUrl = rtrim((string) config('filesystems.disks.spaces.url'), '/');
            $root = trim((string) config('filesystems.disks.spaces.root', 'endeti'), '/');
            $cleanPath = ltrim($path, '/');

            if ($baseUrl !== '') {
                $prefix = $root !== '' ? $root.'/' : '';
                if ($prefix !== '' && str_starts_with($cleanPath, $prefix)) {
                    return $baseUrl.'/'.$cleanPath;
                }

                return $baseUrl.'/'.$prefix.$cleanPath;
            }

            return Storage::disk('spaces')->url($path);
        }

        return Storage::disk('public')->url($path);
    }

    public static function deletePublic(?string $path): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        try {
            if (Storage::disk('public')->exists($path)) {
                Storage::disk('public')->delete($path);
            }
        } catch (Throwable) {
        }

        if (self::spacesConfigured()) {
            try {
                Storage::disk('spaces')->delete($path);
            } catch (Throwable) {
            }
        }
    }

    public static function deletePrivate(?string $path, ?string $disk = null): void
    {
        if (! $path || str_starts_with($path, 'http://') || str_starts_with($path, 'https://')) {
            return;
        }

        $disks = array_values(array_unique(array_filter([$disk, 'local', self::spacesConfigured() ? 'spaces' : null])));

        foreach ($disks as $d) {
            try {
                if (Storage::disk($d)->exists($path)) {
                    Storage::disk($d)->delete($path);
                }
            } catch (Throwable) {
            }
        }
    }

    public static function readStream(string $path, ?string $preferredDisk = null)
    {
        $disks = array_values(array_unique(array_filter([$preferredDisk, self::spacesConfigured() ? 'spaces' : null, 'local', 'public'])));

        foreach ($disks as $d) {
            try {
                if (Storage::disk($d)->exists($path)) {
                    return Storage::disk($d)->readStream($path);
                }
            } catch (Throwable) {
            }
        }

        return null;
    }
}
