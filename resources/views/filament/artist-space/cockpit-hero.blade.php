{{-- «Mi portal»: la cabecera del Espacio del artista (ADR 0032). --}}
<x-filament-widgets::widget>
    <section class="cas-hero">
        <div class="cas-hero__grid">
            <div>
                <span class="cas-kicker">{{ $isTeam ? 'Equipo de '.($artist?->display_name ?? 'tu artista') : 'Espacio del artista' }}</span>
                <h2>{{ $greeting }}{{ $firstName !== '' ? ', '.$firstName : '' }}.</h2>
                @if ($artist === null)
                    <p>Tu usuario aún no está enlazado a un artista. Escríbenos y lo dejamos listo en un momento.</p>
                @else
                    <p>
                        Aquí pilotas tu portal: {{ $seesMoney ? 'cómo van tus ventas, ' : '' }}tu gira, tus noticias y fotos, y todo lo que necesitas para moverlo en redes.
                    </p>
                    @if ($store)
                        <div style="margin-top:1rem;display:flex;flex-wrap:wrap;gap:.75rem;align-items:center">
                            <span @class(['cas-live', 'cas-live--off' => ! $live])>{{ $live ? 'Tu tienda está en directo' : 'Tu tienda aún no está publicada' }}</span>
                        </div>
                        <div class="cas-url">
                            <a href="{{ $storeUrl }}" target="_blank" rel="noopener">{{ $storeLabel }}</a>
                            <button type="button" class="cas-btn" onclick="casCopy(this, @js($storeUrl))">Copiar enlace</button>
                        </div>
                    @endif
                @endif
                @if ($isAdmin && $artists !== [])
                    <div class="cas-viewas">
                        Estás viendo el espacio de
                        <select onchange="if (this.value) window.location = this.value" aria-label="Ver como">
                            @foreach ($artists as $id => $name)
                                <option value="{{ route('filament.artista.view-as', ['artist' => $id]) }}" @selected($artist?->id === $id)>{{ $name }}</option>
                            @endforeach
                        </select>
                        tal y como lo ve.
                    </div>
                @endif
            </div>
            @if ($qr)
                <a class="cas-qr" href="{{ \App\Filament\Artist\Pages\LinksAndQr::getUrl() }}" title="Tus códigos QR">
                    <img src="{{ $qr }}" alt="Código QR de tu tienda" width="152" height="152">
                </a>
            @endif
        </div>

        @if ($artist)
            <div class="cas-tiles">
                <div class="cas-tile"><b>{{ $counters['upcoming'] }}</b><span>próximas fechas publicadas</span></div>
                <div class="cas-tile"><b>{{ number_format($counters['clicks'], 0, ',', '.') }}</b><span>fans fueron a comprar entradas desde tu tienda</span></div>
                <div class="cas-tile"><b>{{ $counters['pending'] }}</b><span>en revisión por nuestro equipo</span></div>
                @if ($counters['rejected'] > 0)
                    <div class="cas-tile" style="border-color:rgba(239,68,68,.45)"><b>{{ $counters['rejected'] }}</b><span>necesitan un cambio tuyo</span></div>
                @endif
            </div>
            <div class="cas-actions">
                <a class="cas-btn" href="{{ \App\Filament\Artist\Resources\TourDates\TourDateResource::getUrl('create') }}">+ Añadir concierto</a>
                <a class="cas-btn cas-btn--ghost" href="{{ \App\Filament\Artist\Resources\ArtistPosts\ArtistPostResource::getUrl('create') }}">+ Publicar noticia o fotos</a>
                <a class="cas-btn cas-btn--ghost" href="{{ \App\Filament\Artist\Pages\SocialKit::getUrl() }}">Recursos para redes</a>
                <a class="cas-btn cas-btn--ghost" href="{{ \App\Filament\Artist\Pages\LinksAndQr::getUrl() }}">Enlaces y QR</a>
                @if ($seesMoney)
                    <a class="cas-btn cas-btn--ghost" href="{{ \App\Filament\Artist\Pages\MySales::getUrl() }}">Ver mis ventas</a>
                @endif
            </div>
        @endif
    </section>
</x-filament-widgets::widget>
