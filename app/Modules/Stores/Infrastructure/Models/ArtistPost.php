<?php

namespace App\Modules\Stores\Infrastructure\Models;

use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Infrastructure\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Storage;

/**
 * Noticia o fotos de un artista para su tienda (ADR 0032). Las fotos van al disco
 * público (con nombre aleatorio) y salen en la tienda cuando el equipo lo aprueba.
 *
 * @property int $id
 * @property int $artist_id
 * @property string $title
 * @property ?string $body
 * @property ?list<string> $photos
 * @property ContentReview $review
 * @property ?string $review_note
 * @property ?int $reviewed_by
 * @property ?Carbon $reviewed_at
 * @property ?Carbon $published_at
 * @property ?int $created_by
 * @property Carbon $created_at
 * @property-read Artist $artist
 */
class ArtistPost extends Model
{
    use HasReview;

    public const DISK = 'public';

    public const MAX_PHOTOS = 10;

    protected $guarded = ['id'];

    protected $attributes = ['review' => 'pending'];

    protected function casts(): array
    {
        return [
            'photos' => 'array',
            'review' => ContentReview::class,
            'reviewed_at' => 'datetime',
            'published_at' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        // Al borrar la noticia, fuera también sus fotos.
        static::deleted(function (ArtistPost $post): void {
            if ($post->photos !== null && $post->photos !== []) {
                Storage::disk(self::DISK)->delete($post->photos);
            }
        });
    }

    /**
     * @return BelongsTo<Artist, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }
}
