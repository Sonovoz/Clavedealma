@extends(\App\Storefront\Designs::view($design, 'layout'))

@section('content')
    {{-- Apertura común: franja y, de inmediato, los productos (ADR 0034). --}}
    @include('storefront.partials.opening')
    @include('storefront.partials.stage')
@endsection
