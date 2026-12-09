<?php

namespace App\Platform\Artists;

use App\Modules\Stores\Contracts\ContentReview;
use App\Modules\Stores\Contracts\StoreStatus;
use App\Modules\Stores\Infrastructure\Models\Artist;
use App\Modules\Stores\Infrastructure\Models\ArtistPost;
use App\Modules\Stores\Infrastructure\Models\Store;
use App\Modules\Stores\Infrastructure\Models\TourDate;
use App\Storefront\StoreCatalog;
use App\Storefront\Urls;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Str;

/**
 * Lo que el Espacio del artista enseña de un vistazo (ADR 0032): sus tiendas y enlaces,
 * su próximo concierto, lo que espera revisión y los recursos para su community manager.
 * Nunca toca datos de clientes.
 */
final class ArtistSpace
{
    /** Redes para las que se preparan enlaces con UTM (para saber de dónde llegan las visitas). */
    public const NETWORKS = [
        'instagram' => 'Instagram',
        'tiktok' => 'TikTok',
        'facebook' => 'Facebook',
        'x' => 'X',
        'youtube' => 'YouTube',
        'whatsapp' => 'WhatsApp',
    ];

    /**
     * @return Collection<int, Store>
     */
    public static function stores(?Artist $artist): Collection
    {
        if ($artist === null) {
            return collect();
        }

        return $artist->stores()->orderBy('name')->get();
    }

    public static function mainStore(?Artist $artist): ?Store
    {
        $stores = self::stores($artist);

        return $stores->first(fn (Store $s): bool => $s->status === StoreStatus::Published) ?? $stores->first();
    }

    public static function nextDate(?Artist $artist): ?TourDate
    {
        return $artist === null ? null : TourDate::query()->where('artist_id', $artist->id)->upcoming()
            ->whereNot('review', ContentReview::Rejected->value)->first();
    }

    /**
     * @return array{pending: int, rejected: int, published: int, clicks: int, upcoming: int}
     */
    public static function counters(?Artist $artist): array
    {
        if ($artist === null) {
            return ['pending' => 0, 'rejected' => 0, 'published' => 0, 'clicks' => 0, 'upcoming' => 0];
        }
        $count = fn (string $model, ContentReview $r): int => $model::query()->where('artist_id', $artist->id)->where('review', $r->value)->count();

        return [
            'pending' => $count(TourDate::class, ContentReview::Pending) + $count(ArtistPost::class, ContentReview::Pending),
            'rejected' => $count(TourDate::class, ContentReview::Rejected) + $count(ArtistPost::class, ContentReview::Rejected),
            'published' => $count(TourDate::class, ContentReview::Published) + $count(ArtistPost::class, ContentReview::Published),
            'clicks' => (int) TourDate::query()->where('artist_id', $artist->id)->sum('ticket_clicks'),
            'upcoming' => TourDate::query()->where('artist_id', $artist->id)->upcoming()->published()->count(),
        ];
    }

    /**
     * Enlace con UTM para una red: así se ve en las estadísticas de dónde llega cada visita.
     */
    public static function tagged(string $url, string $network, string $campaign): string
    {
        $query = http_build_query(['utm_source' => $network, 'utm_medium' => 'social', 'utm_campaign' => Str::slug($campaign)]);

        return $url.(str_contains($url, '?') ? '&' : '?').$query;
    }

    /** Dirección firmada de la imagen QR de un enlace de Clave de Alma (SVG o PNG). */
    public static function qr(string $url, string $format = 'svg', bool $download = false): string
    {
        return URL::signedRoute('filament.artista.qr', array_filter([
            'url' => $url,
            'format' => $format,
            'download' => $download ? 1 : null,
        ]));
    }

    /**
     * Artículos publicados de una tienda, como en el escaparate (nombre, precio, foto, enlace).
     *
     * @return list<array<string, mixed>>
     */
    public static function products(?Store $store): array
    {
        return $store === null ? [] : app(StoreCatalog::class)->cards($store);
    }

    /**
     * Textos listos para copiar y pegar en redes: el CM los adapta a su tono.
     *
     * @return list<array{title: string, text: string}>
     */
    public static function captions(Artist $artist, Store $store, ?TourDate $next): array
    {
        $url = Urls::label($store);
        $tag = '#'.Str::studly(Str::ascii($artist->display_name));
        $captions = [
            ['title' => 'Presentar la tienda', 'text' => "Ya tenéis mi tienda oficial ✨ Ropa diseñada con alma, hecha bajo pedido para vosotros. Entra en {$url} {$tag} #ClaveDeAlma"],
            ['title' => 'Novedad', 'text' => "Nuevo en la tienda 🔥 Cuando se acaba, se acaba. {$url} {$tag}"],
            ['title' => 'Historias (stories)', 'text' => "Link en bio 👆 Tienda oficial: {$url}"],
            ['title' => 'Agradecimiento', 'text' => "Gracias a todos los que ya lleváis la ropa de la tienda 🙏 Mandadme vuestras fotos con {$tag} y las comparto. {$url}"],
        ];
        if ($next !== null) {
            $day = $next->starts_at->translatedFormat('j \d\e F');
            $captions[] = ['title' => 'Concierto', 'text' => "📍 {$next->city}, {$day} · {$next->venue}. ¡Os espero! Venid con la camiseta de la tienda: {$url} {$tag}"];
        }

        return $captions;
    }

    /**
     * @return list<string>
     */
    public static function hashtags(Artist $artist): array
    {
        $name = Str::studly(Str::ascii($artist->display_name));

        return ['#'.$name, '#'.$name.'Tienda', '#ClaveDeAlma', '#MerchOficial', '#HechoBajoPedido'];
    }
}
