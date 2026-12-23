<?php

namespace App\Http\Controllers\Storefront;

use App\Storefront\Photo;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Copia reducida de una foto del catálogo que todavía no existe (ADR 0038): la crea, la guarda
 * y la entrega. La siguiente vez la sirve el servidor web directamente. Solo hay fotos que ya
 * son públicas y solo los anchos de Photo::WIDTHS.
 */
class PhotoController
{
    public function __invoke(string $width, string $path): BinaryFileResponse
    {
        abort_if(str_contains($path, '..') || str_starts_with($path, Photo::FOLDER.'/'), 404);

        $disk = Storage::disk('public');
        // «foto.jpg.webp» es la copia de «foto.jpg»; «foto.webp», la de «foto.webp».
        $original = $disk->exists($path) ? $path : (string) preg_replace('/\.webp$/i', '', $path);
        abort_unless(preg_match('/\.(webp|jpe?g|png)$/i', $original) === 1 && $disk->exists($original), 404);

        $file = Photo::make((int) $width, $original) ? Photo::path((int) $width, $original) : $original;

        return response()->file($disk->path($file), ['Cache-Control' => 'public, max-age=2592000']);
    }
}
