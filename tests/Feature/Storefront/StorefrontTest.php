<?php

use App\Http\Controllers\Storefront\MarketController;
use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Inventory\Application\ConfigureStock;
use App\Modules\Inventory\Contracts\StockStatus;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Domain\Subdomain;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\StoreCatalog;
use App\Storefront\Urls;
use Database\Seeders\FarruquitoSeeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

beforeEach(function () {
    Storage::fake('public');
    $this->withoutVite();
});

function tiendaPublicada(array $attrs = []): Store
{
    $store = Store::factory()->create(array_merge(['subdomain' => 'prueba', 'name' => 'Tienda Prueba', 'status' => StoreStatus::Published], $attrs));
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Camiseta gira', 'reference' => 'PR-01', 'status' => ProductStatus::Published, 'price_cents' => 2990]);
    $product->variants()->create(['sku' => 'PR-01-M-NEGRO', 'size' => 'M', 'color' => 'Negro', 'color_hex' => '#111111']);
    $product->variants()->create(['sku' => 'PR-01-3XL-NEGRO', 'size' => '3XL', 'color' => 'Negro', 'price_cents' => 3290]);
    Product::factory()->create(['store_id' => $store->id, 'name' => 'Borrador secreto', 'status' => ProductStatus::Draft]);

    return $store;
}

it('enseña la tienda publicada con su pasarela en clavedealma.es/<clave>', function () {
    $store = tiendaPublicada();

    expect(Urls::home($store))->toBe(rtrim(config('app.url'), '/').'/prueba');
    $this->get('/prueba')->assertOk()->assertSee('Camiseta gira')->assertSee('29,90')->assertDontSee('Borrador secreto');
    $this->get('/')->assertOk()->assertSee('Tienda Prueba');
});

it('el subdominio y /tienda/<clave> redirigen (301) a la dirección principal, conservando la página', function () {
    tiendaPublicada();
    $base = rtrim(config('app.url'), '/');

    $this->get('http://prueba.'.config('clavedealma.domain').'/')->assertStatus(301)->assertRedirect($base.'/prueba');
    $this->get('http://prueba.'.config('clavedealma.domain').'/p/camiseta-gira?color=negro')->assertStatus(301)->assertRedirect($base.'/prueba/p/camiseta-gira?color=negro');
    $this->get($base.'/tienda/prueba')->assertStatus(301)->assertRedirect($base.'/prueba');
    $this->get($base.'/tienda/prueba/coleccion/gira')->assertStatus(301)->assertRedirect($base.'/prueba/coleccion/gira');
});

it('las palabras reservadas nunca son una tienda', function () {
    expect(Subdomain::isValid('admin'))->toBeFalse()
        ->and(Subdomain::isValid('carrito'))->toBeFalse()
        ->and(Subdomain::isValid('livewire'))->toBeFalse()
        ->and(Subdomain::isValid('farruquito'))->toBeTrue()
        ->and(Subdomain::isValid('admin-flamenco'))->toBeTrue();

    expect(preg_match('#^'.Subdomain::routePattern().'$#', 'admin'))->toBe(0)
        ->and(preg_match('#^'.Subdomain::routePattern().'$#', 'admin-flamenco'))->toBe(1)
        ->and(preg_match('#^'.Subdomain::routePattern().'$#', 'farruquito'))->toBe(1);

    // /admin sigue siendo el panel, no una tienda.
    $this->get('/admin')->assertRedirect();
    $this->get('/sitemap.xml')->assertOk();
});

it('la ficha sigue el formato común: colección, nombre, precio, color, tallas en orden y precio propio de la talla grande', function () {
    $store = tiendaPublicada();
    $slug = Product::where('reference', 'PR-01')->value('slug');

    $this->get(Urls::product($store, $slug))
        ->assertOk()
        ->assertSeeInOrder(['Inicio', 'Tienda Prueba', 'Camiseta gira', 'IVA incluido', 'Color:', 'Negro', 'Talla:', 'M', '3XL', 'Elige una talla'])
        ->assertSee('<strong>Fabricado bajo pedido</strong> · listo en 5–7 días', false)
        ->assertSee('Envío a España y Portugal · Devolución en 14 días')
        ->assertSee('32,90'); // en los datos de la variante 3XL
});

