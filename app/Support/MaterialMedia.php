<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;

class MaterialMedia
{
    /** Paths are relative to storage/app/public, never external URLs. */
    public static function url(?string $path, array $extensions): ?string
    {
        if (!$path || !preg_match('~\A(?:[A-Za-z0-9_-]+/)*[A-Za-z0-9_-][A-Za-z0-9_.-]*\.[A-Za-z0-9]+\z~D', $path)
            || !in_array(strtolower(pathinfo($path, PATHINFO_EXTENSION)), $extensions, true)) {
            return null;
        }

        $disk = Storage::disk('public');
        return $disk->exists($path) ? asset('storage/' . $path) : null;
    }
}
