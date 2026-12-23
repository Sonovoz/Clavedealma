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
 * Matriz de Clave de Alma (portada del market). Nada más entrar, camisetas y polos en
 * grande (ADR 0035): fotos reales del catálogo, acabados primero. Las tiendas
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

    /** Prendas en grande de la primera pantalla de la portada. */
    public const SHOWCASE = 4;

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
        // Solo piezas con foto y a la venta: camisetas y polos primero (ADR 0035); si no
        // llegan, completan las demás prendas. Dentro, acabados primero y un diseño de cada.
        $onSale = array_values(array_filter($latest, fn (array $c): bool => $c['image'] !== null && ! $c['sold_out']));
        $isLead = fn (array $c): bool => in_array($c['type'], StoreCatalog::LEAD_TYPES, true);
        $showcase = array_slice([
            ...array_filter($onSale, $isLead),
            ...array_filter($onSale, fn (array $c): bool => ! $isLead($c)),
        ], 0, self::SHOWCASE);

        // «Novedades» no repite lo que ya se ha visto arriba mientras haya otras piezas.
        $shown = array_column($showcase, 'url');
        $isShown = fn (array $c): bool => in_array($c['url'], $shown, true);
        $latest = [
            ...array_filter($latest, fn (array $c): bool => ! $isShown($c)),
            ...array_filter($latest, $isShown),
        ];

        // Filtro por estilo: solo los estilos que tiene alguna tienda, y solo si hay más de uno.
        $present = array_unique(array_merge(...array_map(fn (array $s): array => explode(' ', $s['genres']), $stores ?: [['genres' => '']])));
        $genres = array_intersect_key(Genres::ALL, array_flip($present));

        return view('storefront.market', [
            'seo' => app(SeoBuilder::class)->market(array_values(array_filter($stores, fn (array $s): bool => ! $s['hidden']))),
            'stores' => $stores,
            'latest' => array_slice($latest, 0, self::LATEST),
            'showcase' => $showcase,
            'lead' => $this->lead(array_column($onSale, 'type')),
            'genres' => count($genres) > 1 ? $genres : [],
            'staff' => $staff,
        ]);
    }

    /**
     * Titular de la portada según lo que hay de verdad a la venta: «polos» solo se
     * anuncia cuando alguna tienda tiene uno.
     *
     * @param  list<string>  $types
     * @return array{label: string, type: ?string}
     */
    private function lead(array $types): array
    {
        $shirts = in_array('camiseta', $types, true);
        $polos = in_array('polo', $types, true);

        return match (true) {
            $shirts && $polos => ['label' => 'Camisetas y polos', 'type' => null],
            $shirts => ['label' => 'Camisetas', 'type' => 'camiseta'],
            $polos => ['label' => 'Polos', 'type' => 'polo'],
            default => ['label' => 'Ropa', 'type' => null],
        };
    }
}
