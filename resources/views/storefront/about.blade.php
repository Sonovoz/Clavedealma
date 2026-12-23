{{-- «Cómo trabajamos» (ADR 0037): manifiesto, qué se hace con cada artista, el proceso y los pilares. --}}
@extends('storefront.layouts.matriz')

@section('content')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
  <!-- Manifiesto -->
  <section class="escena pagina" id="manifiesto">
    <div class="wrap manif">
      <figure class="revelado rv" id="revelado" style="margin:0">
        <img class="base" src="{{ $a('bailaora.webp') }}" alt="" aria-hidden="true">
        <img class="luz" src="{{ $a('bailaora.webp') }}" alt="Bailaora de flamenco con mantón, en blanco y negro, entre humo">
        <figcaption class="ficha">Mueve el foco</figcaption>
      </figure>
      <div class="manif__txt">
        <span class="eyebrow rv">Manifiesto de marca</span>
        <h1 class="cartel palabras">El arte y las emociones <em>no se fabrican</em></h1>
        <p class="rv" style="--d:1">Clave de Alma nace para escuchar el universo creativo de cada artista y convertirlo en productos oficiales, experiencias y comunidad.</p>
        <ul class="principios rv" style="--d:2">
          <li>No hacemos merchandising genérico: creamos piezas oficiales con alma.</li>
          <li>Cada creador guarda una historia, una sensibilidad y una forma única de emocionar.</li>
          <li>El producto debe conservar algo verdadero del artista que lo inspira.</li>
        </ul>
        <p class="voz firma rv" style="--d:3">Escucha, sensibilidad y respeto como sistema creativo.</p>
      </div>
    </div>
  </section>

  <section class="escena" id="lineas" aria-labelledby="lineas-t">
    <div class="wrap">
      <div class="cabecera-seccion"><h2 class="cartel palabras" id="lineas-t">Qué hacemos con cada artista</h2></div>
      <ul class="lineas">
        <li class="linea rv"><img src="{{ $a('bailaora.webp') }}" alt="" loading="lazy"><div><span class="ficha">Permanente</span><h3>Merchan oficial</h3><p>La colección fija de cada artista: las piezas que siempre están y que identifican a su comunidad.</p></div></li>
        <li class="linea rv"><img src="{{ $a('piano.webp') }}" alt="" loading="lazy"><div><span class="ficha">Periódicas</span><h3>Colecciones</h3><p>Lanzamientos cada cierto tiempo para que siempre haya novedades: nuevas historias, nuevos diseños.</p></div></li>
        <li class="linea rv"><img src="{{ $a('giro.webp') }}" alt="" loading="lazy"><div><span class="ficha">Hasta agotar existencias</span><h3>Ediciones limitadas</h3><p>Diseños con unidades fijadas, a veces firmados por el artista. Se venden hasta acabar el stock o hasta una fecha.</p></div></li>
        <li class="linea rv"><img src="{{ $a('tango.webp') }}" alt="" loading="lazy"><div><span class="ficha">Cápsulas</span><h3>Colaboraciones</h3><p>Colecciones exclusivas entre artistas, diseñadores o marcas, en número limitado o en fechas concretas.</p></div></li>
        <li class="linea rv"><img src="{{ $a('concierto.webp') }}" alt="" loading="lazy"><div><span class="ficha">Conciertos y giras</span><h3>Tour Collection</h3><p>Piezas creadas para un concierto, una gira o un evento concreto. Para llevarse la noche puesta.</p></div></li>
      </ul>
    </div>
  </section>

  <!-- Sistema de trabajo -->
  <section class="escena" style="padding-top:0">
    <div class="wrap">
      <div class="cabecera-seccion">
        <div>
          <span class="eyebrow rv">Sistema de trabajo</span>
          <h2 class="cartel palabras">Del análisis al producto final</h2>
        </div>
        <p class="rv">Cada proyecto empieza escuchando al artista y termina en una experiencia de venta que refuerza su identidad.</p>
      </div>
      <div class="proceso" id="proceso">
        <div class="proceso__linea"><i></i></div>
        <div class="paso"><span class="num">01</span><h3>Escucha</h3><p>Historia, códigos, público, estética y sensibilidad.</p></div>
        <div class="paso"><span class="num">02</span><h3>Concepto</h3><p>Narrativa, nombre, colección, cápsula o drop.</p></div>
        <div class="paso"><span class="num">03</span><h3>Diseño</h3><p>Producto, gráfica, packaging, visuales y catálogo.</p></div>
        <div class="paso"><span class="num">04</span><h3>Producción</h3><p>Selección, acabados, calidad, stock y logística.</p></div>
        <div class="paso"><span class="num">05</span><h3>Activación</h3><p>Lanzamiento, club, campaña, contenido y venta.</p></div>
      </div>
      <p class="voz cita-proceso rv">El producto oficial no se improvisa: se construye como una pieza de identidad.</p>
    </div>
  </section>

  <!-- Cita final -->
  <section class="final" id="final">
    <div class="final__bg" aria-hidden="true"><img src="{{ $a('concierto.webp') }}" alt="" id="final-img"></div>
    <div class="wrap">
      <p class="final__cita" id="cita">El producto genera <span class="clave">deseo.</span> La experiencia genera <span class="clave">pertenencia.</span> La comunidad construye <span class="clave">valor.</span></p>
    </div>
  </section>

  <!-- Pilares -->
  <section class="escena" style="padding-top:40px" aria-label="Cinco pilares">
    <div class="wrap">
      <span class="eyebrow rv" style="margin-bottom:24px">Cinco pilares, un solo universo</span>
      <div class="pilares">
        <div class="pilar rv"><span class="ficha">Producto</span><h3>Merchandising</h3><p>El núcleo comercial: piezas oficiales de cada artista.</p></div>
        <div class="pilar rv" style="--d:1"><span class="ficha">Experiencia</span><h3>The Club</h3><p>Comunidad, eventos y lanzamientos en un espacio físico.</p></div>
        <div class="pilar rv" style="--d:2"><span class="ficha">Cápsulas</span><h3>Colecciones</h3><p>Colaboraciones y ediciones limitadas.</p></div>
        <div class="pilar rv" style="--d:3"><span class="ficha">Activación</span><h3>Promotora</h3><p>Productos, eventos y fiestas que impulsan cada proyecto.</p></div>
        <div class="pilar rv" style="--d:4"><span class="ficha">Creación</span><h3>Productora</h3><p>Espectáculos y producciones con sello propio.</p></div>
      </div>
    </div>
  </section>
@endsection
