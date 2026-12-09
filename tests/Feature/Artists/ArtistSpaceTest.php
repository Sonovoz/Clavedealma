<?php

use App\Filament\Artist\Pages\MyTeam;
use App\Filament\Artist\Resources\ArtistPosts\Pages\CreateArtistPost;
use App\Filament\Artist\Resources\TourDates\Pages\CreateTourDate;
use App\Filament\Artist\Resources\TourDates\Pages\EditTourDate;
use App\Filament\Resources\ArtistPostReviews\Pages\ListArtistPostReviews;
use App\Filament\Resources\TourDateReviews\Pages\ListTourDateReviews;
use App\Modules\Catalog\Contracts\ProductStatus;
use App\Modules\Catalog\Infrastructure\Models\Product;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Modules\Stores\Infrastructure\Models\ArtistMember;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistContent;
use App\Platform\Artists\ArtistSpace;
use App\Platform\Security\SecurityEvent;
use App\Platform\Security\SecurityEventType;
use App\Storefront\Urls;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Livewire\Livewire;

/** @return list<array<string, mixed>> */
function stageJsonLd(string $html): array
{
    preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

    return array_map(fn (string $j): array => json_decode($j, true, flags: JSON_THROW_ON_ERROR), $m[1]);
}

function tourDate(Artist $artist, array $attributes = []): TourDate
{
    return TourDate::query()->create($attributes + [
        'artist_id' => $artist->id, 'starts_at' => now()->addDays(20)->setTime(21, 30), 'city' => 'Sevilla',
        'venue' => 'Teatro de la Maestranza', 'ticket_url' => 'https://entradas.example.com/sevilla', 'ticket_vendor' => 'Entradas Example',
    ]);
}

beforeEach(function () {
    Storage::fake('public');
    $this->withoutVite();
    config()->set('clavedealma.seo.indexing', true);
    Filament::setCurrentPanel('artista');

    $this->artistUser = User::factory()->withRole(Role::Artist)->create(['name' => 'Luna Bruma', 'email' => 'luna@example.com']);
    $this->artist = Artist::factory()->create(['display_name' => 'Luna Bruma', 'user_id' => $this->artistUser->id]);
    $this->store = Store::factory()->create(['artist_id' => $this->artist->id, 'subdomain' => 'luna', 'name' => 'Luna Bruma', 'status' => StoreStatus::Published]);
    $this->admin = User::factory()->withRole(Role::Superadmin)->create();
});

it('el artista entra en su portal con su marca, su tienda y su QR', function () {
    $this->actingAs($this->artistUser);

    $this->get('/artista')->assertOk()
        ->assertSee('Espacio del artista')->assertSee('Luna Bruma')
        ->assertSee(Urls::label($this->store))->assertSee('Tu tienda está en directo')
        ->assertSee('Añadir concierto')->assertSee('Recursos para redes');

    foreach (['/artista/ventas', '/artista/gira', '/artista/noticias', '/artista/enlaces', '/artista/redes', '/artista/equipo', '/artista/avisos'] as $url) {
        $this->get($url)->assertOk();
    }
});

it('un cliente o el resto del equipo no entran en /artista', function (Role $role) {
    $this->actingAs(User::factory()->withRole($role)->create())->get('/artista')->assertForbidden();
})->with([Role::Customer, Role::CatalogManager, Role::Manufacturer]);

