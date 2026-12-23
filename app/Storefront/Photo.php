<?php

namespace App\Storefront;

use GdImage;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\HtmlString;

/**
 * Fotos del catálogo a la medida de cada pantalla (ADR 0038). La foto original no se toca:
 * de cada una se guardan copias WebP más pequeñas en storage/miniaturas/<ancho>/<ruta>. Se
 * crean la primera vez que alguien las pide (PhotoController) o antes, con «fotos:miniaturas»;
 * después las sirve el servidor web sin pasar por PHP. Con el disco en S3 se usa la original.
 */
final class Photo
{
    public const WIDTHS = [400, 640, 960, 1400];

    public const FOLDER = 'miniaturas';

    private const QUALITY = 80;

    /** Por encima de esto no se abre la foto: no cabría en la memoria de PHP. */
    private const MAX_PIXELS = 24_000_000;

    /** Atributos «srcset» y «sizes» de una foto del catálogo; vacío si no se pueden hacer copias. */
    public static function attributes(?string $url, string $sizes): HtmlString
    {
        $base = Storage::disk('public')->url('');
        if ($url === null || ! self::available() || ! str_starts_with($url, $base) || preg_match('/\.(webp|jpe?g|png)$/i', $url) !== 1) {
            return new HtmlString('');
        }

        $path = substr($url, strlen($base));
        $srcset = implode(', ', array_map(fn (int $w): string => $base.self::path($w, $path)." {$w}w", self::WIDTHS));

        return new HtmlString('srcset="'.e($srcset).'" sizes="'.e($sizes).'"');
    }

    /** Ruta de la copia: siempre WebP. */
    public static function path(int $width, string $path): string
    {
        return self::FOLDER."/{$width}/".$path.(preg_match('/\.webp$/i', $path) === 1 ? '' : '.webp');
    }

    /** Crea la copia si falta. False si la foto no se puede reducir (se usa la original). */
    public static function make(int $width, string $path): bool
    {
        $disk = Storage::disk('public');
        $target = self::path($width, $path);
        if ($disk->exists($target)) {
            return true;
        }
        if (! self::available() || ! $disk->exists($path)) {
            return false;
        }

        $file = $disk->path($path);
        $size = @getimagesize($file);
        if ($size === false || $size[0] < 1 || $size[0] * $size[1] > self::MAX_PIXELS) {
            return false;
        }
        // Nunca se agranda: una foto pequeña que ya es WebP se queda como está.
        if ($size[0] <= $width && $size[2] === IMAGETYPE_WEBP) {
            return $disk->copy($path, $target);
        }

        $photo = self::open($file, $size[2]);
        if ($photo === null) {
            return false;
        }

        $w = min($width, imagesx($photo));
        $h = max(1, (int) round(imagesy($photo) * $w / imagesx($photo)));
        $small = imagecreatetruecolor(max(1, $w), $h);
        imagealphablending($small, false);
        imagesavealpha($small, true);
        imagecopyresampled($small, $photo, 0, 0, 0, 0, $w, $h, imagesx($photo), imagesy($photo));

        // En dos pasos: dos visitas a la vez nunca ven una copia a medio escribir.
        $disk->makeDirectory(dirname($target));
        $temporary = $disk->path($target).'.'.bin2hex(random_bytes(4)).'.tmp';
        $done = @imagewebp($small, $temporary, self::QUALITY) && @rename($temporary, $disk->path($target));
        if (! $done) {
            @unlink($temporary);
        }

        return $done;
    }

    private static function open(string $file, int $type): ?GdImage
    {
        $photo = match ($type) {
            IMAGETYPE_WEBP => @imagecreatefromwebp($file),
            IMAGETYPE_JPEG => @imagecreatefromjpeg($file),
            IMAGETYPE_PNG => @imagecreatefrompng($file),
            default => false,
        };
        if ($photo === false) {
            return null;
        }
        imagepalettetotruecolor($photo);

        // Las fotos de móvil guardan el giro aparte: sin leerlo saldrían tumbadas.
        if ($type === IMAGETYPE_JPEG) {
            if (! function_exists('exif_read_data')) {
                return null;
            }
            $orientation = (int) ((@exif_read_data($file) ?: [])['Orientation'] ?? 1);
            $degrees = [1 => 0, 3 => 180, 6 => -90, 8 => 90][$orientation] ?? null;
            if ($degrees === null) {
                return null;
            }
            $photo = $degrees === 0 ? $photo : imagerotate($photo, $degrees, 0);
        }

        return $photo === false ? null : $photo;
    }

    private static function available(): bool
    {
        return config('filesystems.disks.public.driver') === 'local' && function_exists('imagewebp') && function_exists('imagecreatefromwebp');
    }
}
