<?php

namespace App\Filament\Artist\Pages;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Http\Controllers\ArtistSpace\QrCodeController;
use App\Platform\Artists\ArtistSpace;
use App\Storefront\StoreCatalog;
use App\Storefront\Urls;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * «Enlaces y QR» (ADR 0032): la dirección de su tienda, de cada colección y de cada
 * artículo, para copiar o llevar en QR (SVG para imprenta, PNG para redes). Para el
 * cartel del concierto, el merchandising o la bio de Instagram.
 */
class LinksAndQr extends Page
{
    use InArtistSpace;

    protected string $view = 'filament.artist-space.links';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedQrCode;

    protected static string|UnitEnum|null $navigationGroup = 'Mi tienda';

    protected static ?string $navigationLabel = 'Enlaces y QR';

    protected static ?string $title = 'Enlaces y códigos QR';

    protected static ?string $slug = 'enlaces';

    protected static ?int $navigationSort = 2;

    public static function canAccess(): bool
    {
        return static::currentArtist() !== null;
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $stores = [];
        foreach (ArtistSpace::stores(static::currentArtist()) as $store) {
            $links = [['label' => 'Portada de la tienda', 'url' => Urls::home($store)]];
            foreach (app(StoreCatalog::class)->collections($store) as $c) {
                $links[] = ['label' => 'Colección · '.$c->name, 'url' => Urls::collection($store, $c->slug)];
            }
            foreach (ArtistSpace::products($store) as $card) {
                $links[] = ['label' => $card['name'], 'url' => $card['url']];
            }
            $stores[] = ['store' => $store, 'label' => Urls::label($store), 'links' => $links];
        }

        return ['stores' => $stores, 'png' => QrCodeController::canPng()];
    }
}