it('un concierto pasa por revisión, sale en la tienda y «Comprar entradas» cuenta el clic', function () {
    $this->actingAs($this->artistUser);
    Livewire::test(CreateTourDate::class)
        ->fillForm([
            'starts_at' => now()->addDays(30)->setTime(21, 0)->format('Y-m-d H:i:s'), 'status' => 'on_sale', 'city' => 'Granada',
            'venue' => 'Palacio de Congresos', 'country' => 'ES', 'ticket_url' => 'https://entradas.example.com/granada',
            'ticket_vendor' => 'Entradas Example', 'price_from_cents' => '35',
        ])
        ->call('create')
        ->assertHasNoFormErrors();

    $date = TourDate::query()->sole();
    expect($date->review)->toBe(ContentReview::Pending)
        ->and($date->artist_id)->toBe($this->artist->id)
        ->and($date->created_by)->toBe($this->artistUser->id)
        ->and($date->price_from_cents)->toBe(3500)
        ->and($this->admin->notifications()->count())->toBe(1);

    // Sin aprobar no sale ni se puede usar el enlace.
    $this->get(Urls::home($this->store))->assertOk()->assertDontSee('Próximas fechas');
    $this->get(route('tickets.go', $date))->assertNotFound();

    // El equipo lo aprueba.
    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
    Livewire::test(ListTourDateReviews::class)->assertCanSeeTableRecords([$date])->callTableAction('approve', $date);
    expect($date->fresh()->review)->toBe(ContentReview::Published)
        ->and($this->artistUser->notifications()->count())->toBe(1)
        ->and(SecurityEvent::query()->where('type', SecurityEventType::ArtistContentReviewed)->exists())->toBeTrue();

    $html = $this->get(Urls::home($this->store))->assertOk()
        ->assertSee('Próximas fechas')->assertSee('Granada')->assertSee('Comprar entradas')
        ->assertSee('Clave de Alma no vende entradas')
        ->assertSee('href="'.route('tickets.go', $date).'"', false) // el botón pasa por /entradas
        ->assertDontSee('href="https://entradas.example.com/granada"', false)
        ->getContent();
    $event = collect(stageJsonLd($html))->firstWhere('@type', 'MusicEvent');
    expect($event['location']['name'])->toBe('Palacio de Congresos')
        ->and($event['eventStatus'])->toBe('https://schema.org/EventScheduled')
        ->and($event['offers']['url'])->toBe('https://entradas.example.com/granada')
        ->and($event['offers']['price'])->toBe('35.00');

    $this->get(route('tickets.go', $date))->assertRedirect('https://entradas.example.com/granada');
    expect($date->fresh()->ticket_clicks)->toBe(1);
});

it('si el artista lo cambia vuelve a revisión, y no toca lo de otro artista', function () {
    $date = tourDate($this->artist, ['review' => ContentReview::Published]);
    $other = tourDate(Artist::factory()->create(), ['city' => 'Bilbao']);

    $this->actingAs($this->artistUser);
    Livewire::test(EditTourDate::class, ['record' => $date->getRouteKey()])
        ->fillForm(['venue' => 'Otra sala'])->call('save')->assertHasNoFormErrors();
    expect($date->fresh()->review)->toBe(ContentReview::Pending);

    $this->get('/artista/gira/'.$other->id.'/editar')->assertNotFound();
    $this->get('/artista/gira')->assertOk()->assertDontSee('Bilbao');
});

it('un concierto agotado, aplazado o pasado no lleva a comprar', function () {
    $soldOut = tourDate($this->artist, ['review' => ContentReview::Published, 'status' => 'sold_out', 'city' => 'Cádiz']);
    $past = tourDate($this->artist, ['review' => ContentReview::Published, 'starts_at' => now()->subDays(2), 'city' => 'Jaén']);

    $this->get(route('tickets.go', $soldOut))->assertNotFound();
    $this->get(route('tickets.go', $past))->assertNotFound();
    $this->get(Urls::home($this->store))->assertSee('Cádiz')->assertSee('Agotado')->assertDontSee('Jaén');
});

it('las noticias con fotos se revisan y salen en la tienda; si se piden cambios, el artista lo sabe', function () {
    $this->actingAs($this->artistUser);
    Livewire::test(CreateArtistPost::class)
        ->fillForm(['title' => 'Ensayando la gira', 'body' => 'Mirad cómo queda la camiseta en el escenario.', 'photos' => [UploadedFile::fake()->image('ensayo.jpg', 800, 1000)]])
        ->call('create')
        ->assertHasNoFormErrors();
    $post = ArtistPost::query()->sole();
    expect($post->review)->toBe(ContentReview::Pending)->and($post->photos)->toHaveCount(1);
    Storage::disk('public')->assertExists($post->photos[0]);

    Filament::setCurrentPanel('admin');
    $this->actingAs($this->admin);
    Livewire::test(ListArtistPostReviews::class)
        ->callTableAction('reject', $post, ['note' => ''])->assertHasTableActionErrors(['note' => 'required']);
    Livewire::test(ListArtistPostReviews::class)
        ->callTableAction('reject', $post, ['note' => 'Recorta la foto, sale un logo de otra marca.']);
    expect($post->fresh()->review)->toBe(ContentReview::Rejected)
        ->and($this->artistUser->notifications()->first()->data['body'])->toContain('Recorta la foto');
    $this->get(Urls::home($this->store))->assertDontSee('Ensayando la gira');

    ArtistContent::approve($post->fresh(), $this->admin);
    $this->get(Urls::home($this->store))->assertSee('Noticias')->assertSee('Ensayando la gira');

    $path = $post->fresh()->photos[0];
    $post->fresh()->delete();
    Storage::disk('public')->assertMissing($path);
});

