<?php

namespace App\Filament\Artist\Resources\TourDates;

use App\Filament\Artist\Concerns\ReadOnlyForSuperadmin;
use App\Filament\Artist\Resources\TourDates\Pages\CreateTourDate;
use App\Filament\Artist\Resources\TourDates\Pages\EditTourDate;
use App\Filament\Artist\Resources\TourDates\Pages\ListTourDates;
use App\Filament\Support\ArtistContentForms;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Contracts\TourStatus;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistScope;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * «Gira y conciertos» del Espacio del artista (ADR 0032): sus fechas, con el enlace donde
 * se venden las entradas. Salen en su tienda («Próximas fechas») cuando el equipo las revisa.
 */
class TourDateResource extends Resource
{
    use ReadOnlyForSuperadmin;

    protected static ?string $model = TourDate::class;

    protected static ?string $slug = 'gira';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Mi escenario';

    protected static ?string $navigationLabel = 'Gira y conciertos';

    protected static ?string $modelLabel = 'concierto';

    protected static ?string $pluralModelLabel = 'gira y conciertos';

    protected static ?int $navigationSort = 1;

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()->where('artist_id', ArtistScope::artist($user instanceof User ? $user : null)->id ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ArtistContentForms::tourDate());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('starts_at')->label('Fecha')->dateTime('D j M Y · H:i')->sortable()
                    ->description(fn (TourDate $r): ?string => $r->isPast() ? 'Ya pasó' : null),
                TextColumn::make('city')->label('Ciudad')->description(fn (TourDate $r): string => $r->venue)->searchable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (TourStatus $state): string => $state->label())
                    ->color(fn (TourStatus $state): string => $state->color()),
                TextColumn::make('review')->label('Revisión')->badge()
                    ->formatStateUsing(fn (ContentReview $state): string => $state->label())
                    ->color(fn (ContentReview $state): string => $state->color())
                    ->description(fn (TourDate $r): ?string => $r->review_note),
                TextColumn::make('ticket_clicks')->label('Fans a entradas')->numeric()->alignEnd()
                    ->tooltip('Cuántas veces han pulsado «Comprar entradas» en tu tienda.'),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Tu gira empieza aquí')
            ->emptyStateDescription('Añade tus conciertos con el enlace de venta de entradas y tus fans los verán en tu tienda.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTourDates::route('/'),
            'create' => CreateTourDate::route('/nuevo'),
            'edit' => EditTourDate::route('/{record}/editar'),
        ];
    }
}
