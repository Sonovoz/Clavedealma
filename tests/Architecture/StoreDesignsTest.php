<?php

/*
| Regla de las tiendas (ADR 0033): todas las tiendas muestran los productos con el
| mismo esquema —tarjeta y ficha comunes de storefront/partials—, sea cual sea el
| ambiente del artista. Un diseño solo pone colores y fuentes (--sf-*) y sus secciones.
*/

$designs = glob(__DIR__.'/../../resources/views/storefront/designs/*', GLOB_ONLYDIR) ?: [];

it('ningún diseño tiene su propia tarjeta de producto', function () use ($designs): void {
    foreach ($designs as $dir) {
        expect(is_file($dir.'/card.blade.php'))->toBeFalse(basename($dir).' no puede tener card.blade.php: usa storefront.partials.card');
    }
});

it('la ficha de producto es la común en todas las tiendas', function () use ($designs): void {
    foreach ($designs as $dir) {
        $file = $dir.'/product.blade.php';

        if (basename($dir) !== 'base') {
            expect(is_file($file))->toBeFalse(basename($dir).' no puede tener product.blade.php: la ficha es storefront.partials.product');

            continue;
        }

        expect((string) file_get_contents($file))->toContain("@include('storefront.partials.product')");
    }
});

it('un diseño solo muestra productos con la tarjeta o la pasarela comunes', function () use ($designs): void {
    foreach ($designs as $dir) {
        foreach (glob($dir.'/*.blade.php') ?: [] as $view) {
            $code = (string) file_get_contents($view);
            $name = basename($dir).'/'.basename($view);

            // Precio, rebaja y disponibilidad solo salen de las piezas comunes.
            expect(str_contains($code, 'partials.price'))->toBeFalse("{$name} pinta precios: usa storefront.partials.card");
            expect($code)->not->toMatch('/\$\w+\[\'(price|price_cents|discount|sold_out)\'\]/', "{$name} lee el precio o el stock de una tarjeta");
        }
    }
});
