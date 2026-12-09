<?php

namespace App\Filament\Artist\Pages;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Platform\Artists\ArtistSpace;
use App\Storefront\Urls;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * «Recursos para redes» (ADR 0032): lo que necesita el community manager del artista para
 * mover la tienda sin pedir nada: textos para copiar, hashtags, enlaces por red con UTM
 * (para saber de dónde llegan las visitas), las fotos de cada artículo y el ZIP con todas.
 */
class SocialKit extends Page
{
    use InArtistSpace;

    protected string $view = 'filament.artist-space.social-kit';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMegaphone;

    protected static string|UnitEnum|null $navigationGroup = 'Mi comunidad';

    protected static ?string $navigationLabel = 'Recursos para redes';

    protected static ?string $title = 'Recursos para redes';

    protected static ?string $slug = 'redes';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return static::currentArtist() !== null;
    }

    public function getSubheading(): ?string
    {
        return 'Todo listo para tu community manager: textos, hashtags, enlaces medibles y fotos de cada artículo.';
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $artist = static::currentArtist();
        $store = ArtistSpace::mainStore($artist);
        if ($artist === null || $store === null) {
            return ['store' => null];
        }
        $home = Urls::home($store);
        $campaign = $store->subdomain;

        return [
            'store' => $store,
            'label' => Urls::label($store),
            'captions' => ArtistSpace::captions($artist, $store, ArtistSpace::nextDate($artist)),
            'hashtags' => ArtistSpace::hashtags($artist),
            'networks' => array_map(fn (string $name, string $key): array => ['name' => $name, 'url' => ArtistSpace::tagged($home, $key, $campaign)], ArtistSpace::NETWORKS, array_keys(ArtistSpace::NETWORKS)),
            'products' => array_map(fn (array $c): array => $c + ['tagged' => ArtistSpace::tagged($c['url'], 'instagram', $campaign)], ArtistSpace::products($store)),
            'kitUrl' => route('filament.artista.kit'),
        ];
    }
}
