<?php

namespace App\Filament\Artist\Pages;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Filament\Artist\Widgets\SalesByRegion;
use App\Filament\ArtistWidgets\ArtistDailyTable;
use App\Filament\ArtistWidgets\ArtistKpis;
use App\Filament\ArtistWidgets\ArtistSalesChart;
use App\Filament\ArtistWidgets\ArtistTopProducts;
use App\Platform\Artists\ArtistSales;
use App\Platform\Artists\ArtistScope;
use BackedEnum;
use Filament\Forms\Components\Select;
use Filament\Pages\Dashboard;
use Filament\Pages\Dashboard\Concerns\HasFiltersForm;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Contracts\Support\Htmlable;
use UnitEnum;

/**
 * «Mis ventas» (ADR 0023 y 0032): por día, por producto y por provincia, siempre sumadas
 * y sin ningún dato de cliente. Solo la ven el artista y el equipo de Clave de Alma.
 */
class MySales extends Dashboard
{
    use HasFiltersForm, InArtistSpace;

    protected static string $routePath = 'ventas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPresentationChartLine;

    protected static string|UnitEnum|null $navigationGroup = 'Mi tienda';

    protected static ?int $navigationSort = 1;

    public static function canAccess(): bool
    {
        return ArtistScope::seesMoney(static::viewer());
    }

    public static function getNavigationLabel(): string
    {
        return 'Mis ventas';
    }

    public function getTitle(): string|Htmlable
    {
        return 'Mis ventas';
    }

    public function getSubheading(): ?string
    {
        return 'Pedidos pagados de tus tiendas. Sin datos de clientes: solo cifras sumadas.';
    }

    public function filtersForm(Schema $schema): Schema
    {
        return $schema->components([
            Select::make('period')
                ->label('Periodo')
                ->options(ArtistSales::PERIODS)
                ->default('30d')
                ->selectablePlaceholder(false),
        ]);
    }

    public function getWidgets(): array
    {
        return [ArtistKpis::class, ArtistSalesChart::class, SalesByRegion::class, ArtistTopProducts::class, ArtistDailyTable::class];
    }

    public function getColumns(): int|array
    {
        return 1;
    }
}
