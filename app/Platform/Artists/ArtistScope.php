<?php

namespace App\Platform\Artists;

use App\Modules\Identity\Infrastructure\Models\User;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Modules\Stores\Infrastructure\Models\ArtistMember;

/**
 * Qué artista ve cada persona en su espacio (ADR 0023 y 0032):
 * - el artista, el suyo (Artist.user_id);
 * - su community manager, el del artista para el que trabaja (artist_members);
 * - el superadministrador, el que elija (para verlo como ellos).
 */
final class ArtistScope
{
    /** Artista que el superadmin está viendo en /artista («Ver como…»). */
    public const SESSION = 'artist_space.as';

    public static function artist(?User $user, ?int $chosen = null): ?Artist
    {
        if ($user === null) {
            return null;
        }
        if ($user->isSuperadmin()) {
            return Artist::query()->find($chosen ?? self::chosen()) ?? Artist::query()->orderBy('display_name')->first();
        }
        if ($user->isArtist()) {
            return Artist::query()->where('user_id', $user->id)->first();
        }
        if ($user->isCommunityManager()) {
            $artistId = ArtistMember::query()->where('user_id', $user->id)->value('artist_id');

            return $artistId === null ? null : Artist::query()->find($artistId);
        }

        return null;
    }

    public static function chosen(): ?int
    {
        $id = session(self::SESSION);

        return is_numeric($id) ? (int) $id : null;
    }

    /** Ve el dinero (ventas y comisiones): el artista y el superadmin; su equipo, no. */
    public static function seesMoney(?User $user): bool
    {
        return $user !== null && ($user->isSuperadmin() || $user->isArtist());
    }

    /** Lleva su equipo («Mi equipo»): solo el propio artista. */
    public static function managesTeam(?User $user): bool
    {
        return $user !== null && $user->isArtist() && self::artist($user) !== null;
    }

    /**
     * @return list<int>
     */
    public static function storeIds(?Artist $artist): array
    {
        return $artist === null ? [] : array_values(array_map('intval', $artist->stores()->pluck('id')->all()));
    }

    /**
     * @return array<int, string>
     */
    public static function options(): array
    {
        return Artist::query()->orderBy('display_name')->pluck('display_name', 'id')->all();
    }
}
