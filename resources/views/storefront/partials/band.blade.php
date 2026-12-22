{{-- Franja de apertura por defecto (ADR 0034): nombre y frase de la tienda. --}}
<div class="sf-wrap sf-band__in">
    <h1 class="sf-display">{{ $store->name }}</h1>
    @if ($store->tagline)
        <p>{{ $store->tagline }}</p>
    @endif
</div>
