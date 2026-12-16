{{-- Tarjeta de producto ÚNICA para todas las tiendas (ADR 0033): el diseño solo cambia colores y fuentes (--sf-*). --}}
<a class="sf-card" href="{{ $card['url'] }}" data-card data-collections="{{ implode(' ', $card['collections']) }}" data-type="{{ $card['type'] }}" data-price="{{ $card['price_cents'] }}" data-new="{{ $card['published'] }}" data-popular="{{ $card['sold'] }}" data-position="{{ $k }}">
    <div class="sf-card__img">
        @if ($card['image'])
            <img src="{{ $card['image'] }}" alt="{{ $card['name'] }}" loading="lazy">
        @endif
        @if ($card['hover'])
            <img class="sf-card__hover" src="{{ $card['hover'] }}" alt="" loading="lazy" aria-hidden="true">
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
