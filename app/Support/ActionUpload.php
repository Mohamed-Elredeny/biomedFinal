<?php

namespace App\Support;

use Illuminate\Http\UploadedFile;

/**
 * Stores a file uploaded through a Nova ACTION.
 *
 * On a resource form Nova stores a File/Image field itself and hands back the
 * path. Inside an action it does not (File::fillForAction just passes the raw
 * upload through), so `$fields->some_file` is an UploadedFile — and writing
 * that straight into a column saved PHP's temp name ("/tmp/phpAbC123"), a file
 * that is gone the moment the request ends. Every attachment added from an
 * action was therefore unopenable.
 *
 * Returns the path on the public disk, ready for asset('storage/' . $path).
 * A string (an already-stored path) is passed through, null stays null.
 */
class ActionUpload
{
    public static function store($file, string $directory): ?string
    {
        if ($file instanceof UploadedFile) {
            return $file->isValid() ? $file->store($directory, 'public') : null;
        }

        return is_string($file) && $file !== '' ? $file : null;
    }

    /** Was this value ever a real stored upload? Temp names were never files we kept. */
    public static function isStoredPath(?string $path): bool
    {
        if (! $path) {
            return false;
        }

        // "/tmp/phpXXXXXX" (Linux) or "C:\...\Temp\phpXXXX.tmp" (Windows)
        return ! preg_match('#(^|[\\\\/])php[A-Za-z0-9]+(\.tmp)?$#', $path);
    }
}