it('los productos acabados salen primero: en la pasarela de la apertura y en la portada del market', function () {
    $store = tiendaPublicada();
    $acabado = Product::factory()->create(['store_id' => $store->id, 'name' => 'Sudadera acabada', 'status' => ProductStatus::Published, 'price_cents' => 6990, 'finished' => true]);
    $acabado->variants()->create(['sku' => 'PR-02-M', 'size' => 'M']);

    $this->get('/prueba')
        ->assertOk()
        ->assertSeeInOrder(['class="sf-band"', 'data-showcase', 'Sudadera acabada', 'Camiseta gira'], false);

    expect(array_column(app(StoreCatalog::class)->cards($store), 'name'))->toBe(['Sudadera acabada', 'Camiseta gira']);
    $this->get('/')->assertSeeInOrder(['id="novedades"', 'Sudadera acabada', 'Camiseta gira'], false);
});

/** La franja de apertura (lo que hay dentro de <header class="sf-band">). */
function franja(string $html): string
{
    return Str::betweenFirst(Str::after($html, '<main'), 'class="sf-band"', '</header>');
}

/** Lo que va justo después de la franja: debe ser la pasarela de productos. */
function trasLaFranja(string $html): string
{
    return ltrim(Str::after(Str::after(Str::after($html, '<main'), 'class="sf-band"'), '</header>'));
}

it('todas las tiendas abren con la franja del artista y, de inmediato, los productos (ADR 0034)', function () {
    tiendaPublicada();
    $html = $this->get('/prueba')->assertOk()->getContent();

    // Plantilla base: lo primero de la página es la franja con el nombre (h1) y justo después, la pasarela.
    expect(Str::before(Str::after($html, '<main'), 'class="sf-band"'))->not->toContain('<section')
        ->and(franja($html))->toContain('<h1')
        ->and(trasLaFranja($html))->toStartWith('<section class="sf-showcase sf-showcase--compact"')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and(substr_count($html, 'data-showcase'))->toBe(1);

    // Farruquito: su portada, en corto, y las 40 piezas debajo; sus secciones van después.
    $this->seed(FarruquitoSeeder::class);
    $farruquito = Store::where('subdomain', 'farruquito')->sole();
    $farruquito->update(['status' => StoreStatus::Published]);
    $html = $this->get(Urls::home($farruquito))->assertOk()->getContent();

    expect(Str::before(Str::after($html, '<main'), 'class="sf-band"'))->not->toContain('<section')
        ->and(franja($html))->toContain('portada--franja')
        ->and(trasLaFranja($html))->toStartWith('<section class="sf-showcase sf-showcase--compact" id="coleccion"')
        ->and(substr_count($html, '<h1'))->toBe(1)
        ->and(strpos($html, 'id="coleccion"'))->toBeLessThan(strpos($html, 'Tres colecciones, un mismo origen'));
});

it('una tienda oculta solo la ve el equipo de catálogo', function () {
    tiendaPublicada(['status' => StoreStatus::Hidden]);

    $this->get('/prueba')->assertNotFound();
    $this->get('/')->assertDontSee('Tienda Prueba');

    $this->actingAs(User::factory()->withRole(Role::Manufacturer)->create())->get('/prueba')->assertNotFound();
    $this->actingAs(User::factory()->withRole(Role::CatalogManager)->create())->get('/prueba')->assertOk()->assertSee('Vista previa para el equipo');
});

it('el equipo puede previsualizar la ficha de un borrador; el público no', function () {
    $store = tiendaPublicada();
    $draft = Product::where('status', ProductStatus::Draft)->sole();

    $this->get(Urls::product($store, $draft->slug))->assertNotFound();
    $this->actingAs(User::factory()->withRole(Role::Superadmin)->create())
        ->get(Urls::product($store, $draft->slug))->assertOk()->assertSee('este artículo está en');
});

