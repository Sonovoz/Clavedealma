{{--
    Portada de Farruquito, corta (ADR 0037): apertura común (franja + todas las piezas, #coleccion),
    una entrada por colección, fechas y noticias, y lookbook. La historia de cada colección
    está en su página (designs/farruquito/historias).
--}}
@extends('storefront.designs.farruquito.layout')

@php
    $a = fn (string $file): string => \App\Storefront\Urls::designAsset('farruquito', $file);
    // Página de una colección; si aún no tiene piezas publicadas, a la pasarela.
    $col = fn (string $slug): string => $collections->contains('slug', $slug) ? \App\Storefront\Urls::collection($store, $slug) : '#coleccion';
@endphp

@section('content')
  {{-- Apertura común (ADR 0034): la franja con su portada y, de inmediato, todas las piezas. --}}
  @include('storefront.partials.opening', ['band' => 'storefront.designs.farruquito.band', 'id' => 'coleccion'])

  <!-- TRES COLECCIONES -->
  <section class="escena hub" id="colecciones">
    <div class="wrap">
      <div class="titulo-sec rv">
        <span class="etq">Tienda oficial de Farruquito</span>
        <h2 class="grabado">Tres colecciones, un mismo origen</h2>
        <p>El escenario, la voz de la calle y el emblema bordado. Elige por dónde entrar.</p>
      </div>
      <div class="hub__grid">
        <a class="hub__card hub--os tilt rv" href="{{ $col('on-stage') }}">
          <img loading="lazy" src="{{ $a('hero.webp') }}" alt="">
          <span class="hub__n">01</span>
          <span class="hub__t hub__t--os">On Stage</span>
          <span class="hub__s">Serás Farruquito · El Musical</span>
          <span class="hub__go">Entrar</span>
        </a>
        <a class="hub__card hub--av tilt rv" href="{{ $col('artist-voice') }}" style="--d:1">
          <img loading="lazy" src="{{ $a('av-calle.webp') }}" alt="">
          <span class="hub__n">02</span>
          <span class="hub__t hub__t--av">Artist Voice</span>
          <span class="hub__s">Expresa. Crea. Trasciende.</span>
          <span class="hub__go">Entrar</span>
        </a>
        <a class="hub__card hub--ic tilt rv" href="{{ $col('iconic') }}" style="--d:2">
          <img loading="lazy" src="{{ $a('ic-m08.webp') }}" alt="">
          <span class="hub__n">03</span>
          <span class="hub__t hub__t--ic">Iconic</span>
          <span class="hub__s">Built on heritage. Made to be iconic.</span>
          <span class="hub__go">Entrar</span>
        </a>
      </div>
    </div>
  </section>

  @include('storefront.partials.stage')

  <!-- LOOKBOOK: tres fotos, en una fila -->
  <section class="escena" id="lookbook" style="padding-top:0">
    <div class="wrap">
      <div class="titulo-sec rv">
        <span class="etq">Lookbook</span>
        <h2 class="grabado">Llevar el arte puesto</h2>
      </div>
      <div class="look look--fila">
        <figure><img src="{{ $a('look-collage-a.webp') }}" alt="Farruquito con la camiseta Mod. 01, apoyado en una pared" loading="lazy"><figcaption>Mod. 01 · La esencia</figcaption></figure>
        <figure><img src="{{ $a('look-collage-c.webp') }}" alt="Grupo caminando por la calle con prendas de la colección" loading="lazy"><figcaption>On Stage en la calle</figcaption></figure>
        <figure><img src="{{ $a('look-09.webp') }}" alt="Farruquito con la sudadera ecru Mod. 09" loading="lazy"><figcaption>Mod. 09 · El don en silencio</figcaption></figure>
      </div>
    </div>
  </section>

  <section class="cierre">
    <div class="wrap">
      <svg class="ornamento" viewBox="0 0 120 18" aria-hidden="true"><path d="M2 9h40M78 9h40M60 2l7 7-7 7-7-7zM46 9c4-5 8-5 10 0M74 9c-4-5-8-5-10 0"/></svg>
      <h2 class="grabado rv" style="margin-top:22px">Origen · Pasión · Movimiento</h2>
      <p class="rv">El alma responde cuando el arte llama.</p>
      <div class="ctas rv"><a class="btn btn--oro magnet" href="#coleccion">Elegir mi pieza</a></div>
    </div>
  </section>
@endsection
