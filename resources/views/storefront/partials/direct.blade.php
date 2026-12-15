{{--
    VENTA DIRECTA (común a todas las tiendas, ADR 0033): los productos acabados,
    nada más entrar en la tienda. Los marca el equipo en el panel («Producto acabado»).
    Variables: $cards, $store, $design. Opcional: $all (ancla de la pasarela completa).
--}}
@php
    $finished = array_values(array_filter($cards, fn (array $c): bool => $c['finished']));
    $shown = array_slice($finished, 0, 8);
@endphp
@if ($shown !== [])
    <section class="sf-showcase sf-direct" id="destacados" aria-labelledby="sf-direct-title">
        <div class="sf-wrap">
            <div class="sf-showcase__head">
                <span class="sf-label">Tienda oficial · Venta directa</span>
                <h2 class="sf-display" id="sf-direct-title">Destacados</h2>
                <p>Las piezas oficiales de {{ $store->name }}. Elige tu talla y añádela a la cesta: se fabrica para ti bajo pedido.</p>
            </div>
            <div class="sf-grid">
                @foreach ($shown as $k => $card)
                    @include(\App\Storefront\Designs::view($design, 'card'), ['card' => $card, 'k' => $k])
                @endforeach
            </div>
            @if (count($cards) > count($shown))
                <p class="sf-direct__all"><a class="sf-link" href="#{{ $all ?? 'tienda' }}">Ver todas las piezas ({{ count($cards) }})</a></p>
            @endif
        </div>
    </section>
@endif
