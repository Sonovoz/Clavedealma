<?php

namespace App\Platform\Artists;

use App\Modules\Identity\Contracts\Role;
use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Security\SecurityEventType;
use App\Platform\Security\SecurityLog;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Throwable;

/**
 * Revisión de lo que publica un artista (ADR 0032): todo entra «Pendiente de revisión»,
 * el equipo de Clave de Alma lo aprueba (sale en la tienda), lo rechaza con una nota o
 * lo oculta. Cada cambio del artista vuelve a pasar por revisión. Avisa por la campana.
 */
final class ArtistContent
{
    /** El artista o su equipo lo ha creado o cambiado: a revisar. */
    public static function submitted(TourDate|ArtistPost $record): void
    {
        $record->forceFill(['review' => ContentReview::Pending, 'review_note' => null, 'reviewed_by' => null, 'reviewed_at' => null])->save();

        self::notify(
            User::role(Role::Superadmin->value)->get()->all(),
            'Para revisar: '.self::kind($record).' de '.$record->artist->display_name,
            self::describe($record),
            self::adminUrl($record),
            'heroicon-o-eye',
        );
    }

    public static function approve(TourDate|ArtistPost $record, User $by): void
    {
        self::decide($record, $by, ContentReview::Published, null);
    }

    public static function reject(TourDate|ArtistPost $record, User $by, ?string $note): void
    {
        self::decide($record, $by, ContentReview::Rejected, $note);
    }

    public static function hide(TourDate|ArtistPost $record, User $by, ?string $note): void
    {
        self::decide($record, $by, ContentReview::Hidden, $note);
    }

    public static function kind(TourDate|ArtistPost $record): string
    {
        return $record instanceof TourDate ? 'fecha de gira' : 'noticia';
    }

    public static function describe(TourDate|ArtistPost $record): string
    {
        return $record instanceof TourDate
            ? $record->starts_at->translatedFormat('j M Y, H:i').' · '.$record->city.' · '.$record->venue
            : $record->title;
    }

    /** Cuántas cosas esperan al equipo (insignia del menú en /admin). */
    public static function pendingCount(string $model): int
    {
        try {
            return $model::query()->where('review', ContentReview::Pending->value)->count();
        } catch (Throwable) {
            return 0;
        }
    }

    private static function decide(TourDate|ArtistPost $record, User $by, ContentReview $review, ?string $note): void
    {
        $note = filled($note) ? mb_substr(trim((string) $note), 0, 500) : null;
        $data = ['review' => $review, 'review_note' => $note, 'reviewed_by' => $by->id, 'reviewed_at' => now()];
        if ($record instanceof ArtistPost && $review === ContentReview::Published && $record->published_at === null) {
            $data['published_at'] = now();
        }
        $record->forceFill($data)->save();

        SecurityLog::record(
            SecurityEventType::ArtistContentReviewed,
            ucfirst(self::kind($record)).' de '.$record->artist->display_name.': '.$review->label(),
            self::describe($record),
            ['model' => class_basename($record), 'id' => $record->id, 'review' => $review->value],
        );

        $title = match ($review) {
            ContentReview::Published => '¡Publicado en tu tienda!',
            ContentReview::Rejected => 'Tu '.self::kind($record).' necesita cambios',
            default => 'Hemos ocultado tu '.self::kind($record),
        };
        $body = self::describe($record).($note === null ? '' : ' — '.$note);

        self::notify(self::artistPeople($record), $title, $body, self::artistUrl($record), $review === ContentReview::Published ? 'heroicon-o-sparkles' : 'heroicon-o-pencil-square');
    }

    /**
     * El artista y quien lo creó (su community manager), sin repetir.
     *
     * @return list<User>
     */
    private static function artistPeople(TourDate|ArtistPost $record): array
    {
        $ids = array_filter([$record->artist->user_id, $record->created_by]);

        return User::query()->whereKey(array_values(array_unique($ids)))->get()->all();
    }

    /**
     * @param  list<User>  $users
     */
    private static function notify(array $users, string $title, string $body, string $url, string $icon): void
    {
        if ($users === []) {
            return;
        }
        try {
            Notification::make()
                ->title($title)
                ->body($body)
                ->icon($icon)
                ->actions([Action::make('open')->label('Abrir')->url($url)->markAsRead()])
                ->sendToDatabase($users);
        } catch (Throwable) {
            // La campana es un extra: si falla, la revisión sigue adelante.
        }
    }

    private static function adminUrl(TourDate|ArtistPost $record): string
    {
        return url('/admin/'.($record instanceof TourDate ? 'gira-de-artistas' : 'noticias-de-artistas').'?tableFilters[review][value]=pending');
    }

    private static function artistUrl(TourDate|ArtistPost $record): string
    {
        return url('/artista/'.($record instanceof TourDate ? 'gira' : 'noticias'));
    }
}
