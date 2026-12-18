<?php

namespace App\Http\Controllers;

use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PublicProductImageController extends Controller
{
    public function show(string $path): StreamedResponse
    {
        $segments = explode('/', $path);
        $extension = strtolower(pathinfo($path, PATHINFO_EXTENSION));

        if (
            ! preg_match('#\A(?:products|product-uploads)/[A-Za-z0-9][A-Za-z0-9._/-]*\z#', $path)
            || in_array('..', $segments, true)
            || in_array('.', $segments, true)
            || ! in_array($extension, ['jpg', 'jpeg', 'png', 'webp'], true)
        ) {
            abort(404);
        }

        $disk = Storage::disk('public');

        if (! $disk->exists($path)) {
            abort(404);
        }

        $mimeType = $disk->mimeType($path);

        if (! in_array($mimeType, ['image/jpeg', 'image/png', 'image/webp'], true)) {
            abort(404);
        }

        return $disk->response($path, headers: [
            'Content-Type' => $mimeType,
            'Cache-Control' => 'public, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }
}
