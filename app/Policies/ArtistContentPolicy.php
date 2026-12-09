<?php

namespace App\Policies;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Platform\Artists\ArtistScope;

/**
 * Lo que publica un artista en su tienda: gira, noticias y fotos (ADR 0032).
 * El artista y su community manager crean, cambian y quitan lo suyo; el equipo de
 * Clave de Alma (superadmin) lo revisa y decide si sale. Nadie toca lo de otro artista.
 * (El superadmin pasa todas las políticas por Gate::before; en /artista solo mira:
 * ReadOnlyForSuperadmin.)
 */
class ArtistContentPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isSuperadmin() || ArtistScope::artist($user) !== null;
    }

    public function view(User $user, TourDate|ArtistPost $record): bool
    {
        return $user->isSuperadmin() || $this->owns($user, $record);
    }

    /** El superadmin no crea contenido en nombre de un artista: lo revisa. */
    public function create(User $user): bool
    {
        return ! $user->isSuperadmin() && ArtistScope::artist($user) !== null;
    }

    public function update(User $user, TourDate|ArtistPost $record): bool
    {
        return $user->isSuperadmin() || $this->owns($user, $record);
    }

    public function delete(User $user, TourDate|ArtistPost $record): bool
    {
        return $user->isSuperadmin() || $this->owns($user, $record);
    }

    public function deleteAny(User $user): bool
    {
        return false;
    }

    /** Aprobar, rechazar u ocultar: solo el equipo de Clave de Alma. */
    public function review(User $user): bool
    {
        return $user->isSuperadmin();
    }

    public function restore(User $user): bool
    {
        return false;
    }

    public function restoreAny(User $user): bool
    {
        return false;
    }

    public function forceDelete(User $user): bool
    {
        return false;
    }

    public function forceDeleteAny(User $user): bool
    {
        return false;
    }

    public function reorder(User $user): bool
    {
        return false;
    }

    public function replicate(User $user): bool
    {
        return false;
    }

    private function owns(User $user, TourDate|ArtistPost $record): bool
    {
        return ! $user->isSuperadmin() && ArtistScope::artist($user)?->id === $record->artist_id;
    }
}
