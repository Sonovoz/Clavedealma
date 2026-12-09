<?php

namespace App\Filament\Artist\Widgets;

use App\Filament\ArtistWidgets\ReadsArtistSales;
use Filament\Widgets\Widget;

/**
 * «Dónde te compran»: unidades por provincia (o país), sumadas. Las zonas con menos de
 * SalesRegions::MIN_UNITS se agrupan, así nunca se puede adivinar quién compró (ADR 0032).
 */
class SalesByRegion extends Widget
{
    use ReadsArtistSales;

    protected static bool $isLazy = false;

    protected string $view = 'filament.artist-space.regions';

    protected int|string|array $columnSpan = 'full';

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        return ['regions' => $this->sales()->byRegion()];
    }
}
