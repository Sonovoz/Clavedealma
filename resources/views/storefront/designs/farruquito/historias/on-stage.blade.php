{{-- La historia de la colección On Stage: va en su página, detrás de sus piezas (ADR 0037). --}}
@php
    $a = fn (string $file): string => \App\Storefront\Urls::designAsset('farruquito', $file);
    $porRef = collect($cards)->keyBy('reference');
    // Enlace a la ficha de un modelo; si el artículo no está publicado, a la pasarela.
    $p = fn (string $ref): string => $porRef[$ref]['url'] ?? '#coleccion';
@endphp

  <!-- MANIFIESTO -->
  <section class="escena">
    <div class="wrap manif">
      <span class="etq rv">Serás Farruquito · El Musical</span>
      <blockquote id="frase">No es una pose. Es un <span class="oro">estado del alma.</span></blockquote>
      <svg class="ornamento" viewBox="0 0 120 18" aria-hidden="true"><path d="M2 9h40M78 9h40M60 2l7 7-7 7-7-7zM46 9c4-5 8-5 10 0M74 9c-4-5-8-5-10 0"/></svg>
      <div class="lemas rv"><span>Compás que recuerda</span><span>Memoria que transforma</span><span>Origen que inspira</span></div>
    </div>
  </section>

  <!-- DISEÑO PRINCIPAL -->
  <section class="escena" id="principal" style="padding-top:0">
    <div class="wrap">
      <div class="principal">
        <div class="marco rv">
          <span class="marco__tag">Mod. 01</span>
          <div class="lupa-zona" id="lupa-zona"><img loading="lazy" src="{{ $a('art-01a-sepia.webp') }}" alt="Diseño Mod. 01: figura de espaldas con los brazos abiertos y su sombra proyectada, con el logotipo Serás Farruquito" id="lupa-img"><div class="lupa" id="lupa"></div></div>
        </div>
        <div class="principal__txt">
          <span class="etq rv">Diseño principal</span>
          <h2 class="grabado rv">El don que se revela</h2>
          <p class="sub rv">Inspirado en la fuerza del origen.</p>
          <p class="rv">Una figura de espaldas, con los brazos abiertos al cielo en un gesto de entrega total. Su sombra se eleva más grande que él, como símbolo del don que lo trasciende. En la espalda, un símbolo propio inspirado en la raíz: arte, linaje y espiritualidad.</p>
          <p class="cita rv">“No es una pose. Es un estado del alma.”</p>
          <div class="detalles rv">
            <a class="detalle" href="{{ $p('FQ-OS-01') }}" style="text-decoration:none"><span class="img"><img loading="lazy" src="{{ $a('det-tipo.webp') }}" alt="Detalle de la tipografía manuscrita"></span><b>Tipografía</b><span>Tinta crema de alta densidad</span></a>
            <a class="detalle" href="{{ $p('FQ-OS-01') }}" style="text-decoration:none"><span class="img"><img loading="lazy" src="{{ $a('det-simbolo.webp') }}" alt="Detalle del símbolo de la espalda"></span><b>Símbolo</b><span>La raíz, el arte y la espiritualidad</span></a>
            <a class="detalle" href="{{ $p('FQ-OS-01') }}" style="text-decoration:none"><span class="img"><img loading="lazy" src="{{ $a('det-textura.webp') }}" alt="Detalle de la textura del algodón"></span><b>Textura</b><span>Algodón 280 g/m², corte oversize</span></a>
          </div>
          <div><a class="btn btn--oro magnet" href="{{ $p('FQ-OS-01') }}">Comprar Mod. 01</a></div>
        </div>
      </div>

      <div class="sellos rv">
        <div class="sello"><svg viewBox="0 0 34 34"><path d="M17 4c3 5 3 9 0 13-3-4-3-8 0-13zM17 17c5-3 9-3 13 0-4 3-8 3-13 0zM17 17c-5-3-9-3-13 0 4 3 8 3 13 0zM17 17c3 5 3 9 0 13-3-4-3-8 0-13z"/></svg><div><b>On Stage</b><span>Serás Farruquito</span></div></div>
        <div class="sello"><svg viewBox="0 0 34 34"><circle cx="17" cy="13" r="8"/><path d="M17 21v10M12 31h10"/></svg><div><b>Premium</b><span>Algodón 280 g/m² 100 % natural</span></div></div>
        <div class="sello"><svg viewBox="0 0 34 34"><path d="M11 5 5 9l3 6 3-1v15h12V14l3 1 3-6-6-4c-1 3-3 4-6 4s-5-1-6-4z"/></svg><div><b>Oversize</b><span>Unisex · atemporal</span></div></div>
        <div class="sello"><svg viewBox="0 0 34 34"><circle cx="17" cy="17" r="12"/><circle cx="12" cy="13" r="2"/><circle cx="19" cy="10" r="2"/><circle cx="23" cy="16" r="2"/></svg><div><b>Colores</b><span>Negro profundo · tinta crema</span></div></div>
        <div class="sello"><svg viewBox="0 0 34 34"><path d="M3 17h4l2-6 3 12 3-16 3 20 3-14 3 8 2-4h5"/></svg><div><b>Edición limitada</b><span>Para quien siente la música</span></div></div>
      </div>
    </div>
  </section>

  <!-- UN DISEÑO, DOS COLORES -->
  <section class="escena" style="padding-top:0">
    <div class="wrap">
      <div class="titulo-sec rv">
        <span class="etq">Mod. 01 · Mod. 09</span>
        <h2 class="grabado">Un diseño, dos colores</h2>
        <p>La misma figura frente a su sombra. Elige el color y mira cómo cambia la pieza.</p>
      </div>
      <div class="colores-cols">
        <aside class="rv"><span class="etq">Mod. 01 · La esencia</span><h3>Negro profundo</h3><p>Camiseta negra con tinta crema de alta densidad. La sombra se ilumina en sepia.</p><button class="muestra" type="button" data-color="negro" aria-pressed="true"><i style="background:#0b0907"></i>Negro</button></aside>
        <div class="colores rv" id="colores" role="img" aria-label="Diseño Serás Farruquito en negro o en ecru, según el color elegido">
          <img loading="lazy" class="base" id="col-base" src="{{ $a('art-01a-sepia.webp') }}" alt="">
          <img loading="lazy" class="encima" id="col-encima" src="{{ $a('art-09-silencio.webp') }}" alt="">
          <span class="colores__etq" id="col-etq">Negro profundo · tinta crema</span>
        </div>
        <aside class="rv"><span class="etq">Mod. 09 · El don en silencio</span><h3>Ecru suave</h3><p>Sudadera ecru con tinta negra: la misma obra en sobriedad y calma.</p><button class="muestra" type="button" data-color="ecru" aria-pressed="false"><i style="background:#efe6d6"></i>Ecru</button></aside>
      </div>
    </div>
  </section>

  <!-- EL COMPÁS -->
  <section class="escena" id="compas" style="padding-top:0">
    <div class="wrap compas">
      <div class="disco rv" id="disco">
        <div class="disco__pulso"></div><div class="disco__pulso"></div>
        <div class="disco__img"><img loading="lazy" src="{{ $a('art-08-pulso.webp') }}" alt="Mod. 08: botas flamencas y manos en una composición circular"></div>
        <svg viewBox="0 0 560 560" aria-hidden="true"><defs><path id="circulo" d="M280 280m-236 0a236 236 0 1 1 472 0a236 236 0 1 1-472 0"/></defs><text><textPath href="#circulo" startOffset="0" textLength="1460" lengthAdjust="spacing">BAILA · AMA · SIENTE · CREE · BAILA · CREA · EVOLUCIONA ·</textPath></text></svg>
      </div>
      <div class="compas__txt">
        <span class="etq rv">Mod. 08 · Sudadera de felpa</span>
        <h2 class="grabado rv">El pulso del compás</h2>
        <p class="rv">Un círculo que no se cierra: se expande. Las botas evocan el oficio, las manos la entrega, y las palabras giran como una consigna interior. En esta pieza el arte no se contempla: se habita.</p>
        <div class="mantra rv" id="mantra"><span>Baila</span><span>Ama</span><span>Siente</span><span>Cree</span><span>Crea</span><span>Evoluciona</span></div>
        <p class="cita rv">“Todo compás verdadero nace del alma y regresa a ella convertido en destino.”</p>
        <div class="rv"><a class="btn magnet" href="{{ $p('FQ-OS-08') }}">Ver la sudadera</a></div>
      </div>
    </div>
  </section>

  <!-- ORIGEN -->
  <section class="escena" style="padding-top:0">
    <div class="wrap origen">
      <div class="espejo rv" id="espejo">
        <img loading="lazy" class="der" src="{{ $a('art-06-espejo.webp') }}" alt="">
        <img loading="lazy" class="izq" src="{{ $a('art-06-espejo.webp') }}" alt="Mod. 06: doble retrato, infancia y madurez, con el logotipo Serás Farruquito">
        <span class="espejo__etq i">Origen</span><span class="espejo__etq d">Destino</span>
      </div>
      <div class="origen__txt">
        <span class="etq rv">Mod. 06 · Camiseta ecru</span>
        <h2 class="grabado rv">El espejo del origen</h2>
        <p class="rv">Dos tiempos. Un alma. Un mismo camino. El retrato dividido revela el origen que nos forma y el destino que elegimos abrazar. Mueve el cursor sobre la imagen para recorrerlo.</p>
        <p class="cita rv">“Lo que somos hoy es lo que otros soñaron ayer.”</p>
        <div class="rv"><a class="btn magnet" href="{{ $p('FQ-OS-06') }}">Ver la camiseta</a></div>
      </div>
    </div>
  </section>
