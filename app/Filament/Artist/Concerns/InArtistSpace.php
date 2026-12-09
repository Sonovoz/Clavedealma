<?php

namespace App\Filament\Artist\Concerns;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Platform\Artists\ArtistScope;

/** El artista de la persona que mira el Espacio del artista (ADR 0032). */
trait InArtistSpace
{
    protected static function viewer(): ?User
    {
        $user = auth()->user();

        return $user instanceof User ? $user : null;
    }

    protected static function currentArtist(): ?Artist
    {
        return ArtistScope::artist(static::viewer());
    }
}
