{{-- La historia de la colección Iconic: va en su página, detrás de sus piezas (ADR 0037). --}}
@php
    $a = fn (string $file): string => \App\Storefront\Urls::designAsset('farruquito', $file);
    $porRef = collect($cards)->keyBy('reference');
    // Enlace a la ficha de un modelo; si el artículo no está publicado, a la pasarela.
    $p = fn (string $ref): string => $porRef[$ref]['url'] ?? '#coleccion';
@endphp

  <!-- ICONIC -->
  <section class="ic" id="iconic">
    <div class="ic__fondo" aria-hidden="true">Iconic</div>
    <div class="wrap ic__grid">
      <div class="ic__txt">
        <span class="ic__etq rv">Colección 03 · Farruquito since 1982</span>
        <h2 class="ic__titulo rv">Iconic</h2>
        <p class="ic__lema rv">Built on heritage. Made to be iconic.</p>
        <p class="ic__desc rv">Atemporal en el diseño y con raíz en la cultura. Cuatro códigos gráficos que nacen de un mismo legado: el emblema oficial, su versión bordada, la variación tipográfica y la de la sombra.</p>
        <ul class="ic__valores rv"><li>Timeless legacy</li><li>Rooted worldwide</li><li>Premium quality</li></ul>
      </div>
      <div class="ic__escena rv">
        <svg class="ic__hilo" viewBox="0 0 400 400" aria-hidden="true"><circle cx="200" cy="200" r="188"/><circle cx="200" cy="200" r="176"/></svg>
        <button class="moneda" id="moneda" type="button" aria-label="Dar la vuelta al emblema">
          <span class="moneda__cara"><img loading="lazy" src="{{ $a('ic-d01-emblema.webp') }}" alt="Emblema Farruquito bordado"></span>
          <span class="moneda__cara moneda__cara--dorso"><img loading="lazy" src="{{ $a('ic-d02-words.webp') }}" alt="Emblema Farruquito con palabras"></span>
        </button>
        <span class="ic__pista">Mueve el cursor · pulsa para darle la vuelta</span>
      </div>
    </div>
    <div class="wrap">
      <div class="codigos">
        <article class="codigo rv" style="--d:0"><div class="codigo__img"><img loading="lazy" src="{{ $a('ic-d01-emblema.webp') }}" alt="Código 01 Classic Embroidery"></div><span class="codigo__n">01</span><h3>Classic Embroidery</h3><p>El logo oficial de Farruquito, refinado a partir del original del artista. Define la identidad de la colección.</p><span class="codigo__tec">Efecto bordado</span></article>
        <article class="codigo rv" style="--d:1"><div class="codigo__img"><img loading="lazy" src="{{ $a('ic-d02-words.webp') }}" alt="Código 02 Classic Words"></div><span class="codigo__n">02</span><h3>Classic Words</h3><p>El emblema escrito con las palabras del universo del artista: baile, alma, herencia, pasión y duende.</p><span class="codigo__tec">Bordado o plano</span></article>
        <article class="codigo rv" style="--d:2"><div class="codigo__img"><img loading="lazy" src="{{ $a('ic-d03-signature.webp') }}" alt="Código 03 Classic Signature"></div><span class="codigo__n">03</span><h3>Classic Signature</h3><p>El emblema de palabras unido a la firma de Farruquito y el año de origen, 1982.</p><span class="codigo__tec">Bordado o plano</span></article>
        <article class="codigo rv" style="--d:3"><div class="codigo__img"><img loading="lazy" src="{{ $a('ic-d04-shadow.webp') }}" alt="Código 04 Classic Shadow"></div><span class="codigo__n">04</span><h3>Classic Shadow</h3><p>La versión más conceptual: el símbolo convertido en luz, sombra y presencia escénica.</p><span class="codigo__tec">Estampado plano</span></article>
      </div>
    </div>
  </section>
