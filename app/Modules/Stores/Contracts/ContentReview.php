<?php

namespace App\Modules\Stores\Contracts;

use App\Support\Contracts\HasLabel;

/**
 * Revisión de lo que publica un artista en su tienda: fechas de gira, noticias y fotos
 * (ADR 0032). Lo nuevo o cambiado queda «Pendiente» hasta que el equipo lo aprueba.
 */
enum ContentReview: string implements HasLabel
{
    case Pending = 'pending';
    case Published = 'published';
    case Rejected = 'rejected';
    case Hidden = 'hidden';

    public function label(): string
    {
        return match ($this) {
            self::Pending => 'Pendiente de revisión',
            self::Published => 'Publicado',
            self::Rejected => 'No publicado',
            self::Hidden => 'Oculto',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::Pending => 'warning',
            self::Published => 'success',
            self::Rejected => 'danger',
            self::Hidden => 'gray',
        };
    }
}
