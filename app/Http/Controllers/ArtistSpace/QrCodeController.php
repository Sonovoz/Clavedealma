<?php

namespace App\Http\Controllers\ArtistSpace;

use BaconQrCode\Renderer\GDLibRenderer;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

/**
 * Código QR de un enlace de Clave de Alma (ADR 0032), en SVG (para imprenta: no pierde
 * calidad) o PNG (para redes). La dirección va firmada y solo admite enlaces de la web,
 * así nadie usa esto para fabricar QR que lleven a otro sitio.
 */
class QrCodeController
{
    public function __invoke(Request $request): Response
    {
        $url = (string) $request->query('url', '');
        abort_unless(self::allowed($url), 404);

        $png = $request->query('format') === 'png' && self::canPng();
        $content = $png
            ? (new Writer(new GDLibRenderer(1024, 2)))->writeString($url)
            : (new Writer(new ImageRenderer(new RendererStyle(800, 2), new SvgImageBackEnd)))->writeString($url);

        $name = 'qr-'.Str::slug((string) parse_url($url, PHP_URL_PATH) ?: 'clavedealma').($png ? '.png' : '.svg');
        $headers = [
            'Content-Type' => $png ? 'image/png' : 'image/svg+xml',
            'Cache-Control' => 'private, max-age=86400',
            'X-Content-Type-Options' => 'nosniff',
        ];
        if ($request->boolean('download')) {
            $headers['Content-Disposition'] = 'attachment; filename="'.$name.'"';
        }

        return response($content, 200, $headers);
    }

    public static function allowed(string $url): bool
    {
        $base = rtrim((string) config('app.url'), '/');

        return $url !== '' && strlen($url) <= 600 && ($url === $base || str_starts_with($url, $base.'/') || str_starts_with($url, $base.'?'));
    }

    /** PNG solo si el servidor tiene GD; si no, el SVG sirve para todo. */
    public static function canPng(): bool
    {
        return extension_loaded('gd') && function_exists('gd_info');
    }
}
