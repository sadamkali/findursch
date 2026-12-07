<?php

namespace App\Http\Controllers;

use Illuminate\Http\Response;
use Illuminate\Support\Facades\File;

class PreloaderBaseImageController extends Controller
{
    public function __invoke(): Response
    {
        $parts = glob(resource_path('preloader-base64/*.b64')) ?: [];
        sort($parts, SORT_STRING);

        abort_unless(count($parts) === 35, 500, 'The preloader artwork is incomplete.');

        $base64 = '';
        foreach ($parts as $part) {
            $base64 .= trim((string) File::get($part));
        }

        abort_unless(strlen($base64) === 52280, 500, 'The preloader artwork has an invalid length.');

        $image = base64_decode($base64, true);

        abort_unless(
            is_string($image)
            && strlen($image) === 39210
            && substr($image, 0, 4) === 'RIFF'
            && substr($image, 8, 4) === 'WEBP',
            500,
            'The preloader artwork could not be decoded.'
        );

        return response($image, 200, [
            'Content-Type' => 'image/webp',
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
