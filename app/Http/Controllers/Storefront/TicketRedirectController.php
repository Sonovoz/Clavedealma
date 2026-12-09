<?php

namespace App\Http\Controllers\Storefront;

use App\Modules\Stores\Infrastructure\Models\TourDate;
use Illuminate\Http\RedirectResponse;

/**
 * «Comprar entradas» (ADR 0032): Clave de Alma no vende entradas. Cuenta el clic (sin
 * guardar quién) para que el artista vea cuántos fans fueron desde su tienda, y lo manda
 * a la web de venta. Si el concierto ya no está a la venta, nada.
 */
class TicketRedirectController
{
    public function __invoke(int $tourDate): RedirectResponse
    {
        $date = TourDate::query()->find($tourDate);
        abort_if($date === null || ! $date->sellsTickets() || ! str_starts_with((string) $date->ticket_url, 'https://'), 404);

        TourDate::query()->whereKey($date->id)->increment('ticket_clicks');

        return redirect()->away((string) $date->ticket_url)->header('X-Robots-Tag', 'noindex, nofollow');
    }
}
