<?php

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\BaseGarment;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Shipping\Contracts\ShippingZone;
use App\Modules\Shipping\Infrastructure\Models\Carrier;
use App\Modules\Shipping\Infrastructure\Models\ZoneRate;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Storage;

beforeEach(function () {
    Storage::fake('public');
    Mail::fake();
    $this->withoutVite();
    config()->set('payments.driver', 'fake');

    $store = Store::factory()->create(['subdomain' => 'luna', 'name' => 'Luna Bruma', 'status' => StoreStatus::Published]);
    $garment = BaseGarment::factory()->create(['store_id' => $store->id, 'weight_grams' => 250]);
    $product = Product::factory()->create(['store_id' => $store->id, 'base_garment_id' => $garment->id, 'name' => 'La esencia', 'status' => ProductStatus::Published, 'price_cents' => 3500, 'vat_rate_bps' => 2100]);
    $this->variant = $product->variants()->create(['sku' => 'LB-01-M-NEGRO', 'size' => 'M', 'color' => 'Negro']);

    $rate = ZoneRate::where('zone', ShippingZone::Peninsula)->sole();
    $rate->update(['carrier_id' => Carrier::where('name', 'NACEX')->value('id'), 'active' => true, 'free_from_cents' => 10000]);
    $rate->bands()->create(['max_weight_grams' => 1000, 'price_cents' => 495]);

    $this->postJson(route('cart.add'), ['variant_id' => $this->variant->id, 'quantity' => 1])->assertOk();
});

it('el carrito enseña el envío desde el principio: a la península, marcado como estimado', function () {
    $this->get(route('cart.show'))->assertOk()
        ->assertSee('Península (estimado)')->assertSee('4,95')->assertSee('39,95')
        ->assertSee('Calcular envío con mi código postal');
    $this->get(route('checkout.show'))->assertOk()->assertSee('Península (estimado)')->assertSee('39,95');
});

it('el destino escrito en el carrito se recuerda en «Finalizar compra»', function () {
    $this->getJson(route('checkout.quote', ['country' => 'ES', 'postal_code' => '28013']))
        ->assertJson(['ok' => true, 'zone' => 'Península', 'estimated' => false, 'total_cents' => 3995]);

    $this->get(route('cart.show'))->assertSee('value="28013"', false)->assertSee('Cambiar destino')->assertDontSee('(estimado)');
    $this->get(route('checkout.show'))->assertSee('value="28013"', false)->assertDontSee('(estimado)');
});

it('un destino sin envío lo dice y el total vuelve a ser el de las prendas', function () {
    $this->getJson(route('checkout.quote', ['country' => 'ES', 'postal_code' => '07001']))
        ->assertJson(['ok' => false, 'message' => 'Todavía no enviamos a Baleares.', 'total_cents' => 3500]);
    $this->get(route('cart.show'))->assertSee('Todavía no enviamos a Baleares.')->assertDontSee('39,95');
});

it('sin tarifa a la península no se inventa un precio, y un destino raro no se guarda', function () {
    ZoneRate::query()->update(['active' => false]);
    $this->getJson(route('checkout.quote', ['country' => 'XX', 'postal_code' => '99999']))->assertJson(['ok' => false]);
    $this->get(route('cart.show'))->assertOk()->assertSee('Se calcula con tu dirección')->assertDontSee('value="99999"', false);
});

it('«Intro» en una cantidad actualiza el carrito, no quita la prenda, y el pedido enseña sus fotos', function () {
    $this->get(route('cart.show'))->assertSeeInOrder(['name="update"', 'name="remove"'], false);
    $this->get(route('checkout.show'))->assertSee('co-peek', false)->assertSee('Ver tu pedido (1)')->assertSee('co-review__item', false);
});