it('la tienda Farruquito usa su diseño y sus imágenes no salen mientras está oculta', function () {
    $this->seed(FarruquitoSeeder::class);
    $store = Store::where('subdomain', 'farruquito')->sole();
    $store->update(['status' => StoreStatus::Hidden]);

    expect($store->design)->toBe('farruquito');
    $this->get(Urls::designAsset('farruquito', 'retrato.webp'))->assertNotFound();

    $this->actingAs(User::factory()->withRole(Role::CatalogManager)->create());
    $this->get(Urls::home($store))
        ->assertOk()
        ->assertSee('Tres colecciones, un mismo origen')
        ->assertSee('La esencia')
        ->assertSee(Urls::product($store, Product::where('reference', 'FQ-OS-01')->value('slug')), false);
    $this->get(Urls::designAsset('farruquito', 'retrato.webp'))->assertOk();
    $this->get(Urls::designAsset('farruquito', '../../.env'))->assertNotFound();
    $this->get(Urls::collection($store, 'iconic'))->assertOk()->assertSee('Classic Embroidery');
});

it('la portada gira en torno a las tiendas: prendas con precio, novedades y nada que no sea una tienda', function () {
    $store = tiendaPublicada(['theme' => ['genres' => ['flamenco']]]);
    $url = Urls::product($store, Product::where('reference', 'PR-01')->value('slug'));

    $this->get('/')
        ->assertOk()
        ->assertSeeInOrder(['id="tiendas"', 'Tienda Prueba', 'id="novedades"', 'Camiseta gira', 'id="manifiesto"'], false)
        ->assertSee('1 pieza · desde 29,90 €')
        ->assertSee('Entrar en la tienda')
        ->assertSee($url, false)
        ->assertSee('Ver toda la tienda de Tienda Prueba')
        ->assertDontSee('Borrador secreto')
        // Las tarjetas de ejemplo del prototipo que no eran tiendas ya no están en la rejilla.
        ->assertDontSee('Láminas firmadas')
        // Con un solo estilo no hay filtro.
        ->assertDontSee('Filtrar por estilo');

    Store::factory()->create(['subdomain' => 'otra', 'name' => 'Otra tienda', 'status' => StoreStatus::Published, 'theme' => ['genres' => ['dj']]]);
    $this->get('/')
        ->assertSee('Filtrar por estilo')
        ->assertSee('data-g="dj"', false)
        ->assertDontSee('data-g="latina">', false)
        ->assertSee('Muy pronto, sus primeras piezas');
});

it('la portada abre con fotos reales del catálogo en las pantallas: acabados primero, sin agotados ni piezas sin foto (ADR 0039)', function () {
    $store = tiendaPublicada();
    $camiseta = Product::where('reference', 'PR-01')->sole();
    $camiseta->images()->create(['path' => 'products/prueba/camiseta.webp', 'alt' => 'Camiseta']);
    $acabado = Product::factory()->create(['store_id' => $store->id, 'name' => 'Sudadera acabada', 'status' => ProductStatus::Published, 'price_cents' => 6990, 'finished' => true]);
    $acabado->images()->create(['path' => 'products/prueba/sudadera.webp', 'alt' => 'Sudadera']);
    $agotada = Product::factory()->create(['store_id' => $store->id, 'name' => 'Gorra agotada', 'status' => ProductStatus::Published]);
    $agotada->images()->create(['path' => 'products/prueba/gorra.webp', 'alt' => 'Gorra']);
    app(ConfigureStock::class)($agotada->id, StockStatus::OutOfStock, false);
    Product::factory()->create(['store_id' => $store->id, 'name' => 'Tote sin foto', 'status' => ProductStatus::Published]);

    $html = $this->get('/')->assertOk()->getContent();
    $escaparate = Str::betweenFirst($html, '<ul class="pantallas"', '</ul>');

    expect($escaparate)->toContain(Urls::product($store, $acabado->slug))
        ->and($escaparate)->toContain('69,90')
        ->and(strpos($escaparate, 'Sudadera acabada'))->toBeLessThan(strpos($escaparate, 'Camiseta gira'))
        ->and($escaparate)->not->toContain('Gorra agotada')
        ->and($escaparate)->not->toContain('Tote sin foto')
        ->and($escaparate)->not->toContain('Borrador secreto');
});

