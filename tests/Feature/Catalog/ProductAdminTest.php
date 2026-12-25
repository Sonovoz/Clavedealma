<?php

use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Support\ActiveStore;
use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Inventory\Contracts\StockStatus;
use App\Modules\Inventory\Infrastructure\Models\ProductStock;
use App\Modules\Stores\Infrastructure\Models\Store;
use Filament\Facades\Filament;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

beforeEach(function () {
    Filament::setCurrentPanel(Filament::getPanel('admin'));
    $this->actingAs(User::factory()->withRole(Role::Superadmin)->create());
});

it('crea un producto con el precio en céntimos y slug automático', function () {
    $store = Store::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'store_id' => $store->id,
            'name' => 'Sudadera Gira 2026',
            'price_cents' => '49,90',
            'vat_rate_bps' => '21',
            'status' => ProductStatus::Draft->value,
            'lead_time_min_days' => 5,
            'lead_time_max_days' => 7,
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $product = Product::sole();
    expect($product->price_cents)->toBe(4990)
        ->and($product->vat_rate_bps)->toBe(2100)
        ->and($product->commission_bps)->toBeNull()
        ->and($product->slug)->toBe('sudadera-gira-2026');
});

it('rechaza un plazo máximo menor que el mínimo', function () {
    $store = Store::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'store_id' => $store->id,
            'name' => 'X',
            'price_cents' => '10',
            'vat_rate_bps' => '21',
            'lead_time_min_days' => 7,
            'lead_time_max_days' => 3,
        ])
        ->call('create')
        ->assertHasFormErrors(['lead_time_max_days']);
});

it('cada variante nueva hereda el precio y no crea inventario propio (va por producto)', function () {
    $product = Product::factory()->create(['store_id' => Store::factory()->create()->id]);

    $variant = $product->variants()->create(['sku' => 'test-m-negro', 'size' => 'M', 'color' => 'Negro']);

    expect(ProductStock::count())->toBe(0)
        ->and($variant->sku)->toBe('TEST-M-NEGRO')
        ->and($variant->price()->cents)->toBe($product->price_cents);
});

it('la comisión propia del producto sustituye a la de la tienda solo si se rellena', function () {
    $store = Store::factory()->create(['commission_bps' => 2500]);
    $product = Product::factory()->create(['store_id' => $store->id, 'commission_bps' => 3000]);

    expect($product->commission_bps)->toBe(3000);
});

it('genera de una vez todas las tallas y colores, con inventario limitado del producto', function () {
    $store = Store::factory()->create(['subdomain' => 'gira']);

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'store_id' => $store->id,
            'reference' => 'GI-01',
            'name' => 'Camiseta gira',
            'price_cents' => '29,90',
            'vat_rate_bps' => '21',
            'lead_time_min_days' => 5,
            'lead_time_max_days' => 7,
            'generator' => [
                'colors' => [['name' => 'negro', 'hex' => '#111111'], ['name' => 'Blanco', 'hex' => null]],
                'sizes' => ['XL', 'S', 'M'],
            ],
            'inventory' => ['status' => StockStatus::InStock->value, 'managed' => true, 'quantity' => 10, 'threshold' => 2],
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $variants = Product::sole()->variants()->get();
    expect($variants->map(fn ($v) => $v->color.' '.$v->size)->all())
        ->toBe(['Negro S', 'Negro M', 'Negro XL', 'Blanco S', 'Blanco M', 'Blanco XL'])
        ->and($variants->first()->sku)->toBe('GIRA-GI-01-S-NEGRO')
        ->and(ProductStock::sole()->quantity)->toBe(10)
        ->and(ProductStock::sole()->managed)->toBeTrue()
        ->and(ProductStock::sole()->low_stock_threshold)->toBe(2);
});

