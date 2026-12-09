<?php

namespace App\Filament\Support;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistContent;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;

/**
 * «Aprobar», «Pedir cambios» y «Ocultar» lo que publica un artista (ADR 0032). Solo el
 * equipo de Clave de Alma (política `review`). El artista se entera por su campana.
 */
final class ReviewActions
{
    /**
     * @return list<Action>
     */
    public static function make(): array
    {
        $can = fn (): bool => auth()->user()?->can('review', TourDate::class) ?? false;
        $user = function (): User {
            $u = auth()->user();
            abort_unless($u instanceof User && $u->isSuperadmin(), 403);

            return $u;
        };
        $note = fn (): Textarea => Textarea::make('note')->label('Nota para el artista')->rows(3)->maxLength(500);

        return [
            Action::make('approve')
                ->label('Aprobar')
                ->icon(Heroicon::OutlinedCheckCircle)
                ->color('success')
                ->visible(fn (TourDate|ArtistPost $record): bool => $can() && $record->review !== ContentReview::Published)
                ->requiresConfirmation()
                ->modalDescription('Saldrá en la tienda del artista ahora mismo.')
                ->action(function (TourDate|ArtistPost $record) use ($user): void {
                    ArtistContent::approve($record->loadMissing('artist'), $user());
                    Notification::make()->success()->title('Publicado en la tienda')->send();
                }),
            Action::make('reject')
                ->label('Pedir cambios')
                ->icon(Heroicon::OutlinedPencilSquare)
                ->color('warning')
                ->visible(fn (TourDate|ArtistPost $record): bool => $can() && $record->review === ContentReview::Pending)
                ->schema([$note()->required()->helperText('Qué tiene que cambiar. La verá en su espacio.')])
                ->action(function (TourDate|ArtistPost $record, array $data) use ($user): void {
                    ArtistContent::reject($record->loadMissing('artist'), $user(), $data['note'] ?? null);
                    Notification::make()->success()->title('Devuelto al artista')->send();
                }),
            Action::make('hide')
                ->label('Ocultar')
                ->icon(Heroicon::OutlinedEyeSlash)
                ->color('gray')
                ->visible(fn (TourDate|ArtistPost $record): bool => $can() && $record->review === ContentReview::Published)
                ->schema([$note()->helperText('Opcional: por qué se retira.')])
                ->action(function (TourDate|ArtistPost $record, array $data) use ($user): void {
                    ArtistContent::hide($record->loadMissing('artist'), $user(), $data['note'] ?? null);
                    Notification::make()->success()->title('Retirado de la tienda')->send();
                }),
        ];
    }
}
