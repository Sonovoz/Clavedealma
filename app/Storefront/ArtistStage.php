<?php

namespace App\Storefront;

use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Support\Money;
use Illuminate\Support\Facades\Storage;

/**
 * «Próximas fechas» y «Noticias» de la tienda (ADR 0032): solo lo publicado por el artista
 * y aprobado por el equipo. Clave de Alma no vende entradas: el botón lleva a /entradas/{id},
 * que cuenta el clic y manda al fan a la web de venta.
 *
 * @phpstan-type StageDate array{id: int, starts_at: \Illuminate\Support\Carbon, day: string, month: string, weekday: string, time: string, city: string, venue: string, country: string, status: string, status_key: string, schema_status: string, tickets: ?string, ticket_url: ?string, vendor: ?string, price_from: ?string, price_from_cents: ?int}
 * @phpstan-type StagePost array{title: string, body: ?string, photos: list<string>, date: string}
 */
final class ArtistStage
{
    public const MAX_DATES = 8;

    public const MAX_POSTS = 6;

    /**
     * @return array{dates: list<StageDate>, posts: list<StagePost>}
     */
    public static function for(Store $store): array
    {
        $dates = TourDate::query()->where('artist_id', $store->artist_id)->published()->upcoming()->limit(self::MAX_DATES)->get();
        $posts = ArtistPost::query()->where('artist_id', $store->artist_id)->published()->orderByDesc('published_at')->limit(self::MAX_POSTS)->get();
        $disk = Storage::disk(ArtistPost::DISK);

        return [
            'dates' => $dates->map(fn (TourDate $d): array => [
                'id' => $d->id,
                'starts_at' => $d->starts_at,
                'day' => $d->starts_at->format('j'),
                'month' => $d->starts_at->translatedFormat('M'),
                'weekday' => $d->starts_at->translatedFormat('l'),
                'time' => $d->starts_at->format('H:i'),
                'city' => $d->city,
                'venue' => $d->venue,
                'country' => $d->country,
                'status' => $d->status->label(),
                'status_key' => $d->status->value,
                'schema_status' => $d->status->schemaOrg(),
                'tickets' => $d->sellsTickets() ? route('tickets.go', ['tourDate' => $d->id]) : null,
                'ticket_url' => $d->sellsTickets() ? $d->ticket_url : null,
                'vendor' => $d->ticket_vendor,
                'price_from' => $d->price_from_cents === null ? null : Money::fromCents($d->price_from_cents)->format(),
                'price_from_cents' => $d->price_from_cents,
            ])->values()->all(),
            'posts' => $posts->map(fn (ArtistPost $p): array => [
                'title' => $p->title,
                'body' => $p->body,
                'photos' => array_map(fn (string $path): string => $disk->url($path), $p->photos ?? []),
                'date' => ($p->published_at ?? $p->created_at)->translatedFormat('j \d\e F \d\e Y'),
            ])->values()->all(),
        ];
    }
}
