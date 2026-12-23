<?php

namespace App\Http\Controllers\Storefront;

use App\Storefront\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;

/** Páginas de Clave de Alma fuera de la portada (ADR 0037): «Cómo trabajamos» y The Club. */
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
}
