{{--
    ESCENARIO DEL ARTISTA (común a todas las tiendas, ADR 0032): «Próximas fechas» y «Noticias».
    Solo lo que el artista publica en su espacio y aprueba el equipo. Clave de Alma no vende
    entradas: el botón lleva a /entradas/{id}, que manda a la web de venta.
    Variables: $stage (App\Storefront\ArtistStage::for), $store.
--}}
@php($stage ??= ['dates' => [], 'posts' => []])
@if ($stage['dates'] !== [])
    <section class="sf-stage" id="fechas" aria-labelledby="sf-stage-dates">
        <div class="sf-wrap">
            <div class="sf-stage__head">
                <span class="sf-label">En directo</span>
                <h2 class="sf-display" id="sf-stage-dates">Próximas fechas</h2>
            </div>
            <ol class="sf-dates">
                @foreach ($stage['dates'] as $d)
                    <li class="sf-date">
                        <time class="sf-date__when" datetime="{{ $d['starts_at']->toIso8601String() }}">
                            <b>{{ $d['day'] }}</b><span>{{ $d['month'] }}</span>
                        </time>
                        <div class="sf-date__info">
                            <strong>{{ $d['city'] }}</strong>
                            <span>{{ $d['venue'] }} · {{ ucfirst($d['weekday']) }}, {{ $d['time'] }} h{{ $d['price_from'] ? ' · desde '.$d['price_from'] : '' }}</span>
                        </div>
                        <div class="sf-date__cta">
                            @if ($d['tickets'])
                                <a class="sf-date__btn" href="{{ $d['tickets'] }}" target="_blank" rel="nofollow noopener sponsored">Comprar entradas</a>
                                @if ($d['vendor'])<small>en {{ $d['vendor'] }}</small>@endif
                            @else
                                <span class="sf-date__state sf-date__state--{{ $d['status_key'] }}">{{ $d['status'] }}</span>
                            @endif
                        </div>
                    </li>
                @endforeach
            </ol>
            <p class="sf-stage__note">Las entradas las vende cada organizador en su web; Clave de Alma no vende entradas.</p>
        </div>
    </section>
@endif
@if ($stage['posts'] !== [])
    <section class="sf-stage sf-stage--news" id="noticias" aria-labelledby="sf-stage-news">
        <div class="sf-wrap">
            <div class="sf-stage__head">
                <span class="sf-label">Desde el camerino</span>
                <h2 class="sf-display" id="sf-stage-news">Noticias</h2>
            </div>
            <div class="sf-posts">
                @foreach ($stage['posts'] as $p)
                    <article class="sf-post">
                        @if ($p['photos'] !== [])
                            <div @class(['sf-post__photos', 'sf-post__photos--many' => count($p['photos']) > 1])>
                                @foreach (array_slice($p['photos'], 0, 4) as $i => $photo)
                                    <img src="{{ $photo }}" alt="{{ $i === 0 ? $p['title'] : '' }}" loading="lazy" decoding="async">
                                @endforeach
                            </div>
                        @endif
                        <div class="sf-post__body">
                            <span class="sf-label">{{ $p['date'] }}</span>
                            <h3>{{ $p['title'] }}</h3>
                            @if ($p['body'])
                                <p>{!! nl2br(e($p['body'])) !!}</p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </div>
    </section>
@endif
