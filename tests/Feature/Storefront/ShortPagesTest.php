<?php

use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Domain\Subdomain;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Storefront\Urls;
use Database\Seeders\FarruquitoSeeder;

it('la portada solo vende: The Club y «Cómo trabajamos» tienen su página, en el mapa del sitio (ADR 0037)', function () {
    $this->get('/')->assertOk()
        ->assertDontSee('id="club"', false)->assertDontSee('id="proceso"', false)->assertDontSee('id="lineas"', false)
        ->assertSee(route('about'), false)->assertSee(route('club'), false);

    foreach (['about' => 'id="proceso"', 'club' => 'Concierto boutique'] as $route => $text) {
        $html = $this->get(route($route))->assertOk()->assertSee($text, false)->assertSee(route('market').'#tiendas', false)->getContent();
        expect(substr_count($html, '<h1'))->toBe(1);
        $this->get('/sitemap.xml')->assertSee(route($route));
    }

    expect(Subdomain::isValid('como-trabajamos'))->toBeFalse()->and(Subdomain::isValid('club'))->toBeFalse();
});

it('en Farruquito la historia de cada colección va en su página, detrás de sus piezas (ADR 0037)', function () {
    $this->seed(FarruquitoSeeder::class);
    $store = Store::where('subdomain', 'farruquito')->sole();
    $store->update(['status' => StoreStatus::Published]);

    $home = $this->get(Urls::home($store))->assertOk();
    foreach (['on-stage' => 'id="principal"', 'artist-voice' => 'id="av-muro"', 'iconic' => 'id="moneda"'] as $slug => $story) {
        $home->assertSee('hub__card', false)->assertSee(Urls::collection($store, $slug), false)->assertDontSee($story, false);
        $html = $this->get(Urls::collection($store, $slug))->assertOk()->assertSeeInOrder(['data-showcase', $story], false)->getContent();
        expect(substr_count($html, '<h1'))->toBe(1);
    }
});
