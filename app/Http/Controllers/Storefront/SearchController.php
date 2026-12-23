<?php

namespace App\Http\Controllers\Storefront;

use App\Storefront\ProductSearch;
use App\Storefront\Seo\SeoBuilder;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

/** Buscador (/buscar?q=…): prendas de todas las tiendas publicadas. Nunca se indexa. */
class SearchController
{
    public function __invoke(Request $request, ProductSearch $search, SeoBuilder $seo): View
    {
        $raw = $request->query('q');
        $query = is_string($raw) ? trim(Str::limit($raw, ProductSearch::MAX_LENGTH, '')) : '';

        return view('storefront.search', [
            'query' => $query,
            'cards' => $search->find($query),
            'suggestions' => $search->suggestions(),
            'seo' => $seo->checkout($query === '' ? 'Buscar' : 'Buscar «'.$query.'»'),
        ]);
    }
}
