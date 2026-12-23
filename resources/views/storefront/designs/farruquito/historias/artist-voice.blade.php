{{-- La historia de la colección Artist Voice: va en su página, detrás de sus piezas (ADR 0037). --}}
@php
    $a = fn (string $file): string => \App\Storefront\Urls::designAsset('farruquito', $file);
    $porRef = collect($cards)->keyBy('reference');
    // Enlace a la ficha de un modelo; si el artículo no está publicado, a la pasarela.
    $p = fn (string $ref): string => $porRef[$ref]['url'] ?? '#coleccion';
@endphp

  <!-- ARTIST VOICE -->
  <section class="av" id="artist-voice">
    <div class="av__banda">
      <div class="av__fondo" aria-hidden="true"><img loading="lazy" src="{{ $a('av-calle.webp') }}" alt=""></div>
      <div class="wrap av__cab">
        <span class="av__etq">Colección 02 · Farruquito since 1982</span>
        <h2 class="av__titulo"><span>Artist</span><span>Voice</span><em>Collection</em></h2>
        <p class="av__lema">Expresa. Crea. Trasciende. Tu voz es tu legado.</p>
      </div>
    </div>
    <div class="av__marq" aria-hidden="true"><div class="av__pista"><span>Alma flamenca</span><span>Bailo… luego existo</span><span>Se hace camino al andar</span><span>Trata de volar</span><span>Cuando el alma grita</span><span>Bailo mejor que Farruquito</span><span>Que la vida te pille bailando</span><span>St@y Farruquito</span><span>Alma flamenca</span><span>Bailo… luego existo</span><span>Se hace camino al andar</span><span>Trata de volar</span><span>Cuando el alma grita</span><span>Bailo mejor que Farruquito</span><span>Que la vida te pille bailando</span><span>St@y Farruquito</span></div></div>
    <div class="wrap av__muro-wrap">
      <div class="av__intro rv">
        <h3>La voz convertida en cartel</h3>
        <p>Un sistema gráfico que convierte la voz, el gesto y el imaginario de Farruquito en piezas de calle: camisetas boxy oversize, sudaderas, hoodies y gorras. Pulsa un cartel para ver su pieza.</p>
      </div>
      <div class="av__muro" id="av-muro">
        <a class="cartel rv" href="{{ $p('FQ-AV-01') }}" style="--r:-3.5deg;--d:0" aria-label="Ver la pieza Alma flamenca"><img loading="lazy" src="{{ $a('av-d01-alma-flamenca.webp') }}" alt="Diseño Alma flamenca"><span>Alma flamenca</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-02') }}" style="--r:2.5deg;--d:1" aria-label="Ver la pieza Bailo… luego existo"><img loading="lazy" src="{{ $a('av-d02-bailo-luego-existo.webp') }}" alt="Diseño Bailo… luego existo"><span>Bailo… luego existo</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-03') }}" style="--r:-1.5deg;--d:2" aria-label="Ver la pieza Se hace camino"><img loading="lazy" src="{{ $a('av-d03-se-hace-camino.webp') }}" alt="Diseño Se hace camino"><span>Se hace camino</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-04') }}" style="--r:3deg;--d:3" aria-label="Ver la pieza Trata de volar"><img loading="lazy" src="{{ $a('av-d04-trata-de-volar.webp') }}" alt="Diseño Trata de volar"><span>Trata de volar</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-13') }}" style="--r:2deg;--d:0" aria-label="Ver la pieza Cuando el alma grita"><img loading="lazy" src="{{ $a('av-d05-cuando-el-alma-grita.webp') }}" alt="Diseño Cuando el alma grita"><span>Cuando el alma grita</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-06') }}" style="--r:-2.5deg;--d:1" aria-label="Ver la pieza Bailo mejor que Farruquito"><img loading="lazy" src="{{ $a('av-d06-bailo-mejor.webp') }}" alt="Diseño Bailo mejor que Farruquito"><span>Bailo mejor que Farruquito</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-05') }}" style="--r:1.5deg;--d:2" aria-label="Ver la pieza Que la vida te pille bailando"><img loading="lazy" src="{{ $a('av-d07-que-la-vida.webp') }}" alt="Diseño Que la vida te pille bailando"><span>Que la vida te pille bailando</span></a>
        <a class="cartel rv" href="{{ $p('FQ-AV-07') }}" style="--r:-3deg;--d:3" aria-label="Ver la pieza St@y Farruquito"><img loading="lazy" src="{{ $a('av-d08-stay.webp') }}" alt="Diseño St@y Farruquito"><span>St@y Farruquito</span></a>
      </div>
    </div>
  </section>
