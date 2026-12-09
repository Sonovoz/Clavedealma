<?php

namespace App\Filament\Artist\Widgets;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use Filament\Widgets\Widget;

/** «Tu escenario»: próximas fechas y últimas noticias, con su estado de revisión. */
class StageOverview extends Widget
{
    use InArtistSpace;

    protected static bool $isLazy = false;

    protected string $view = 'filament.artist-space.stage-overview';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $artist = static::currentArtist();

        return [
            'dates' => $artist === null ? collect() : TourDate::query()->where('artist_id', $artist->id)->upcoming()->limit(4)->get(),
            'posts' => $artist === null ? collect() : ArtistPost::query()->where('artist_id', $artist->id)->latest()->limit(3)->get(),
        ];
    }
}
