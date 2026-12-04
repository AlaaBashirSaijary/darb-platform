<?php

namespace App\Http\Controllers;

use App\Models\Image;

class MediaController extends Controller
{
    public function show(string $key)
    {
        $image = Image::where('key', $key)->firstOrFail();

        return response(base64_decode($image->data), 200, [
            'Content-Type' => $image->mime,
            'Cache-Control' => 'public, max-age=31536000, immutable',
            'X-Content-Type-Options' => 'nosniff',
            'Content-Security-Policy' => "default-src 'none'; sandbox",
            'ETag' => '"'.$image->key.'"',
        ]);
    }
}
