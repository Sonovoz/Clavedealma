<?php

namespace App\Http\Controllers\Storefront;

use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\Designs;
use App\Storefront\Genres;
use App\Storefront\Seo\SeoBuilder;
use App\Storefront\StoreAccess;
use App\Storefront\StoreCatalog;
use App\Storefront\Urls;
use App\Support\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Matriz de Clave de Alma (portada del market). Nada más entrar, un escaparate con
 * fotos reales de los productos (del catálogo, acabados primero). Las tiendas
 * oficiales son el centro: cada tarjeta enseña sus prendas con precio y debajo van
 * las novedades de todas las tiendas. Se rellena con las tiendas publicadas; el equipo ve también las
 * ocultas, marcadas. Precios y rebajas salen de StoreCatalog (la plantilla no calcula).
 */
class MarketController
{
    /** Prendas que enseña cada tarjeta de tienda. */
    public const STORE_PRODUCTS = 3;

    /** Artículos de la sección «Novedades». */
    public const LATEST = 8;

    /** Fotos de producto del escaparate de la portada (primera pantalla). */
    public const SHOWCASE = 6;

    public function __invoke(Request $request, StoreCatalog $catalog): View
    {
        $staff = StoreAccess::isStaff($request->user());
        $latest = [];

        $stores = Store::query()
            ->when(! $staff, fn ($q) => $q->where('status', StoreStatus::Published))
            ->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [StoreStatus::Published->value])
            ->orderBy('published_at')
            ->orderBy('name')
            ->get()
            ->map(function (Store $store) use ($catalog, &$latest): array {
                $design = Designs::resolve($store->design);
                $collections = $catalog->collections($store)->pluck('name')->all();
                $cards = $catalog->cards($store);
                $url = Urls::home($store);

                foreach ($cards as $card) {
                    $latest[] = $card + ['store' => $store->name, 'store_url' => $url];
                }

                // Las prendas con foto primero; dentro de eso, el orden de la tienda.
                $withPhoto = array_values(array_filter($cards, fn (array $c): bool => $c['image'] !== null && ! $c['sold_out']));

                return [
                    'name' => $store->name,
                    'subdomain' => $store->subdomain,
                    'url' => $url,
                    // Dirección tal como se ve (ADR 0013): clavedealma.es/<clave>.
                    'address' => preg_replace('#^https?://(www\.)?#', '', rtrim($url, '/')),
                    // Foto de la tarjeta: resources/designs/<diseño>/tarjeta.webp, si el diseño la tiene.
                    'image' => is_file(resource_path("designs/{$design}/tarjeta.webp")) ? Urls::designAsset($design, 'tarjeta.webp') : null,
                    'ficha' => $collections === [] ? ($store->tagline ?? 'Tienda oficial') : 'Tienda oficial · '.implode(' · ', $collections),
                    'genres' => implode(' ', (array) ($store->theme['genres'] ?? [])),
                    'count' => count($cards),
                    'from' => $cards === [] ? null : Money::fromCents(min(array_column($cards, 'price_cents')))->format(),
                    'products' => array_slice($withPhoto, 0, self::STORE_PRODUCTS),
                    'hidden' => $store->status !== StoreStatus::Published,
                    'status' => $store->status->label(),
                ];
            })
            ->all();

        // Acabados primero (venta directa, ADR 0033); dentro, lo más reciente.
        usort($latest, fn (array $a, array $b): int => [$b['finished'], $b['published'], $a['name']] <=> [$a['finished'], $a['published'], $b['name']]);
        // Variedad: primero un artículo por diseño (mismo nombre en otra prenda va después).
        $seen = [];
        $first = $rest = [];
        foreach ($latest as $card) {
            $key = $card['store'].'|'.$card['name'];
            isset($seen[$key]) ? $rest[] = $card : $first[] = $card;
            $seen[$key] = true;
        }
        $latest = array_merge($first, $rest);

        // Escaparate de la portada: fotos reales del catálogo, nunca imágenes sueltas.
        // Solo piezas con foto y a la venta; acabados primero y un diseño de cada.
        $showcase = array_slice(array_values(array_filter(
            $latest,
            fn (array $c): bool => $c['image'] !== null && ! $c['sold_out'],
        )), 0, self::SHOWCASE);

        // Filtro por estilo: solo los estilos que tiene alguna tienda, y solo si hay más de uno.
        $present = array_unique(array_merge(...array_map(fn (array $s): array => explode(' ', $s['genres']), $stores ?: [['genres' => '']])));
        $genres = array_intersect_key(Genres::ALL, array_flip($present));

        return view('storefront.market', [
            'seo' => app(SeoBuilder::class)->market(array_values(array_filter($stores, fn (array $s): bool => ! $s['hidden']))),
            'stores' => $stores,
            'latest' => array_slice($latest, 0, self::LATEST),
            'showcase' => $showcase,
            'genres' => count($genres) > 1 ? $genres : [],
            'staff' => $staff,
        ]);
    }
}