it('el artista da acceso a su community manager, que no ve dinero ni el equipo', function () {
    $this->actingAs($this->artistUser);
    Livewire::test(MyTeam::class)
        ->callAction('add', ['name' => 'Marta CM', 'email' => 'marta@example.com', 'password' => 'corta'])
        ->assertHasActionErrors(['password']);
    Livewire::test(MyTeam::class)
        ->callAction('add', ['name' => 'Marta CM', 'email' => 'marta@example.com', 'password' => 'una-clave-bien-larga'])
        ->assertHasNoActionErrors();

    $cm = User::query()->where('email', 'marta@example.com')->sole();
    expect($cm->isCommunityManager())->toBeTrue()
        ->and(ArtistMember::query()->where('artist_id', $this->artist->id)->where('user_id', $cm->id)->exists())->toBeTrue()
        ->and(SecurityEvent::query()->where('type', SecurityEventType::ArtistTeamChanged)->count())->toBe(1);

    $this->actingAs($cm);
    $this->get('/admin')->assertRedirect('/artista');
    $this->get('/artista')->assertOk()->assertSee('Equipo de Luna Bruma')->assertDontSee('Ver mis ventas');
    $this->get('/artista/redes')->assertOk()->assertSee('#LunaBruma');
    $this->get('/artista/gira/nuevo')->assertOk();
    $this->get('/artista/ventas')->assertForbidden();
    $this->get('/artista/equipo')->assertForbidden();

    $this->actingAs($this->artistUser);
    Livewire::test(MyTeam::class)->callTableAction('remove', $cm);
    expect($cm->fresh()->isCommunityManager())->toBeFalse()
        ->and(ArtistMember::query()->count())->toBe(0);
    $this->actingAs($cm->fresh())->get('/artista')->assertForbidden();
});

it('los QR van firmados y solo para enlaces de la web; el kit trae las fotos', function () {
    $product = Product::factory()->create(['store_id' => $this->store->id, 'name' => 'Camiseta Noches', 'status' => ProductStatus::Published]);
    Storage::disk('public')->put('products/luna/noches.jpg', 'foto');
    $product->images()->create(['path' => 'products/luna/noches.jpg']);
    $this->actingAs($this->artistUser);

    $url = Urls::home($this->store);
    $svg = $this->get(ArtistSpace::qr($url))->assertOk()->assertHeader('Content-Type', 'image/svg+xml');
    expect($svg->getContent())->toContain('<svg');
    $this->get(ArtistSpace::qr($url, 'png', true))->assertOk()->assertHeader('Content-Type', 'image/png')
        ->assertHeader('Content-Disposition', 'attachment; filename="qr-luna.png"');
    $this->get('/artista/qr?url='.urlencode($url))->assertForbidden();
    $this->get(ArtistSpace::qr('https://otra-web.example.com/'))->assertNotFound();

    $this->get('/artista/enlaces')->assertOk()->assertSee('Camiseta Noches')->assertSee('QR para imprenta');
    $this->get('/artista/redes')->assertOk()->assertSee('utm_source=instagram')->assertSee('Camiseta Noches');

    $zip = $this->get('/artista/kit-fotos')->assertOk()->assertHeader('Content-Type', 'application/zip');
    $file = $zip->baseResponse->getFile()->getPathname();
    $archive = new ZipArchive;
    $archive->open($file);
    expect($archive->getFromName('camiseta-noches-1.jpg'))->toBe('foto');
});

it('el superadmin ve el espacio de cualquier artista («Ver como…»), pero no publica en su nombre', function () {
    $other = Artist::factory()->create(['display_name' => 'Otro Artista']);
    $this->actingAs($this->admin);

    $this->get(route('filament.artista.view-as', ['artist' => $other->id]))->assertRedirect('/artista');
    $this->get('/artista')->assertOk()->assertSee('Estás viendo el espacio de');
    $this->get('/artista/gira/nuevo')->assertForbidden();

    $this->actingAs($this->artistUser)->get(route('filament.artista.view-as', ['artist' => $other->id]))->assertForbidden();
});
