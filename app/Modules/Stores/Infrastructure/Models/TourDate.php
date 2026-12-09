<?php

namespace App\Modules\Stores\Infrastructure\Models;

use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Contracts\TourStatus;
use App\Modules\Stores\Infrastructure\Models\Concerns\HasReview;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Carbon;

/**
 * Concierto de la gira de un artista (ADR 0032). Clave de Alma no vende entradas:
 * `ticket_url` es la web donde se compran y `ticket_clicks` cuenta cuántos fans fueron
 * desde su tienda (sin saber quiénes).
 *
 * @property int $id
 * @property int $artist_id
 * @property Carbon $starts_at
 * @property string $city
 * @property string $venue
 * @property string $country
 * @property ?string $ticket_url
 * @property ?string $ticket_vendor
 * @property ?int $price_from_cents
 * @property TourStatus $status
 * @property int $ticket_clicks
 * @property ContentReview $review
 * @property ?string $review_note
 * @property ?int $reviewed_by
 * @property ?Carbon $reviewed_at
 * @property ?int $created_by
 * @property-read Artist $artist
 */
class TourDate extends Model
{
    use HasReview;

    protected $guarded = ['id'];

    protected $attributes = ['status' => 'on_sale', 'review' => 'pending', 'country' => 'ES', 'ticket_clicks' => 0];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'status' => TourStatus::class,
            'review' => ContentReview::class,
            'price_from_cents' => 'integer',
            'ticket_clicks' => 'integer',
            'reviewed_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Artist, $this>
     */
    public function artist(): BelongsTo
    {
        return $this->belongsTo(Artist::class);
    }

    /**
     * Los que aún no han pasado (se ven hasta 6 horas después de empezar).
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeUpcoming(Builder $query): Builder
    {
        return $query->where('starts_at', '>=', now()->subHours(6))->orderBy('starts_at');
    }

    public function isPast(): bool
    {
        return $this->starts_at->lt(now()->subHours(6));
    }

    /** Se puede mandar al fan a comprar: publicado, por venir, a la venta y con enlace. */
    public function sellsTickets(): bool
    {
        return $this->isPublished() && ! $this->isPast() && $this->status->sellsTickets() && filled($this->ticket_url);
    }
}
