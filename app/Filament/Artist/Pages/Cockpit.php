<?php

namespace App\Filament\Artist\Pages;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Filament\Artist\Widgets\CockpitHero;
use App\Filament\Artist\Widgets\StageOverview;
use App\Filament\ArtistWidgets\ArtistKpis;
use App\Filament\ArtistWidgets\ArtistSalesChart;
use BackedEnum;
use Filament\Pages\Dashboard;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;

/**
 * «Mi portal»: la cabina del artista (ADR 0032). De un vistazo, su tienda, cómo van las
 * ventas de los últimos 30 días, su próximo concierto y lo que espera revisión, con
 * accesos directos a lo que más usa.
 */
class Cockpit extends Dashboard
{
    use InArtistSpace;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    public static function getNavigationLabel(): string
    {
        return 'Mi portal';
    }

    public function getTitle(): string|Htmlable
    {
        return 'Mi portal';
    }

    public function getHeading(): string|Htmlable
    {
        return '';
    }

    public function getWidgets(): array
    {
        return [CockpitHero::class, ArtistKpis::class, StageOverview::class, ArtistSalesChart::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
