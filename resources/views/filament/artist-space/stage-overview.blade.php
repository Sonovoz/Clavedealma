{{-- «Tu escenario» en «Mi portal»: próximas fechas y últimas noticias con su estado. --}}
<x-filament-widgets::widget>
    <div class="cas-two">
        <x-filament::section heading="Próximas fechas" description="Salen en tu tienda con el botón «Comprar entradas» en cuanto las revisamos.">
            @if ($dates->isEmpty())
                <p class="cas-muted">Aún no has añadido conciertos. Añade tu próxima fecha y tus fans la verán en tu tienda.</p>
            @else
                <ul class="cas-list">
                    @foreach ($dates as $d)
                        <li class="cas-row">
                            <span class="cas-date"><b>{{ $d->starts_at->format('j') }}</b><small>{{ $d->starts_at->translatedFormat('M') }}</small></span>
                            <span><strong>{{ $d->city }}</strong><br><span class="cas-muted">{{ $d->venue }} · {{ $d->starts_at->format('H:i') }} · {{ $d->status->label() }}</span></span>
                            <x-filament::badge :color="$d->review->color()">{{ $d->review->label() }}</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
        <x-filament::section heading="Noticias y fotos" description="Lo último que has contado a tus fans.">
            @if ($posts->isEmpty())
                <p class="cas-muted">Cuenta algo: un ensayo, una sesión de fotos, la prenda que más te gusta…</p>
            @else
                <ul class="cas-list">
                    @foreach ($posts as $p)
                        <li class="cas-row" style="grid-template-columns:4rem minmax(0,1fr) auto">
                            <span class="cda-rank__img" style="width:4rem">@if (! empty($p->photos[0]))<img src="{{ \Illuminate\Support\Facades\Storage::disk(\App\Modules\Stores\Infrastructure\Models\ArtistPost::DISK)->url($p->photos[0]) }}" alt="" loading="lazy">@endif</span>
                            <span><strong>{{ $p->title }}</strong><br><span class="cas-muted">{{ count($p->photos ?? []) }} fotos · {{ $p->created_at->diffForHumans() }}</span></span>
                            <x-filament::badge :color="$p->review->color()">{{ $p->review->label() }}</x-filament::badge>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>
    </div>
</x-filament-widgets::widget>
