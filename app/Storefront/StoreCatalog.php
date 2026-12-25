<?php

namespace App\Storefront;

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Domain\SizeScale;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Collection;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Catalog\Infrastructure\Models\ProductImage;
use App\Modules\Catalog\Infrastructure\Models\ProductVariant;
use App\Modules\Inventory\Contracts\StockAvailability;
use App\Modules\Orders\Contracts\OrderStatus;
use App\Modules\Orders\Infrastructure\Models\OrderLine;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Support\Money;
use Illuminate\Support\Collection as LaravelCollection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Lectura del catálogo para la pasarela de productos: solo artículos publicados
 * (el equipo puede previsualizar la ficha de un borrador). Devuelve datos listos
 * para pintar; ninguna plantilla calcula precios ni rebajas por su cuenta.
 *
 * @phpstan-type Card array{name: string, reference: ?string, url: string, image: ?string, hover: ?string, price: string, price_cents: int, finished: bool, published: int, sold: int, sold_out: bool, person: bool, discount: ?array{before: string, percent: int}, colors: list<array{name: string, hex: ?string, swatch: ?string}>, collections: list<string>, garment: ?string, type: string}
 */
class StoreCatalog
{
    /** Lo que se vende primero (ADR 0035): tipos de prenda que abren la portada y las tiendas. */
    public const LEAD_TYPES = ['camiseta', 'polo'];

    /** Prendas de «Comprar el look», contando la de la ficha (ADR 0036). */
    public const LOOK = 3;

    /**
     * Colecciones con al menos un artículo publicado, en su orden.
     *
     * @return LaravelCollection<int, Collection>
     */
    public function collections(Store $store): LaravelCollection
    {
        return Collection::query()
            ->where('store_id', $store->id)
            ->whereHas('products', fn ($q) => $q->where('status', ProductStatus::Published))
            ->orderBy('position')
            ->get();
    }

    /**
     * @return list<Card>
     */
    public function cards(Store $store, ?Collection $collection = null): array
    {
        $products = Product::query()
            ->where('store_id', $store->id)
            ->where('status', ProductStatus::Published)
            ->when($collection, fn ($q) => $q->whereHas('collections', fn ($c) => $c->whereKey($collection?->id)))
            ->with([
                'images',
                'variants' => fn ($q) => $q->where('active', true),
                'collections' => fn ($q) => $q->orderBy('position'),
                'baseGarment',
            ])
            ->get();

        // Productos acabados primero (venta directa, ADR 0033); dentro, camisetas y polos
        // por delante (ADR 0035), y dentro de cada grupo lo que tiene foto con persona (ADR 0039);
        // después, el orden de colecciones.
        $order = fn (Product $p): array => [
            $p->finished ? 0 : 1,
            in_array($this->type($p), self::LEAD_TYPES, true) ? 0 : 1,
            $p->images->contains('with_person', true) ? 0 : 1,
            (int) ($p->collections->min('position') ?? 999),
            (int) ($p->collections->first()?->getAttribute('pivot')?->getAttribute('position') ?? 999),
            $p->id,
        ];

        $sold = $this->unitsSold($products->modelKeys());
        $limits = app(StockAvailability::class)->productLimits($products->modelKeys());

        return $products
            ->sortBy(fn (Product $p): array => $order($p))
            ->values()
            ->map(fn (Product $p): array => $this->card($store, $p, $sold[$p->id] ?? 0, ($limits[$p->id] ?? null) === 0))
            ->all();
    }

    /**
     * «También te puede gustar»: de la misma tienda, primero los productos acabados
     * (ADR 0033) y los que tienen foto con persona, luego los que comparten colección, y los más vendidos antes.
     *
     * @param  list<Card>  $cards  tarjetas de la tienda
     * @param  list<string>  $except  direcciones que ya salen en la ficha («Comprar el look»)
     * @return list<Card>
     */
    public function related(Store $store, Product $product, array $cards, array $except = [], int $limit = 4): array
    {
        $collections = $product->collections->pluck('slug')->all();
        $except[] = Urls::product($store, $product->slug);

        return collect($cards)
            ->reject(fn (array $c): bool => in_array($c['url'], $except, true))
            ->sortBy(fn (array $c): array => [$c['finished'] ? 0 : 1, $c['person'] ? 0 : 1, array_intersect($c['collections'], $collections) === [] ? 1 : 0, -$c['sold'], -$c['published']])
            ->take($limit)
            ->values()
            ->all();
    }

