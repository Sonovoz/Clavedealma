<?php

/*
| Regla de las tiendas (ADR 0033): todas las tiendas muestran los productos con el
| mismo esquema —tarjeta y ficha comunes de storefront/partials—, sea cual sea el
| ambiente del artista. Un diseño solo pone colores y fuentes (--sf-*) y sus secciones.
*/

use Illuminate\Support\Str;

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

it('todas las tiendas abren con la apertura común: franja y, de inmediato, los productos (ADR 0034)', function () use ($designs): void {
    foreach ($designs as $dir) {
        $file = is_file($dir.'/home.blade.php') ? $dir.'/home.blade.php' : dirname($dir).'/base/home.blade.php';
        $code = (string) file_get_contents($file);
        $content = Str::after($code, "@section('content')");
        // Lo primero de la portada (sin contar comentarios) es la apertura común.
        $first = trim((string) preg_replace('/\{\{--.*?--\}\}|<!--.*?-->/s', '', $content));
        $name = basename($dir).'/home.blade.php';

        expect(str_starts_with($first, "@include('storefront.partials.opening'"))
            ->toBeTrue("{$name} debe empezar por @include('storefront.partials.opening'): los productos, nada más entrar")
            ->and(str_contains($content, "@include('storefront.partials.showcase'"))
            ->toBeFalse("{$name} no incluye otra pasarela: la de la apertura ya enseña todas las piezas");
    }
});

it('la franja de un diseño solo pone ambiente: ni productos ni pasarela', function () use ($designs): void {
    foreach ($designs as $dir) {
        if (! is_file($dir.'/band.blade.php')) {
            continue;
        }
        $code = (string) file_get_contents($dir.'/band.blade.php');

        expect(preg_match('/partials\.(card|showcase|price)|\$cards?\b/', $code))
            ->toBe(0, basename($dir).'/band.blade.php no puede enseñar productos');
    }
});
