<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Image paths are stored relative to the public/ folder, for example
 * "images/demo/covers/valorant.webp" for bundled demo covers or
 * "storage/uploads/products/x.webp" for admin uploads.
 *
 * Building the URL with asset() keeps images working when the app lives in a
 * sub folder such as http://localhost/opentopup/public on XAMPP.
 */
class PublicImage
{
    private const UPLOAD_PREFIX = 'storage/';

    public static function url(?string $path): ?string
    {
        if (blank($path)) {
            return null;
        }

        if (Str::startsWith($path, ['https://', 'http://'])) {
            return $path;
        }

        return asset($path);
    }

    public static function store(UploadedFile $file, string $folder): string
    {
        // Random names, so an uploaded file name can never steer the path.
        $stored = $file->storePublicly('uploads/'.$folder, 'public');

        return self::UPLOAD_PREFIX.$stored;
    }

    /**
     * Only uploads are deleted. Bundled demo images stay in place.
     */
    public static function delete(?string $path): void
    {
        if (blank($path) || ! Str::startsWith($path, self::UPLOAD_PREFIX.'uploads/')) {
            return;
        }

        Storage::disk('public')->delete(Str::after($path, self::UPLOAD_PREFIX));
    }

    /**
     * Store a new upload and remove the file it replaces.
     */
    public static function replace(?UploadedFile $file, ?string $current, string $folder): ?string
    {
        if ($file === null) {
            return $current;
        }

        self::delete($current);

        return self::store($file, $folder);
    }
}
