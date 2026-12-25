<?php

use App\Modules\Stores\Domain\Subdomain;
use App\Storefront\Urls;

/*
| «Clava tu nombre» (ADR 0041): un vídeo vertical para compartir, hecho en el aparato de quien lo usa.
*/

beforeEach(fn () => $this->withoutVite());

it('enseña el taller con sus materiales, los dos modos y todo lo que se puede llevar', function () {
    $html = $this->get('/clava-tu-nombre')->assertOk()
        ->assertSee('Clava tu nombre')
        ->assertSee('value="pies" checked', false)
        ->assertSee('value="manos"', false)
        ->assertSeeInOrder(['Guardar vídeo', 'Guardar foto', 'Enviar a alguien'])
        ->assertSee(Urls::designAsset('matriz', 'clava-redes.jpg'), false)
        ->getContent();

    preg_match_all('#_diseno/matriz/([a-z-]+\.(?:webp|jpg|png))#', $html, $files);
    expect($files[1])->toContain('suela.webp', 'pizarra.webp', 'clavo.webp', 'zapatos.webp', 'puas.webp', 'logo.png');
    foreach (array_unique($files[1]) as $file) {
        expect(resource_path("designs/matriz/{$file}"))->toBeFile();
    }
    [$width, $height] = getimagesize(resource_path('designs/matriz/clava-redes.jpg'));
    expect([$width, $height])->toBe([1200, 630]); // la tarjeta de WhatsApp e Instagram
});

it('el nombre nunca llega al servidor: ni se envía ni va en la dirección', function () {
    $html = $this->get('/clava-tu-nombre')->getContent();
    preg_match('#<form class="taller__mandos"[^>]*>#', $html, $form);
    expect($form[0])->not->toContain('action')->not->toContain('method');
    preg_match('#<input id="nombre"[^>]*>#', $html, $input);
    expect($input[0])->not->toContain('name='); // sin nombre de campo, el navegador no puede enviarlo

    $js = collect(['taller', 'clavos', 'cuerdas', 'letras'])->map(fn (string $f): string => (string) file_get_contents(resource_path("js/storefront/nombre/{$f}.js")))->implode('');
    expect($js)->not->toMatch('/\\bfetch\\(|XMLHttpRequest|sendBeacon|localStorage|document\\.cookie/')
        ->toContain('${location.pathname}#${'); // detrás de «#»: el navegador no lo manda
});

it('se llega desde la portada, después de las prendas, y desde el menú; ninguna tienda puede quedarse la dirección', function () {
    $this->get('/')->assertOk()
        ->assertSeeInOrder(['id="tiendas"', 'class="invita"', 'class="garantias"'], false)
        ->assertSee(route('your-name'), false);
    $this->get(route('seo.sitemap'))->assertSee('<loc>'.route('your-name').'</loc>', false);
    expect(Subdomain::isValid('clava-tu-nombre'))->toBeFalse();
});
