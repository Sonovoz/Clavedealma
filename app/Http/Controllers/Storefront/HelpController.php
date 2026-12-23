<?php

namespace App\Http\Controllers\Storefront;

use App\Platform\Legal\LegalGenerator;
use App\Storefront\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;

/**
 * Ayuda (/ayuda): envíos, fabricación, devoluciones y pago en lenguaje claro. Las tarifas
 * y destinos son los del panel, los mismos que usan los textos legales.
 */
class HelpController
{
    public function __invoke(LegalGenerator $legal, SeoBuilder $seo): View
    {
        return view('storefront.help', [
            'shipping' => $legal->shipping(),
            'seo' => $seo->help(),
        ]);
    }
}
