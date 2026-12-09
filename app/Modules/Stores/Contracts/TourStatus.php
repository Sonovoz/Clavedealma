<?php

namespace App\Modules\Stores\Contracts;

use App\Support\Contracts\HasLabel;

/**
 * Estado de un concierto (ADR 0032). Clave de Alma no vende entradas: solo enlaza a quien
 * las vende. El estado también va a Google (schema.org/EventStatusType).
 */
enum TourStatus: string implements HasLabel
{
    case OnSale = 'on_sale';
    case SoldOut = 'sold_out';
    case Postponed = 'postponed';
    case Cancelled = 'cancelled';

    public function label(): string
    {
        return match ($this) {
            self::OnSale => 'A la venta',
            self::SoldOut => 'Agotado',
            self::Postponed => 'Aplazado',
            self::Cancelled => 'Cancelado',
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::OnSale => 'success',
            self::SoldOut => 'gray',
            self::Postponed => 'warning',
            self::Cancelled => 'danger',
        };
    }

    public function schemaOrg(): string
    {
        return 'https://schema.org/'.match ($this) {
            self::OnSale, self::SoldOut => 'EventScheduled',
            self::Postponed => 'EventPostponed',
            self::Cancelled => 'EventCancelled',
        };
    }

    /** Solo se puede ir a comprar si está a la venta. */
    public function sellsTickets(): bool
    {
        return $this === self::OnSale;
    }
}
