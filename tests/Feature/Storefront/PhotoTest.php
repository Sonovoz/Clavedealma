<?php

use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\Photo;
use Illuminate\Support\Facades\Storage;

function fotoDePrueba(string $path, int $width, int $height, string $format = 'webp'): void
{
    $image = imagecreatetruecolor($width, $height);
    imagefill($image, 0, 0, (int) imagecolorallocate($image, 180, 20, 30));
    ob_start();
    $format === 'webp' ? imagewebp($image) : imagepng($image);
    Storage::disk('public')->put($path, (string) ob_get_clean());
}

beforeEach(function () {
    Storage::fake('public');
    $this->withoutVite();
});

it('crea la copia pequeña la primera vez que se pide, sin agrandar nunca (ADR 0038)', function () {
    fotoDePrueba('products/a.webp', 1200, 1600);
    fotoDePrueba('products/b.png', 300, 400, 'png');

    $this->get('/storage/miniaturas/400/products/a.webp')->assertOk()->assertHeader('Content-Type', 'image/webp')->assertCookieMissing(config('session.cookie'));
    expect(getimagesize(Storage::disk('public')->path('miniaturas/400/products/a.webp')))->toMatchArray([0 => 400, 1 => 533]);

    $this->get('/storage/miniaturas/960/products/b.png.webp')->assertOk();
    expect(getimagesize(Storage::disk('public')->path('miniaturas/960/products/b.png.webp')))->toMatchArray([0 => 300, 1 => 400, 'mime' => 'image/webp']);
});

it('solo sirve fotos que existen y en los anchos previstos', function () {
    Storage::disk('public')->put('products/rota.webp', 'no es una foto');
    Storage::disk('public')->put('products/nota.txt', 'texto');

    $this->get('/storage/miniaturas/400/products/no-esta.webp')->assertNotFound();
    $this->get('/storage/miniaturas/400/products/nota.txt')->assertNotFound();
    $this->get('/storage/miniaturas/400/miniaturas/400/products/rota.webp')->assertNotFound();
    expect($this->get('/storage/miniaturas/401/products/rota.webp')->isOk())->toBeFalse();
    // Una foto que no se puede reducir sale como está.
    $this->get('/storage/miniaturas/400/products/rota.webp')->assertOk();
    Storage::disk('public')->assertMissing('miniaturas/400/products/rota.webp');
});

it('la tienda ofrece las copias y no carga la segunda foto hasta que hay ratón', function () {
    $store = Store::factory()->create(['subdomain' => 'luna', 'status' => StoreStatus::Published]);
    $product = Product::factory()->create(['store_id' => $store->id, 'status' => ProductStatus::Published]);
    foreach (['products/a.webp', 'products/b.webp'] as $i => $path) {
        fotoDePrueba($path, 1200, 1600);
        $product->images()->create(['path' => $path, 'position' => $i]);
    }
    $second = Storage::disk('public')->url('products/b.webp');

    $this->get('/luna')->assertOk()
        ->assertSee('miniaturas/640/products/a.webp 640w', false)
        ->assertSee('data-src="'.$second.'"', false)
        ->assertDontSee(' src="'.$second.'"', false);

    // La tarea programada prepara las copias y borra las de fotos que ya no están.
    Storage::disk('public')->put('miniaturas/400/products/vieja.webp', 'x');
    $this->artisan('fotos:miniaturas')->assertSuccessful();
    foreach (Photo::WIDTHS as $width) {
        Storage::disk('public')->assertExists(Photo::path($width, 'products/a.webp'));
    }
    Storage::disk('public')->assertMissing('miniaturas/400/products/vieja.webp')->assertExists('products/b.webp');
});

it('con las fotos en S3 se usa la original', function () {
    $url = Storage::disk('public')->url('products/a.webp');
    expect((string) Photo::attributes($url, '50vw'))->toContain('srcset=');
    config()->set('filesystems.disks.public.driver', 's3');
    expect((string) Photo::attributes($url, '50vw'))->toBe('');
});
