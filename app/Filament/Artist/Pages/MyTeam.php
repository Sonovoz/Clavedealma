<?php

namespace App\Filament\Artist\Pages;

use App\Filament\Artist\Concerns\InArtistSpace;
use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\ArtistMember;
use App\Platform\Artists\ArtistScope;
use App\Platform\Security\SecurityEventType;
use App\Platform\Security\SecurityLog;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Concerns\InteractsWithTable;
use Filament\Tables\Contracts\HasTable;
use Filament\Tables\Table;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rules\Password;
use UnitEnum;

/**
 * «Mi equipo» (ADR 0032): el artista da acceso a su community manager. Este entra en
 * /artista con su propio usuario y lleva la gira, las noticias, las fotos y las redes,
 * pero no ve dinero (ventas ni comisiones). Solo el artista lo gestiona.
 */
class MyTeam extends Page implements HasTable
{
    use InArtistSpace, InteractsWithTable;

    protected string $view = 'filament.artist-space.team';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedUserGroup;

    protected static string|UnitEnum|null $navigationGroup = 'Mi cuenta';

    protected static ?string $navigationLabel = 'Mi equipo';

    protected static ?string $title = 'Mi equipo';

    protected static ?string $slug = 'equipo';

    public static function canAccess(): bool
    {
        return ArtistScope::managesTeam(static::viewer());
    }

    public function getSubheading(): ?string
    {
        return 'Da acceso a tu community manager. Verá tu gira, noticias, fotos y recursos para redes; nunca tus ventas ni tus comisiones.';
    }

    public function table(Table $table): Table
    {
        $artistId = static::currentArtist()->id ?? 0;

        return $table
            ->query(fn () => User::query()->whereIn('id', ArtistMember::query()->where('artist_id', $artistId)->select('user_id')))
            ->columns([
                TextColumn::make('name')->label('Nombre'),
                TextColumn::make('email')->label('Email'),
                TextColumn::make('created_at')->label('Con acceso desde')->date('j M Y'),
            ])
            ->recordActions([
                Action::make('remove')
                    ->label('Quitar acceso')
                    ->icon(Heroicon::OutlinedUserMinus)
                    ->color('danger')
                    ->requiresConfirmation()
                    ->modalDescription('Dejará de poder entrar en tu espacio. Lo que haya publicado se queda.')
                    ->action(fn (User $record) => $this->remove($record)),
            ])
            ->emptyStateHeading('Aún no tienes equipo')
            ->emptyStateDescription('Pulsa «Añadir community manager» para que te ayude con la gira, las noticias y las redes.')
            ->paginated(false);
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('add')
                ->label('Añadir community manager')
                ->icon(Heroicon::OutlinedUserPlus)
                ->schema([
                    TextInput::make('name')->label('Nombre')->required()->maxLength(120),
                    TextInput::make('email')->label('Email')->email()->required()->maxLength(190)->unique('users', 'email'),
                    TextInput::make('password')->label('Contraseña')->password()->revealable()->required()
                        ->rule(Password::min(12))
                        ->helperText('Mínimo 12 caracteres. Dásela en persona o por un canal seguro; podrá cambiarla en «Mi perfil».'),
                ])
                ->action(fn (array $data) => $this->add($data)),
        ];
    }

    /**
     * @param  array{name: string, email: string, password: string}  $data
     */
    private function add(array $data): void
    {
        $artist = static::currentArtist();
        abort_unless($artist !== null && static::canAccess(), 403);

        $user = DB::transaction(function () use ($artist, $data): User {
            $user = User::query()->create(['name' => $data['name'], 'email' => strtolower($data['email']), 'password' => $data['password']]);
            $user->assignRole(Role::CommunityManager->value);
            ArtistMember::query()->create(['artist_id' => $artist->id, 'user_id' => $user->id, 'role' => ArtistMember::COMMUNITY_MANAGER]);

            return $user;
        });

        SecurityLog::record(SecurityEventType::ArtistTeamChanged, "{$artist->display_name} da acceso a su community manager {$user->email}.", 'Artista #'.$artist->id, ['user_id' => $user->id]);
        Notification::make()->success()->title('Acceso creado')->body("{$user->name} ya puede entrar en ".url('/artista').' con su email.')->send();
    }

    private function remove(User $user): void
    {
        $artist = static::currentArtist();
        abort_unless($artist !== null && static::canAccess(), 403);
        $member = ArtistMember::query()->where('artist_id', $artist->id)->where('user_id', $user->id)->first();
        abort_if($member === null, 404);

        DB::transaction(function () use ($member, $user): void {
            $member->delete();
            $user->removeRole(Role::CommunityManager->value);
        });

        SecurityLog::record(SecurityEventType::ArtistTeamChanged, "{$artist->display_name} quita el acceso a {$user->email}.", 'Artista #'.$artist->id, ['user_id' => $user->id]);
        Notification::make()->success()->title('Acceso quitado')->send();
    }
}
