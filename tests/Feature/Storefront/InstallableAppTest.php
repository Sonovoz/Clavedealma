<?php

use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Domain\Subdomain;
use App\Modules\Stores\Infrastructure\Models\Store;

/*
| Clave de Alma como app instalable (ADR 0040): la web pública y el espacio del artista.
*/

beforeEach(fn () => $this->withoutVite());

it('la web y el espacio del artista son dos apps instalables, cada una con su icono', function () {
    foreach (['site.webmanifest' => '/', 'artista.webmanifest' => '/artista'] as $file => $start) {
        $manifest = json_decode((string) file_get_contents(public_path($file)), true);
        expect($manifest)->toMatchArray(['id' => $start, 'start_url' => $start, 'scope' => $start, 'display' => 'standalone', 'lang' => 'es'])
            ->and(array_values(array_unique(array_column($manifest['icons'], 'purpose'))))->toEqualCanonicalizing(['any', 'maskable']);
        foreach ($manifest['icons'] as $icon) {
            [$width, $height] = getimagesize(public_path($icon['src']));
            expect("{$width}x{$height}")->toBe($icon['sizes']);
        }
        foreach ($manifest['shortcuts'] ?? [] as $shortcut) {
            $this->get($shortcut['url'])->assertOk();
        }
    }

    $this->get('/artista/login')->assertOk()
        ->assertSee('<link rel="manifest" href="/artista.webmanifest">', false)
        ->assertSee('/apple-touch-artista.png', false);
    expect(public_path('apple-touch-artista.png'))->toBeFile();
});

it('el panel del equipo no se ofrece como app', function () {
    $this->get('/admin/login')->assertOk()->assertDontSee('webmanifest', false);
});

it('/app explica cómo instalarla en cada aparato, con un QR para pasar del ordenador al móvil', function () {
    $this->get('/app')->assertOk()
        ->assertSeeInOrder(['iPhone y iPad', 'Android', 'Ordenador'])
        ->assertSee('Añadir a pantalla de inicio')
        ->assertSee('aria-label="Código QR de esta página"', false)
        ->assertDontSee('<?xml', false);
    $this->get(route('seo.sitemap'))->assertSee('<loc>'.route('app').'</loc>', false);
    expect(Subdomain::isValid('app'))->toBeFalse(); // ninguna tienda puede quedarse esa dirección
});

it('se puede instalar desde la portada, las tiendas, el carrito y la ayuda; ya instalada, no se ofrece', function () {
    Store::factory()->create(['subdomain' => 'prueba', 'name' => 'Tienda Prueba', 'status' => StoreStatus::Published]);

    foreach (['/', '/prueba', '/carrito', '/ayuda'] as $url) {
        $this->get($url)->assertOk()
            ->assertSee('data-instalar', false)
            ->assertSee('@media (display-mode: standalone) { [data-solo-web] { display: none !important; } }', false);
    }
});

it('sin conexión solo se guarda una página de aviso: nunca precios, carrito ni datos', function () {
    $sw = (string) file_get_contents(public_path('sw.js'));

    preg_match_all('/\\.(?:add|addAll|put)\\(/', $sw, $guarda);
    expect($guarda[0])->toBe(['.addAll('])
        ->and($sw)->toContain('c.addAll([PAGINA, LOGO]')
        ->and($sw)->toContain("const PAGINA = '/sin-conexion.html';")
        ->and($sw)->toContain("const LOGO = '/_diseno/matriz/logo.png';")
        ->and((string) file_get_contents(public_path('sin-conexion.html')))->toContain('/_diseno/matriz/logo.png');
    $this->get('/_diseno/matriz/logo.png')->assertOk();
});
