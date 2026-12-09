<?php

namespace App\Filament\Artist\Widgets;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Platform\Artists\ArtistScope;
use App\Platform\Artists\ArtistSpace;
use App\Storefront\Urls;
use Filament\Widgets\Widget;

/** Cabecera de «Mi portal»: saludo, su tienda en grande y los accesos directos. */
class CockpitHero extends Widget
{
    use InArtistSpace;

    protected static bool $isLazy = false;

    protected string $view = 'filament.artist-space.cockpit-hero';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = static::viewer();
        $artist = static::currentArtist();
        $store = ArtistSpace::mainStore($artist);
        $hour = (int) now()->format('G');

        return [
            'artist' => $artist,
            'greeting' => match (true) {
                $hour < 6 => 'Buenas noches',
                $hour < 14 => 'Buenos días',
                $hour < 21 => 'Buenas tardes',
                default => 'Buenas noches',
            },
            'firstName' => $user === null ? '' : strtok($user->name, ' '),
            'isTeam' => $user !== null && $user->isCommunityManager(),
            'isAdmin' => $user !== null && $user->isSuperadmin(),
            'artists' => $user !== null && $user->isSuperadmin() ? ArtistScope::options() : [],
            'store' => $store,
            'storeUrl' => $store === null ? null : Urls::home($store),
            'storeLabel' => $store === null ? null : Urls::label($store),
            'live' => $store !== null && $store->status === StoreStatus::Published,
            'qr' => $store === null ? null : ArtistSpace::qr(Urls::home($store)),
            'counters' => ArtistSpace::counters($artist),
            'next' => ArtistSpace::nextDate($artist),
            'seesMoney' => ArtistScope::seesMoney($user),
        ];
    }
}
