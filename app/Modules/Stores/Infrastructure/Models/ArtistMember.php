<?php

namespace App\Modules\Stores\Infrastructure\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Persona del equipo de un artista (ADR 0032): su community manager. Entra en el Espacio
 * del artista y lleva gira, noticias, fotos y recursos para redes; no ve ventas ni dinero.
 *
 * @property int $id
 * @property int $artist_id
 * @property int $user_id
 * @property string $role
 * @property-read Artist $artist
 */
class ArtistMember extends Model
{
    public const COMMUNITY_MANAGER = 'community_manager';

    protected $guarded = ['id'];

    /**
     * @return BelongsTo<Artist, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }
}