    /**
     * «Comprar el look» (ADR 0036): el artículo y hasta dos prendas distintas de su misma
     * colección, primero las del mismo diseño y las acabadas. Vacío si no hay con qué combinar
     * o si el artículo no se puede comprar.
     *
     * @param  list<Card>  $cards  tarjetas de la tienda
     * @return list<array{name: string, url: string, image: ?string, garment: ?string, price: string, discount: ?array{before: string, percent: int}, options: list<array{id: int, label: string}>}>
     */
    public function look(Store $store, Product $product, array $cards): array
    {
        $byUrl = array_column($cards, null, 'url');
        $current = $byUrl[Urls::product($store, $product->slug)] ?? null;
        if ($current === null || $current['sold_out'] || $current['image'] === null) {
            return [];
        }

        $words = $this->designWords($store, $current);
        $candidates = collect($cards)
            ->reject(fn (array $c): bool => $c['url'] === $current['url'] || $c['sold_out'] || $c['image'] === null)
            ->filter(fn (array $c): bool => array_intersect($c['collections'], $current['collections']) !== [])
            ->sortBy(fn (array $c): array => [-count(array_intersect($this->designWords($store, $c), $words)), $c['finished'] ? 0 : 1]);

        // Una prenda de cada tipo; camiseta y polo cuentan como la misma.
        $kind = fn (array $c): string => in_array($c['type'], self::LEAD_TYPES, true) ? self::LEAD_TYPES[0] : $c['type'];
        $look = [$kind($current) => $current];
        foreach ($candidates as $card) {
            $look[$kind($card)] ??= $card;
            if (count($look) === self::LOOK) {
                break;
            }
        }
        if (count($look) < 2) {
            return [];
        }

        $products = Product::query()->where('store_id', $store->id)
            ->whereIn('slug', array_map(fn (array $c): string => Str::afterLast($c['url'], '/'), array_values($look)))
            ->with(['variants' => fn ($q) => $q->where('active', true)])
            ->get()->keyBy(fn (Product $p): string => Urls::product($store, $p->slug));

        $items = [];
        foreach ($look as $card) {
            $options = $this->lookOptions($products->get($card['url']));
            if ($options !== []) {
                $items[] = ['options' => $options] + array_intersect_key($card, array_flip(['name', 'url', 'image', 'garment', 'price', 'discount']));
            }
        }

        return count($items) < 2 ? [] : $items;
    }

    /**
     * Tallas (y color, si hay varios) de una prenda del look; con su precio cuando no es el de la prenda.
     *
     * @return list<array{id: int, label: string}>
     */
    private function lookOptions(?Product $product): array
    {
        if ($product === null) {
            return [];
        }
        $variants = $product->variants;
        $order = array_flip(array_map(strval(...), SizeScale::sort($variants->pluck('size')->unique()->values()->all())));
        $manyColors = $variants->pluck('color')->unique()->count() > 1;

        return $variants
            ->sortBy(fn (ProductVariant $v): array => [$manyColors ? (string) $v->color : '', $order[(string) $v->size] ?? 0])
            ->map(fn (ProductVariant $v): array => [
                'id' => $v->id,
                'label' => implode(' · ', array_filter([
                    $v->size ?? 'Talla única',
                    $manyColors ? $v->color : null,
                    $v->price_cents !== null && $v->price_cents !== $product->price_cents ? Money::fromCents($v->price_cents)->format() : null,
                ])),
            ])->values()->all();
    }

    /**
     * Palabras que identifican el diseño: las del nombre, sin la prenda ni el artista.
     *
     * @param  Card  $card
     * @return list<string>
     */
    private function designWords(Store $store, array $card): array
    {
        $words = fn (string $text): array => array_filter(explode('-', Str::slug($text)), fn (string $w): bool => strlen($w) > 3);

        return array_values(array_diff($words($card['name']), $words($store->name), $words((string) $card['garment'])));
    }

    /**
     * Unidades vendidas por artículo (pedidos cobrados): para «Ordenar por popularidad».
     *
     * @param  list<int>  $productIds
     * @return array<int, int>
     */
    private function unitsSold(array $productIds): array
    {
        if ($productIds === []) {
            return [];
        }

        return OrderLine::query()
            ->whereIn('product_id', $productIds)
            ->whereHas('order', fn ($q) => $q->whereNotNull('paid_at')->where('status', '!=', OrderStatus::Cancelled))
            ->selectRaw('product_id, SUM(quantity) as units')
            ->groupBy('product_id')
            ->pluck('units', 'product_id')
            ->map(fn ($u): int => (int) $u)
            ->all();
    }

    /**
     * @return Card
     */
    private function card(Store $store, Product $product, int $sold = 0, bool $soldOut = false): array
    {
        $photos = $product->images->where('is_swatch', false)->values();
        $first = $product->variants->first(fn (ProductVariant $v): bool => $v->price_cents === null) ?? $product->variants->first();
        $discount = $first?->discount();

        return [
            'name' => $product->name,
            'reference' => $product->reference,
            'url' => Urls::product($store, $product->slug),
            'image' => $this->url($photos->get(0)?->path),
            'hover' => $this->url($photos->get(1)?->path),
            'price' => Money::fromCents($product->price_cents)->format(),
            'price_cents' => $product->price_cents,
            'finished' => $product->finished,
            'published' => (int) ($product->published_at?->getTimestamp() ?? $product->created_at?->getTimestamp() ?? 0),
            'sold' => $sold,
            'sold_out' => $soldOut,
            'person' => (bool) $photos->get(0)?->with_person,
            'discount' => $discount === null ? null : ['before' => Money::fromCents($discount['cents'])->format(), 'percent' => $discount['percent']],
            'colors' => $this->colors($product),
            'collections' => $product->collections->pluck('slug')->all(),
            'garment' => $product->baseGarment?->name,
            'type' => $this->type($product),
        ];
    }

