<?php

namespace App\Support;

class Stylesheet
{
    /**
     * The address of a stylesheet in public/, changing whenever the file does so an old copy is never reused.
     * On the phone `asset()` points at /_assets, which the app shell reads straight from disk without starting PHP.
     */
    public static function url(string $path): string
    {
        return asset($path).'?v='.(@filemtime(public_path($path)) ?: 0);
    }
}
