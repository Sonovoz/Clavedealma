<?php

namespace App\Http\Controllers\Storefront;

use App\Storefront\Seo\SeoBuilder;
use BaconQrCode\Renderer\Image\SvgImageBackEnd;
use BaconQrCode\Renderer\ImageRenderer;
use BaconQrCode\Renderer\RendererStyle\RendererStyle;
use BaconQrCode\Writer;
use Illuminate\Contracts\View\View;

/** Páginas de Clave de Alma fuera de la portada (ADR 0037): «Cómo trabajamos», The Club, «Clava tu nombre» (ADR 0041) y cómo instalar la app (ADR 0040). */
class BrandController
{
    public function __construct(private readonly SeoBuilder $seo) {}

    public function about(): View
    {
        return view('storefront.about', ['seo' => $this->seo->about()]);
    }

    public function club(): View
    {
        return view('storefront.club', ['seo' => $this->seo->club()]);
    }

    public function yourName(): View
    {
        return view('storefront.your-name', ['seo' => $this->seo->yourName()]);
    }

    public function app(): View
    {
        $svg = (new Writer(new ImageRenderer(new RendererStyle(420, 2), new SvgImageBackEnd)))->writeString(route('app'));

        return view('storefront.app', [
            'seo' => $this->seo->app(),
            'qr' => str_replace('<svg ', '<svg role="img" aria-label="Código QR de esta página" ', substr($svg, (int) strpos($svg, '<svg'))),
        ]);
    }
}
