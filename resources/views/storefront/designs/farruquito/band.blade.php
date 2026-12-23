{{-- Franja de apertura de Farruquito (ADR 0034): su portada, en corto. Solo ambiente:
     los productos van justo debajo, en la pasarela común. --}}
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('farruquito', $file))
<div class="portada portada--franja" id="portada">
  <p class="tallado" id="tallado" aria-hidden="true"><span>On</span><span>Stage</span><small>Collection</small></p>
  <div class="retrato" id="retrato"><img src="{{ $a('retrato.webp') }}" fetchpriority="high" alt="Farruquito con la camiseta Serás Farruquito, mirando al suelo, manos sobre el pecho"></div>
  <div class="portada__luz" aria-hidden="true"></div>
  <div class="portada__luz2" aria-hidden="true"></div>
  <canvas id="oro" aria-hidden="true"></canvas>
  <div class="wrap">
    <div class="portada__in">
      <span class="etq">Tienda oficial · Tres colecciones</span>
      <h1 class="portada__h1"><img class="portada__logo" src="{{ $a('logo-farruquito.png') }}" alt="Serás Farruquito · El Musical" width="897" height="364"></h1>
      <p>Dos lenguajes. Una misma verdad. El arte hecho legado.</p>
    </div>
  </div>
</div>
