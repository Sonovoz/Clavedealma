{{-- Tarjeta de producto ÚNICA para todas las tiendas (ADR 0033): el diseño solo cambia colores y fuentes (--sf-*). --}}
<a class="sf-card" href="{{ $card['url'] }}" data-card data-collections="{{ implode(' ', $card['collections']) }}" data-type="{{ $card['type'] }}" data-price="{{ $card['price_cents'] }}" data-new="{{ $card['published'] }}" data-popular="{{ $card['sold'] }}" data-position="{{ $k }}">
    <div class="sf-card__img">
        @if ($card['image'])
            <img src="{{ $card['image'] }}" {{ \App\Storefront\Photo::attributes($card['image'], '(min-width: 1100px) 25vw, (min-width: 700px) 33vw, 50vw') }} alt="{{ $card['name'] }}" @if ($eager ?? false) fetchpriority="high" @else loading="lazy" @endif decoding="async">
        @endif
        {{-- La segunda foto solo se descarga donde hay ratón (js/storefront/hover.js). --}}
        @if ($card['hover'])
            <img class="sf-card__hover" data-src="{{ $card['hover'] }}" alt="" aria-hidden="true">
        @endif
        @if ($card['sold_out'] ?? false)<span class="sf-soldout">Agotado</span>@endif
    </div>
    <h3 class="sf-card__name">{{ $card['name'] }}</h3>
    @if ($card['garment'])<p class="sf-card__type">{{ $card['garment'] }}</p>@endif
    <div class="sf-card__row">
        @include('storefront.partials.price', ['price' => $card['price'], 'discount' => $card['discount']])
        @include('storefront.partials.dots', ['colors' => $card['colors']])
    </div>
</a>
