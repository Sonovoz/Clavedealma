<?php

namespace App\Modules\Stores\Infrastructure\Models\Concerns;

use App\Modules\Stores\Contracts\ContentReview;
use Illuminate\Database\Eloquent\Builder;

/**
 * Lo que publica un artista (ADR 0032): solo sale en la tienda si está «Publicado».
 */
trait HasReview
{
    /**
     * @param  Builder<static>  $query
     * @return Builder<static>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('review', ContentReview::Published->value);
    }

    public function isPublished(): bool
    {
        return $this->review === ContentReview::Published;
    }
}
