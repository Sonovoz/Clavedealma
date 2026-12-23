{{-- Buscador de prendas de todas las tiendas (ProductSearch). Funciona sin JavaScript. --}}
@extends('checkout.layout', ['step' => 0])

@push('head')
    @vite(['resources/css/storefront/search.css', 'resources/js/storefront/hover.js'])
@endpush

@section('content')
    <h1 class="co-h1">Buscar</h1>
    <form class="busca" action="{{ route('search') }}" method="get" role="search">
        <label class="co-sr" for="busca-q">Qué buscas</label>
        <input id="busca-q" type="search" name="q" value="{{ $query }}" maxlength="{{ \App\Storefront\ProductSearch::MAX_LENGTH }}" placeholder="Prenda, color o artista" autocomplete="off" @if ($query === '') autofocus @endif>
        <button class="co-btn" type="submit">Buscar</button>
    </form>

    @if ($query !== '')
        <p class="busca__total" role="status">
            @if ($cards === [])
                No hay prendas para «{{ $query }}». Prueba con otra palabra o elige una prenda:
            @else
                {{ count($cards) }} {{ count($cards) === 1 ? 'prenda' : 'prendas' }} para «{{ $query }}»
            @endif
        </p>
    @endif

    @if ($cards === [] && $suggestions !== [])
        <ul class="busca__ideas" aria-label="Búsquedas sugeridas">
            @foreach ($suggestions as $idea)
                <li><a href="{{ route('search', ['q' => $idea]) }}">{{ $idea }}</a></li>
            @endforeach
        </ul>
    @endif

    @if ($cards !== [])
        <div class="sf-grid">
            @foreach ($cards as $k => $card)
                @include('storefront.partials.card')
            @endforeach
        </div>
    @endif
@endsection
