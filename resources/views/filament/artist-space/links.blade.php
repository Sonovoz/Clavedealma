{{-- «Enlaces y QR» (ADR 0032). --}}
@php($qr = fn (string $url, string $f = 'svg', bool $dl = false): string => \App\Platform\Artists\ArtistSpace::qr($url, $f, $dl))
<x-filament-panels::page>
    @forelse ($stores as $s)
        @php($home = $s['links'][0]['url'])
        <section class="cas-hero">
            <div class="cas-hero__grid">
                <div>
                    <span class="cas-kicker">{{ $s['store']->name }}</span>
                    <h2 style="font-family:ui-monospace,monospace;font-size:clamp(1.2rem,2.6vw,1.8rem)">{{ $s['label'] }}</h2>
                    <p>Tu dirección oficial. Ponla en la bio de tus redes, en los carteles y en las pantallas del concierto.</p>
                    <div class="cas-actions">
                        <button type="button" class="cas-btn" onclick="casCopy(this, @js($home))">Copiar enlace</button>
                        <a class="cas-btn cas-btn--ghost" href="{{ $qr($home, 'svg', true) }}">QR para imprenta (SVG)</a>
                        @if ($png)
                            <a class="cas-btn cas-btn--ghost" href="{{ $qr($home, 'png', true) }}">QR para redes (PNG)</a>
                        @endif
                    </div>
                </div>
                <span class="cas-qr" style="width:12rem"><img src="{{ $qr($home) }}" alt="Código QR de {{ $s['label'] }}"></span>
            </div>
        </section>

        <x-filament::section heading="Todos tus enlaces" description="Cada colección y cada artículo tiene su propia dirección y su QR. Ideal para la etiqueta de una prenda en un evento o para una story de un producto concreto.">
            <div class="cas-links">
                @foreach ($s['links'] as $l)
                    <div class="cas-link">
                        <div style="min-width:0;display:grid;gap:.15rem">
                            <strong style="font-size:.9rem">{{ $l['label'] }}</strong>
                            <code>{{ $l['url'] }}</code>
                        </div>
                        <div class="cas-link__actions">
                            <x-filament::button size="xs" color="gray" x-on:click="casCopy($el, @js($l['url']))">Copiar</x-filament::button>
                            <x-filament::button size="xs" color="gray" tag="a" :href="$qr($l['url'], 'svg', true)">QR SVG</x-filament::button>
                            @if ($png)
                                <x-filament::button size="xs" color="gray" tag="a" :href="$qr($l['url'], 'png', true)">QR PNG</x-filament::button>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    @empty
        <x-filament::section>
            <p class="cas-muted">Aún no tienes tienda. En cuanto la creemos, aquí tendrás sus enlaces y códigos QR.</p>
        </x-filament::section>
    @endforelse

    <x-filament::section heading="Ideas para tus QR" collapsible>
        <ul style="margin:0;padding-left:1.2rem;display:grid;gap:.4rem" class="cas-muted">
            <li>En la pantalla del escenario antes del concierto y en el descanso.</li>
            <li>En el puesto de merchandising: «¿No hay tu talla? Pídela aquí y te la mandamos a casa».</li>
            <li>En las entradas, flyers y carteles de la gira.</li>
            <li>En tus stories con el enlace del artículo concreto que llevas puesto.</li>
        </ul>
    </x-filament::section>
</x-filament-panels::page>
