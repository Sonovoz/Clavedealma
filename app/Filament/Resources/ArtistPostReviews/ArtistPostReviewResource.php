<?php

namespace App\Filament\Resources\ArtistPostReviews;

use App\Filament\Resources\ArtistPostReviews\Pages\EditArtistPostReview;
use App\Filament\Resources\ArtistPostReviews\Pages\ListArtistPostReviews;
use App\Filament\Support\ArtistContentForms;
use App\Filament\Support\ReviewActions;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Platform\Artists\ArtistContent;
use BackedEnum;
use Filament\Actions\ActionGroup;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use UnitEnum;

/**
 * *Tiendas → Noticias de artistas* (ADR 0032): noticias y fotos de los artistas, para
 * revisarlas antes de que salgan en su tienda. Solo superadministradores.
 */
class ArtistPostReviewResource extends Resource
{
    protected static ?string $model = ArtistPost::class;

    protected static ?string $slug = 'noticias-de-artistas';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Tiendas';

    protected static ?string $navigationLabel = 'Noticias de artistas';

    protected static ?string $modelLabel = 'noticia';

    protected static ?string $pluralModelLabel = 'noticias de artistas';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 5;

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
        $count = ArtistContent::pendingCount(ArtistPost::class);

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
        return $schema->components(ArtistContentForms::post());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->modifyQueryUsing(fn ($query) => $query->with('artist'))
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('photos')->label('')->disk(ArtistPost::DISK)->imageHeight(56)->stacked()->limit(4),
                TextColumn::make('artist.display_name')->label('Artista')->sortable(),
                TextColumn::make('title')->label('Título')->searchable()->wrap()
                    ->description(fn (ArtistPost $r): ?string => $r->body === null ? null : str($r->body)->limit(120)->toString()),
                TextColumn::make('review')->label('Revisión')->badge()
                    ->formatStateUsing(fn (ContentReview $state): string => $state->label())
                    ->color(fn (ContentReview $state): string => $state->color()),
                TextColumn::make('created_at')->label('Enviada')->since()->sortable(),
            ])
            ->filters([
                SelectFilter::make('review')->label('Revisión')
                    ->options(array_combine(array_column(ContentReview::cases(), 'value'), array_map(fn (ContentReview $r): string => $r->label(), ContentReview::cases()))),
            ])
            ->recordActions([...ReviewActions::make(), ActionGroup::make([EditAction::make()])])
            ->emptyStateHeading('Nada que revisar')
            ->emptyStateDescription('Aquí llegan las noticias y fotos que los artistas publican en su espacio.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArtistPostReviews::route('/'),
            'edit' => EditArtistPostReview::route('/{record}/editar'),
        ];
    }
}
