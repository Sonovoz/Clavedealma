{{-- Página de colección: sus piezas primero y, detrás, su historia (ADR 0037). --}}
@extends('storefront.designs.farruquito.layout')

@section('content')
    <div class="sf-portada-corta"></div>
    @include('storefront.partials.showcase', ['id' => 'coleccion'])
    @includeIf('storefront.designs.farruquito.historias.'.$activeCollection->slug)
@endsection
