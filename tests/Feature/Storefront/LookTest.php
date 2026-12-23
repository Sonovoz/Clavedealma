<?php

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Collection;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Inventory\Infrastructure\Models\ProductStock;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\StoreCatalog;
use App\Storefront\Urls;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    $this->withoutVite();
    $this->store = Store::factory()->create(['subdomain' => 'luna', 'name' => 'Luna Bruma', 'status' => StoreStatus::Published]);
    $this->gira = Collection::query()->create(['store_id' => $this->store->id, 'name' => 'Gira', 'slug' => 'gira']);
    $this->prenda = function (string $name, string $garment, ?Collection $collection, array $sizes = ['M', 'L']): Product {
        $base = BaseGarment::factory()->create(['store_id' => $this->store->id, 'name' => $garment]);
        $product = Product::factory()->create(['store_id' => $this->store->id, 'name' => $name, 'slug' => $name.' '.$garment, 'base_garment_id' => $base->id, 'status' => ProductStatus::Published, 'price_cents' => 3000]);
        foreach ($sizes as $size) {
            $product->variants()->create(['sku' => 'L-'.$product->id.'-'.($size ?? 'U'), 'size' => $size, 'color' => 'Negro']);
        }
        $product->images()->create(['path' => "p/{$product->id}.webp", 'position' => 0]);
        $collection?->products()->attach($product, ['position' => 0]);

        return $product;
    };
    $this->look = function (Product $product): array {
        $catalog = app(StoreCatalog::class);

        return array_column($catalog->look($this->store, $product->load('collections'), $catalog->cards($this->store)), 'name');
    };
});

it('el look combina prendas distintas de la misma colección, primero las del mismo diseño', function () {
    $shirt = ($this->prenda)('Compás', 'Camiseta oversize', $this->gira);
    ($this->prenda)('Marea', 'Camiseta boxy', $this->gira);
    ($this->prenda)('Marea', 'Sudadera de felpa', $this->gira);
    ($this->prenda)('Compás negro', 'Sudadera hoodie', $this->gira);
    ($this->prenda)('Faro', 'Tote bag', $this->gira, [null]);
    ($this->prenda)('Otra colección', 'Gorra', null, [null]);

    expect(($this->look)($shirt))->toBe(['Compás', 'Compás negro', 'Faro']);

    $this->get(Urls::product($this->store, $shirt->slug))->assertOk()
        ->assertSeeInOrder(['Comprar el look', 'Compás negro', 'Faro', 'Añadir el look a la cesta'])
        ->assertSee('data-buybar', false);
});

it('sin otra prenda en su colección, o con la pieza agotada, no hay look', function () {
    $shirt = ($this->prenda)('Compás', 'Camiseta oversize', $this->gira);
    ($this->prenda)('Marea', 'Camiseta boxy', $this->gira);
    expect(($this->look)($shirt))->toBe([]);

    $tote = ($this->prenda)('Faro', 'Tote bag', $this->gira, [null]);
    expect(($this->look)($shirt))->toBe(['Compás', 'Faro']);

    ProductStock::query()->updateOrCreate(['product_id' => $tote->id], ['managed' => true, 'quantity' => 0]);
    expect(($this->look)($shirt))->toBe([]);
    $this->get(Urls::product($this->store, $shirt->slug))->assertOk()->assertDontSee('Comprar el look');
});

it('añade el look a la cesta de una vez: todas las prendas o ninguna', function () {
    $shirt = ($this->prenda)('Compás', 'Camiseta oversize', $this->gira);
    $tote = ($this->prenda)('Faro', 'Tote bag', $this->gira, [null]);
    $ids = [$shirt->variants()->value('id'), $tote->variants()->value('id')];

    $this->postJson(route('cart.look'), ['variant_ids' => $ids])->assertOk()->assertJson(['ok' => true, 'count' => 2]);
    $this->postJson(route('cart.look'), ['variant_ids' => [$ids[0], 0]])->assertOk()->assertJson(['count' => 3]);
    $this->postJson(route('cart.look'), ['variant_ids' => [0, 0]])->assertStatus(422)->assertJson(['ok' => false, 'count' => 3]);
    $this->postJson(route('cart.look'), ['variant_ids' => [$ids[0], 999999]])->assertStatus(422)->assertJson(['count' => 3]);
    $this->postJson(route('cart.look'), ['variant_ids' => range(1, 9)])->assertStatus(422);

    ProductStock::query()->updateOrCreate(['product_id' => $tote->id], ['managed' => true, 'quantity' => 0]);
    $this->postJson(route('cart.look'), ['variant_ids' => $ids])->assertStatus(422)->assertJson(['ok' => false, 'message' => '«Faro»: Agotado.', 'count' => 3]);

    $this->from('/luna')->post(route('cart.look'), ['variant_ids' => [$ids[0]]])->assertRedirect('/luna')->assertSessionHas('look.added');
});