it('al editar solo añade las combinaciones que faltan', function () {
    $product = Product::factory()->create(['store_id' => Store::factory()->create()->id, 'reference' => 'X-1']);
    $product->variants()->create(['sku' => 'X-1-M', 'size' => 'M']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['generator' => ['sizes' => ['M', 'L', '3XL']]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect($product->variants()->pluck('size')->all())->toBe(['M', 'L', '3XL']);
});

it('no publica un artículo incompleto: lo guarda como borrador y explica qué falta', function () {
    $store = Store::factory()->create();

    Livewire::test(CreateProduct::class)
        ->fillForm([
            'store_id' => $store->id,
            'name' => 'Sin fotos',
            'price_cents' => '10',
            'vat_rate_bps' => '21',
            'status' => ProductStatus::Published->value,
            'lead_time_min_days' => 5,
            'lead_time_max_days' => 7,
            'generator' => ['one_size' => true],
        ])
        ->call('create')
        ->assertNotified('Guardado como borrador: aún no se puede publicar');

    expect(Product::sole()->status)->toBe(ProductStatus::Draft)
        ->and(Product::sole()->variants()->count())->toBe(1);
});

it('la pestaña «Inventario» marca «Agotado» y el listado lo enseña como WooCommerce', function () {
    $store = Store::factory()->create();
    ActiveStore::set($store->id);
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Gorra gira']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->assertSchemaStateSet(['inventory.status' => StockStatus::InStock->value, 'inventory.managed' => false])
        ->fillForm(['inventory' => ['status' => StockStatus::OutOfStock->value, 'managed' => false]])
        ->call('save')
        ->assertHasNoFormErrors();

    expect(ProductStock::sole()->status)->toBe(StockStatus::OutOfStock);
    Livewire::test(ListProducts::class)->assertSee('Agotado');

    Livewire::test(ListProducts::class)->callTableBulkAction('inStock', [$product]);
    expect(ProductStock::sole()->status)->toBe(StockStatus::InStock);
    Livewire::test(ListProducts::class)->callTableBulkAction('outOfStock', [$product]);
    expect(ProductStock::sole()->status)->toBe(StockStatus::OutOfStock);
});

it('el equipo marca un producto como acabado y lo filtra en el listado (ADR 0033)', function () {
    $store = Store::factory()->create();
    $product = Product::factory()->create(['store_id' => $store->id, 'name' => 'Camiseta acabada']);
    $other = Product::factory()->create(['store_id' => $store->id, 'name' => 'Diseño sin fotos']);

    Livewire::test(EditProduct::class, ['record' => $product->getRouteKey()])
        ->fillForm(['finished' => true])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($product->fresh()->finished)->toBeTrue();

    ActiveStore::set($store->id);
    Livewire::test(ListProducts::class)
        ->filterTable('finished', true)
        ->assertCanSeeTableRecords([$product])
        ->assertCanNotSeeTableRecords([$other]);
});

it('el equipo marca la foto donde sale una persona y encuentra los artículos que no la tienen (ADR 0039)', function () {
    $store = Store::factory()->create();
    $con = Product::factory()->create(['store_id' => $store->id, 'name' => 'Camiseta puesta']);
    $sin = Product::factory()->create(['store_id' => $store->id, 'name' => 'Gorra sola']);
    $dibujo = $con->images()->create(['path' => 'products/prueba/dibujo.webp', 'alt' => 'Dibujo', 'position' => 1]);
    $modelo = $con->images()->create(['path' => 'products/prueba/modelo.webp', 'alt' => 'Modelo', 'position' => 2]);
    Storage::fake('public');
    foreach ([$dibujo, $modelo] as $foto) {
        Storage::disk('public')->put($foto->path, 'img');
    }

    Livewire::test(EditProduct::class, ['record' => $con->getRouteKey()])
        ->fillForm(fn (array $state): array => ['images' => collect($state['images'])
            ->map(fn (array $foto): array => [...$foto, 'with_person' => $foto['alt'] === 'Modelo'])->all()])
        ->call('save')
        ->assertHasNoFormErrors();
    expect($con->fresh()->images->pluck('alt')->all())->toBe(['Modelo', 'Dibujo']);

    ActiveStore::set($store->id);
    Livewire::test(ListProducts::class)
        ->filterTable('person', false)
        ->assertCanSeeTableRecords([$sin])
        ->assertCanNotSeeTableRecords([$con]);
});