    /** Tipo de prenda: primera palabra de la prenda base (camiseta, polo, sudadera, gorra…). */
    private function type(Product $product): string
    {
        return $product->baseGarment === null ? 'otros' : Str::slug(Str::before($product->baseGarment->name.' ', ' '));
    }

    /**
     * Ficha completa de un artículo, o null si no existe o no se puede ver.
     *
     * @return array<string, mixed>|null
     */
    public function product(Store $store, string $slug, bool $staff): ?array
    {
        $product = Product::query()
            ->where('store_id', $store->id)
            ->where('slug', $slug)
            ->when(! $staff, fn ($q) => $q->where('status', ProductStatus::Published))
            ->with(['images', 'variants' => fn ($q) => $q->where('active', true), 'collections'])
            ->first();
        if ($product === null) {
            return null;
        }

        $garment = $product->base_garment_id === null ? null : BaseGarment::query()->with('sizes')->find($product->base_garment_id);
        // Inventario por producto (ADR 0022): null = sin límite (bajo pedido); 0 = agotado.
        $limit = app(StockAvailability::class)->productLimits([$product->id])[$product->id] ?? null;
        $soldOut = $limit !== null && $limit < 1;

        $variants = $product->variants->map(function (ProductVariant $v) use ($product, $limit, $soldOut): array {
            $cents = $v->price_cents ?? $product->price_cents;
            $discount = $v->discount();

            return [
                'id' => $v->id,
                'sku' => $v->sku,
                'size' => $v->size,
                'color' => $v->color,
                'price' => Money::fromCents($cents)->format(),
                'price_cents' => $cents,
                'before' => $discount === null ? null : Money::fromCents($discount['cents'])->format(),
                'percent' => $discount['percent'] ?? null,
                'available' => ! $soldOut,
                'limited' => $soldOut ? null : $limit,
                // Se fabrica al pedirla: todo lo que no tiene cantidad limitada.
                'made_to_order' => $limit === null,
            ];
        })->values()->all();

        $sizes = SizeScale::sort(array_values(array_unique(array_map(fn (array $v): ?string => $v['size'], $variants))));
        $first = $variants[0] ?? null;

        return [
            'model' => $product,
            'name' => $product->name,
            'reference' => $product->reference,
            'status' => $product->status,
            'sold_out' => $soldOut,
            'description' => $product->description === null ? null : Str::sanitizeHtml($product->description),
            'model_info' => $product->model_info,
            'lead_time' => $product->leadTime()->label(),
            'ready_in' => $product->leadTime()->readyLabel(),
            'finished' => $product->finished,
            'personalized' => (bool) $product->getAttribute('personalized'),
            'price' => $first['price'] ?? Money::fromCents($product->price_cents)->format(),
            'before' => $first['before'] ?? null,
            'percent' => $first['percent'] ?? null,
            'variants' => $variants,
            'sizes' => array_values(array_filter($sizes, fn (?string $s): bool => $s !== null)),
            'colors' => $this->colors($product),
            'images' => $product->images->where('is_swatch', false)->map(fn (ProductImage $i): array => [
                'url' => $this->url($i->path),
                'alt' => $i->getAttribute('alt') ?: $product->name,
                'color' => $i->color,
            ])->values()->all(),
            'collections' => $product->collections->map(fn (Collection $c): array => ['name' => $c->name, 'url' => Urls::collection($store, $c->slug)])->all(),
            'garment' => $garment === null ? null : [
                'name' => $garment->name,
                'material' => $garment->getAttribute('material'),
                'composition' => $garment->composition,
                'fit' => $garment->fit,
                'care' => $garment->care,
                'origin' => $garment->origin_country,
                'note' => $garment->size_guide_note,
                'sizes' => $garment->sizes->map(fn ($s): array => [
                    'size' => $s->size,
                    'chest' => $this->cm($s->chest_cm),
                    'length' => $this->cm($s->length_cm),
                    'sleeve' => $this->cm($s->sleeve_cm),
                ])->all(),
            ],
        ];
    }

    /**
     * Colores del artículo en su orden, con la foto de muestra de tejido si la hay.
     *
     * @return list<array{name: string, hex: ?string, swatch: ?string}>
     */
    private function colors(Product $product): array
    {
        $colors = [];
        foreach ($product->variants as $variant) {
            if ($variant->color === null || isset($colors[Str::lower($variant->color)])) {
                continue;
            }
            $swatch = $product->images->first(fn (ProductImage $i): bool => $i->is_swatch && Str::lower((string) $i->color) === Str::lower((string) $variant->color));
            $colors[Str::lower($variant->color)] = [
                'name' => $variant->color,
                'hex' => $variant->getAttribute('color_hex'),
                'swatch' => $this->url($swatch?->path),
            ];
        }

        return array_values($colors);
    }

    private function url(?string $path): ?string
    {
        return $path === null ? null : Storage::disk('public')->url($path);
    }

    private function cm(?string $value): ?string
    {
        return $value === null ? null : rtrim(rtrim(str_replace('.', ',', $value), '0'), ',');
    }
}