/** Artículo publicado con foto y prenda base. */
function prenda(Store $store, string $name, string $garment, array $attrs = []): Product
{
    $base = BaseGarment::query()->firstOrCreate(['store_id' => $store->id, 'name' => $garment], ['code' => Str::upper(Str::slug($garment))]);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => $name, 'base_garment_id' => $base->id, 'status' => ProductStatus::Published, ...$attrs]);
    $product->images()->create(['path' => 'products/prueba/'.Str::slug($name).'.webp', 'alt' => $name]);

    return $product;
}

it('camisetas y polos, lo primero que se ve: en la portada y en la tienda (ADR 0035)', function () {
    $store = Store::factory()->create(['subdomain' => 'prueba', 'name' => 'Tienda Prueba', 'status' => StoreStatus::Published]);
    foreach (['Uno', 'Dos', 'Tres'] as $n) {
        prenda($store, "Sudadera {$n}", 'Sudadera hoodie', ['finished' => $n === 'Uno']);
        prenda($store, "Camiseta {$n}", 'Camiseta boxy');
    }

    $html = $this->get('/')->assertOk()->getContent();
    $escaparate = Str::betweenFirst($html, '<ul class="pantallas"', '</ul>');
    // Las tres camisetas delante, aunque la sudadera esté acabada; los huecos los completan otras prendas.
    expect(substr_count($escaparate, '<li class="pantalla"'))->toBe(6)
        ->and(strpos($escaparate, 'Camiseta Tres'))->toBeLessThan(strpos($escaparate, 'Sudadera Uno'))
        ->and($html)->toContain('Somos el marketplace de los artistas actuales</h1>')
        ->and($html)->toContain('/prueba?prenda=camiseta">Ver todas las camisetas</a>')
        ->and(Str::before($html, '<ul class="pantallas"'))->toContain('class="concierto__logo"') // el nombre, en la misma pantalla que las prendas
        ->and(substr_count($html, '<h1'))->toBe(1);

    // En la tienda: los acabados siguen primero (ADR 0033) y, detrás, las camisetas antes que lo demás.
    $types = array_column(app(StoreCatalog::class)->cards($store), 'type');
    expect($types)->toBe(['sudadera', 'camiseta', 'camiseta', 'camiseta', 'sudadera', 'sudadera']);
    $this->get('/prueba')->assertSeeInOrder(['data-value="todo"', 'data-value="camiseta"', 'data-value="sudadera"'], false);

    // «Polos» solo se anuncia cuando hay uno a la venta.
    prenda($store, 'Polo clásico', 'Polo piqué');
    $this->get('/')->assertSee('>Ver camisetas y polos</a>', false);
});

it('las fotos con persona, siempre primero: en la tarjeta, en la tienda y en la portada (ADR 0039)', function () {
    $store = Store::factory()->create(['subdomain' => 'prueba', 'name' => 'Tienda Prueba', 'status' => StoreStatus::Published]);
    $sin = prenda($store, 'Camiseta sola', 'Camiseta boxy');
    $con = prenda($store, 'Camiseta puesta', 'Camiseta boxy'); // su primera foto es la de la prenda sola…
    $con->images()->create(['path' => 'products/prueba/modelo.webp', 'alt' => 'Con modelo', 'position' => 5, 'with_person' => true]);

    $cards = app(StoreCatalog::class)->cards($store);
    expect(array_column($cards, 'name'))->toBe(['Camiseta puesta', 'Camiseta sola'])
        ->and(array_column($cards, 'person'))->toBe([true, false])
        ->and($cards[0]['image'])->toContain('modelo.webp') // …pero la que se enseña es la de la persona
        ->and($cards[0]['hover'])->toContain('camiseta-puesta.webp');

    $html = $this->get('/')->assertOk()->getContent();
    $pantallas = Str::betweenFirst($html, '<ul class="pantallas"', '</ul>');
    expect(strpos($pantallas, 'Camiseta puesta'))->toBeLessThan(strpos($pantallas, 'Camiseta sola'))
        ->and(Str::before($pantallas, 'Camiseta sola'))->toContain('modelo.webp');

    // Si hay bastantes prendas con persona, las que no la tienen no salen en las pantallas,
    // ni aunque sean camisetas o estén acabadas.
    $sin->update(['finished' => true]);
    foreach (range(1, MarketController::SHOWCASE) as $n) {
        prenda($store, "Sudadera {$n}", 'Sudadera hoodie')->images()->update(['with_person' => true]);
    }
    $pantallas = Str::betweenFirst($this->get('/')->getContent(), '<ul class="pantallas"', '</ul>');
    expect(substr_count($pantallas, '<li class="pantalla"'))->toBe(MarketController::SHOWCASE)
        ->and($pantallas)->not->toContain('Camiseta sola')
        ->and(strpos($pantallas, 'Camiseta puesta'))->toBeLessThan(strpos($pantallas, 'Sudadera 1'));
});

