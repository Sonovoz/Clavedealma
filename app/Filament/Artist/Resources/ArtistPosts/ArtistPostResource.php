<?php

namespace App\Filament\Artist\Resources\ArtistPosts;

use App\Filament\Artist\Concerns\ReadOnlyForSuperadmin;
use App\Filament\Artist\Resources\ArtistPosts\Pages\CreateArtistPost;
use App\Filament\Artist\Resources\ArtistPosts\Pages\EditArtistPost;
use App\Filament\Artist\Resources\ArtistPosts\Pages\ListArtistPosts;
use App\Filament\Support\ArtistContentForms;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Platform\Artists\ArtistScope;
use BackedEnum;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use UnitEnum;

/**
 * «Noticias y fotos» del Espacio del artista (ADR 0032): lo que cuenta a sus fans, que
 * sale en su tienda cuando el equipo lo revisa.
 */
class ArtistPostResource extends Resource
{
    use ReadOnlyForSuperadmin;

    protected static ?string $model = ArtistPost::class;

    protected static ?string $slug = 'noticias';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedPhoto;

    protected static string|UnitEnum|null $navigationGroup = 'Mi escenario';

    protected static ?string $navigationLabel = 'Noticias y fotos';

    protected static ?string $modelLabel = 'noticia';

    protected static ?string $pluralModelLabel = 'noticias y fotos';

    protected static ?string $recordTitleAttribute = 'title';

    protected static ?int $navigationSort = 2;

    public static function getEloquentQuery(): Builder
    {
        $user = auth()->user();

        return parent::getEloquentQuery()->where('artist_id', ArtistScope::artist($user instanceof User ? $user : null)->id ?? 0);
    }

    public static function form(Schema $schema): Schema
    {
        return $schema->components(ArtistContentForms::post());
    }

    public static function table(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                ImageColumn::make('photos')->label('')->disk(ArtistPost::DISK)->imageHeight(56)->stacked()->limit(3),
                TextColumn::make('title')->label('Título')->searchable()->wrap(),
                TextColumn::make('review')->label('Revisión')->badge()
                    ->formatStateUsing(fn (ContentReview $state): string => $state->label())
                    ->color(fn (ContentReview $state): string => $state->color())
                    ->description(fn (ArtistPost $r): ?string => $r->review_note),
                TextColumn::make('created_at')->label('Creada')->since(),
            ])
            ->recordActions([EditAction::make(), DeleteAction::make()])
            ->emptyStateHeading('Cuéntales algo a tus fans')
            ->emptyStateDescription('Un ensayo, una sesión de fotos, la prenda que más te gusta… Sale en tu tienda cuando lo revisamos.');
    }

    public static function getPages(): array
    {
        return [
            'index' => ListArtistPosts::route('/'),
            'create' => CreateArtistPost::route('/nueva'),
            'edit' => EditArtistPost::route('/{record}/editar'),
        ];
    }
}
