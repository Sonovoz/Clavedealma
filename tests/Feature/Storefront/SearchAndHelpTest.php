<?php

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\ProductSearch;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->withoutVite();
});

function prendaBuscable(Store $store, string $name, string $garment, string $color, ProductStatus $status = ProductStatus::Published): Product
{
    $base = BaseGarment::factory()->create(['store_id' => $store->id, 'name' => $garment]);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => $name, 'base_garment_id' => $base->id, 'status' => $status]);
    $product->variants()->create(['sku' => 'B-'.$product->id, 'size' => 'M', 'color' => $color]);

    return $product;
}

it('busca prendas de todas las tiendas publicadas, sin tildes, en plural y por color o artista', function () {
    $luna = Store::factory()->create(['subdomain' => 'luna', 'name' => 'Luna Bruma', 'status' => StoreStatus::Published]);
    $rio = Store::factory()->create(['subdomain' => 'rio', 'name' => 'Río Sur', 'status' => StoreStatus::Published]);
    $hidden = Store::factory()->create(['subdomain' => 'oculta', 'name' => 'Oculta', 'status' => StoreStatus::Hidden]);
    prendaBuscable($luna, 'Compás', 'Camiseta oversize', 'Negro');
    prendaBuscable($rio, 'Marea', 'Sudadera de felpa', 'Blanco');
    prendaBuscable($luna, 'Borrador lunar', 'Camiseta oversize', 'Negro', ProductStatus::Draft);
    prendaBuscable($hidden, 'Secreta', 'Camiseta oversize', 'Negro');

    $names = fn (string $q): array => array_column(app(ProductSearch::class)->find($q), 'name');

    expect($names('camisetas negras'))->toBe(['Compás'])
        ->and($names('COMPAS'))->toBe(['Compás'])
        ->and($names('sudadera de rio'))->toBe(['Marea'])
        ->and($names('luna'))->toBe(['Compás'])
        ->and($names('camiseta blanca'))->toBe([])
        ->and($names('secreta'))->toBe([])
        ->and($names('  '))->toBe([]);

    $this->get(route('search', ['q' => 'camisetas']))->assertOk()
        ->assertSee('1 prenda para «camisetas»')->assertSee('Compás')
        ->assertDontSee('Borrador lunar')->assertDontSee('Secreta')
        ->assertSee('noindex', false);
});

it('sin resultados sugiere prendas que sí existen, y aguanta búsquedas raras', function () {
    $store = Store::factory()->create(['subdomain' => 'luna', 'name' => 'Luna Bruma', 'status' => StoreStatus::Published]);
    prendaBuscable($store, 'Compás', 'Camiseta oversize', 'Negro');

    $this->get('/buscar?q=paraguas')->assertOk()->assertSee('No hay prendas para «paraguas»')->assertSee(route('search', ['q' => 'Camiseta']), false);
    $this->get('/buscar')->assertOk()->assertSee('Búsquedas sugeridas', false);
    $this->get('/buscar?q[]=x')->assertOk();
    $this->get('/buscar?q='.urlencode('<script>alert(1)</script>'))->assertOk()->assertDontSee('<script>alert(1)', false);
    $this->get('/buscar?q='.str_repeat('a', 500))->assertOk();
});

it('la ayuda explica envíos, fabricación, devoluciones y pago, y sale en el mapa del sitio', function () {
    $this->get(route('help'))->assertOk()
        ->assertSee('id="envios"', false)->assertSee('id="fabricacion"', false)->assertSee('id="devoluciones"', false)->assertSee('id="pago"', false)
        ->assertSee('14 días naturales desde la entrega');
    $this->get('/sitemap.xml')->assertSee(route('help'));
});

it('la portada no enseña datos de ejemplo ni formularios que no guardan nada, y sus enlaces de ayuda funcionan', function () {
    $html = $this->get('/')->assertOk()->getContent();

    expect($html)->not->toContain('de ejemplo')->not->toContain('/ 100')->not->toContain('plazas')
        ->not->toContain('id="form-club"')->not->toContain('id="form-news"')->not->toContain('aria-label="Buscar"><svg')
        ->toContain(route('search'))->toContain(route('help').'#envios')->toContain(route('help').'#devoluciones')
        ->toContain(route('legal', 'aviso-legal'));
});