it('con varias tiendas, los artistas se turnan en las pantallas de la portada', function () {
    foreach (['uno', 'dos'] as $clave) {
        $store = Store::factory()->create(['subdomain' => $clave, 'name' => "Artista {$clave}", 'status' => StoreStatus::Published]);
        foreach (range(1, 4) as $n) {
            prenda($store, "Camiseta {$clave} {$n}", 'Camiseta boxy')->images()->update(['with_person' => true]);
        }
    }

    $html = $this->get('/')->assertOk()->getContent();
    preg_match_all('/pantalla__artista">Artista (\w+)</', $html, $artistas);
    expect($artistas[1])->toHaveCount(MarketController::SHOWCASE)
        ->and($artistas[1][0])->not->toBe($artistas[1][1])
        ->and($artistas[1][2])->not->toBe($artistas[1][3])
        ->and($html)->toContain('href="#novedades">Ver más camisetas</a>');
});

it('el logo de la portada es el archivo original: sin deformar, sin filtros y sin transparencias', function () {
    tiendaPublicada();
    [$ancho, $alto] = getimagesize(resource_path('designs/matriz/logo.png'));

    expect($this->get('/')->getContent())->toContain('alt="Clave de Alma" width="'.$ancho.'" height="'.$alto.'"');
    preg_match_all('/^[^{}]*(?:concierto__logo|pie__marca img)[^{}]*\{([^}]*)\}/m', file_get_contents(resource_path('css/storefront/matriz.css')), $reglas);
    expect($reglas[1])->not->toBeEmpty()
        ->and(implode($reglas[1]))->not->toMatch('/filter|opacity|animation|transform|object-fit: fill/');
});

it('sin prendas con foto a la venta, la portada lleva a las tiendas', function () {
    tiendaPublicada();

    $this->get('/')->assertOk()
        ->assertSee('Somos el marketplace de los artistas actuales</h1>', false)
        ->assertSee('Entrar en las tiendas')
        ->assertDontSee('class="pantallas"', false)
        ->assertDontSee('La quiero');
});

it('la matriz enseña las tiendas: el público solo las publicadas; el equipo también las ocultas', function () {
    $this->seed(FarruquitoSeeder::class);
    Store::where('subdomain', 'farruquito')->update(['status' => StoreStatus::Hidden]);
    tiendaPublicada();

    $this->get('/')
        ->assertOk()
        ->assertSee('Tiendas oficiales')
        ->assertSee('Tienda Prueba')
        ->assertDontSee('Farruquito')
        ->assertDontSee('Piezas con alma'); // el drop de productos inventados del prototipo no está
    $this->get(Urls::designAsset('matriz', 'logo.png'))->assertOk();
    $this->get(Urls::designAsset('farruquito', 'tarjeta.webp'))->assertNotFound();

    $this->actingAs(User::factory()->withRole(Role::CatalogManager)->create())
        ->get('/')
        ->assertSee('Farruquito')
        ->assertSee('Oculta · solo equipo')
        ->assertSee('Tienda oficial · On Stage · Artist Voice · Iconic')
        ->assertSee(Urls::home('farruquito'), false)
        ->assertSee(Urls::designAsset('farruquito', 'tarjeta.webp'), false);
});
