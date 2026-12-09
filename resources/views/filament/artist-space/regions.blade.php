{{-- «Dónde te compran»: provincias sumadas, sin ningún dato de cliente (ADR 0032). --}}
@php($money = fn (int $c): string => \App\Platform\Artists\ArtistSales::money($c))
<x-filament-widgets::widget>
    <x-filament::section heading="Dónde te compran" description="Unidades por provincia (o país). Las zonas con muy pocas ventas se suman en «Otras zonas» para que nadie sea reconocible.">
        @if ($regions === [])
            <p class="cda-empty">Aún no hay ventas en este periodo.</p>
        @else
            <div class="cas-regions">
                @foreach ($regions as $r)
                    <div class="cas-region">
                        <strong>{{ $r['region'] }}</strong>
                        <span class="cda-bar" aria-hidden="true"><span style="width: {{ max(2, $r['share']) }}%"></span></span>
                        <span class="cas-region__money" style="text-align:right">{{ $r['units'] }} ud. · {{ $money($r['base']) }}</span>
                        <span style="text-align:right">{{ $r['share'] }} %</span>
                    </div>
                @endforeach
            </div>
            <p class="cas-muted" style="margin-top:1rem">Idea: si una ciudad tira mucho, es buen sitio para una firma de camisetas o un concierto.</p>
        @endif
    </x-filament::section>
</x-filament-widgets::widget>
