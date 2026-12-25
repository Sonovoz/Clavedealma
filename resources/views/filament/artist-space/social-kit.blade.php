{{-- «Recursos para redes» para el community manager del artista (ADR 0032). --}}
<x-filament-panels::page>
    @if ($store === null)
        <x-filament::section><p class="cas-muted">En cuanto tu tienda esté creada, aquí tendrás todo lo necesario para tus redes.</p></x-filament::section>
    @else
        <section class="cas-hero">
            <span class="cas-kicker">Kit de redes · {{ $store->name }}</span>
            <h2>Todo para mover tu tienda en redes</h2>
            <p>Enlace para la bio: <strong style="font-family:ui-monospace,monospace">{{ $label }}</strong>. Cada red tiene su propio enlace medido, para saber de dónde llegan tus fans.</p>
            <div class="cas-actions">
                <a class="cas-btn" href="{{ $kitUrl }}">Descargar todas las fotos (ZIP)</a>
                <a class="cas-btn cas-btn--ghost" href="{{ \App\Filament\Artist\Pages\LinksAndQr::getUrl() }}">Códigos QR</a>
                {{-- «Clava tu nombre» (ADR 0041): un vídeo vertical con el nombre del artista, hecho en su aparato. --}}
                <a class="cas-btn cas-btn--ghost" href="{{ route('your-name') }}#{{ http_build_query(['n' => \Illuminate\Support\Str::limit($store->name, 14, '')]) }}" target="_blank" rel="noopener">Vídeo con tu nombre en clavos</a>
            </div>
        </section>

        <div class="cas-two">
            <x-filament::section heading="Textos para copiar" description="Adáptalos a tu tono. Pulsa «Copiar» y pega en la publicación.">
                <div style="display:grid;gap:1rem">
                    @foreach ($captions as $c)
                        <div style="display:grid;gap:.4rem">
                            <div style="display:flex;justify-content:space-between;align-items:center;gap:.5rem">
                                <strong style="font-size:.9rem">{{ $c['title'] }}</strong>
                                <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js($c['text']))">Copiar</x-filament::button>
                            </div>
                            <div class="cas-copybox">{{ $c['text'] }}</div>
                        </div>
                    @endforeach
                </div>
            </x-filament::section>

            <div style="display:grid;gap:1.5rem;align-content:start">
                <x-filament::section heading="Hashtags">
                    <div class="cas-chips">
                        @foreach ($hashtags as $h)<span class="cas-chip">{{ $h }}</span>@endforeach
                    </div>
                    <div style="margin-top:.8rem">
                        <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js(implode(' ', $hashtags)))">Copiar todos</x-filament::button>
                    </div>
                </x-filament::section>

                <x-filament::section heading="Enlace para cada red" description="Usa el de la red donde publicas: así vemos qué red te trae más ventas.">
                    <div class="cas-links">
                        @foreach ($networks as $n)
                            <div class="cas-link">
                                <div style="min-width:0;display:grid;gap:.15rem"><strong style="font-size:.85rem">{{ $n['name'] }}</strong><code>{{ $n['url'] }}</code></div>
                                <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js($n['url']))">Copiar</x-filament::button>
                            </div>
                        @endforeach
                    </div>
                </x-filament::section>

                <x-filament::section heading="Buenas prácticas" collapsible collapsed>
                    <ul style="margin:0;padding-left:1.2rem;display:grid;gap:.4rem" class="cas-muted">
                        <li>Fotos con la ropa puesta funcionan mejor que la prenda sola.</li>
                        <li>Publica la noticia aquí también: sale en la tienda y da confianza.</li>
                        <li>Antes de cada concierto, recuerda la tienda: muchos fans compran esa semana.</li>
                        <li>No prometas plazos ni precios distintos a los de la tienda: el precio siempre es el de la web.</li>
                    </ul>
                </x-filament::section>
            </div>
        </div>

        <x-filament::section heading="Tus artículos" description="Foto, precio y enlace de cada uno (con UTM de Instagram). Para otra red, cambia «instagram» por la red en el enlace.">
            @if ($products === [])
                <p class="cas-muted">Aún no hay artículos publicados.</p>
            @else
                <div class="cas-cards">
                    @foreach ($products as $p)
                        <article class="cas-card">
                            <div class="cas-card__img">@if ($p['image'])<img src="{{ $p['image'] }}" alt="{{ $p['name'] }}" loading="lazy">@endif</div>
                            <div class="cas-card__body">
                                <strong>{{ $p['name'] }}</strong>
                                <span class="cas-muted">{{ $p['price'] }}{{ $p['sold_out'] ? ' · Agotado' : '' }}</span>
                                <div class="cas-link__actions">
                                    <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js($p['name'].' · '.$p['price'].' → '.$p['tagged']))">Copiar texto</x-filament::button>
                                    <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js($p['tagged']))">Copiar enlace</x-filament::button>
                                    @if ($p['image'])
                                        <x-filament::button size="xs" color="gray" tag="a" :href="$p['image']" target="_blank" download>Foto</x-filament::button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            @endif
        </x-filament::section>
    @endif
</x-filament-panels::page>
