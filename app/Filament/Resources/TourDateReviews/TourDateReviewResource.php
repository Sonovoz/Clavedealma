<?php

namespace App\Filament\Resources\TourDateReviews;

use App\Filament\Resources\TourDateReviews\Pages\EditTourDateReview;
use App\Filament\Resources\TourDateReviews\Pages\ListTourDateReviews;
use App\Filament\Support\ArtistContentForms;
use App\Filament\Support\ReviewActions;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Contracts\TourStatus;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistContent;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * *Tiendas → Gira de artistas* (ADR 0032): los conciertos que mandan los artistas, para
 * revisarlos antes de que salgan en su tienda. Solo superadministradores.
 */
class TourDateReviewResource extends Resource
{
    protected static ?string $model = TourDate::class;

    protected static ?string $slug = 'gira-de-artistas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedTicket;

    protected static string|UnitEnum|null $navigationGroup = 'Tiendas';

    protected static ?string $navigationLabel = 'Gira de artistas';

    protected static ?string $modelLabel = 'concierto';

    protected static ?string $pluralModelLabel = 'gira de artistas';

    protected static ?int $navigationSort = 4;

    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user instanceof User && $user->isSuperadmin();
    }

    public static function canCreate(): bool
    {
        return false;
    }

    public static function getNavigationBadge(): ?string
    {
        $count = ArtistContent::pendingCount(TourDate::class);

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string
    {
        return 'warning';
    }

    public static function getNavigationBadgeTooltip(): ?string
    {
        return 'Pendientes de revisión';
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ArtistContentForms::tourDate());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('artist'))
            ->defaultSort('starts_at')
            ->columns([
                TextColumn::make('artist.display_name')->label('Artista')->sortable(),
                TextColumn::make('starts_at')->label('Fecha')->dateTime('D j M Y · H:i')->sortable(),
                TextColumn::make('city')->label('Ciudad')->description(fn (TourDate $r): string => $r->venue)->searchable(),
                TextColumn::make('status')->label('Estado')->badge()
                    ->formatStateUsing(fn (TourStatus $state): string => $state->label())
                    ->color(fn (TourStatus $state): string => $state->color()),
                TextColumn::make('ticket_url')->label('Entradas')->limit(40)->url(fn (TourDate $r): ?string => $r->ticket_url, true)
                    ->description(fn (TourDate $r): ?string => $r->ticket_vendor),
                TextColumn::make('review')->label('Revisión')->badge()
                    ->formatStateUsing(fn (ContentReview $state): string => $state->label())
                    ->color(fn (ContentReview $state): string => $state->color()),
                TextColumn::make('ticket_clicks')->label('Clics')->numeric()->alignEnd()->toggleable(),
            ])
            ->filters([
                SelectFilter::make('review')->label('Revisión')
                    ->options(array_combine(array_column(ContentReview::cases(), 'value'), array_map(fn (ContentReview $r): string => $r->label(), ContentReview::cases()))),
            ])
            ->recordActions([...ReviewActions::make(), ActionGroup::make([EditAction::make()])])
            ->emptyStateHeading('Nada que revisar')
            ->emptyStateDescription('Aquí llegan los conciertos que los artistas añaden en su espacio.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListTourDateReviews::route('/'),
            'edit' => EditTourDateReview::route('/{record}/editar'),
        ];
    }
}
