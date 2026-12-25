{{-- «Instala Clave de Alma» (ADR 0040): el botón donde el navegador lo permite y, si no, los pasos de cada aparato. --}}
@extends('storefront.layouts.matriz')

@section('content')
  <section class="escena pagina app">
    <div class="wrap">
      <div class="app__head">
        <div>
          <h1 class="cartel">Llévate <span>Clave de Alma</span> en el móvil</h1>
          <p data-solo-web>Se instala desde aquí en unos segundos, sin pasar por ninguna tienda de aplicaciones. Tendrás su icono en la pantalla de inicio y se abrirá a pantalla completa.</p>
          <p class="app__puesta">Ya la tienes instalada: busca el icono de Clave de Alma en tu pantalla de inicio.</p>
          <p class="app__aviso" data-dentro-de-otra hidden>Estás viendo esta página dentro de otra app, y desde ahí no se puede instalar. Ábrela antes en tu navegador: toca los tres puntos y «Abrir en el navegador».</p>
          <button type="button" class="btn btn--rojo app__boton" data-instalar>Instalar ahora</button>
        </div>
        <figure class="app__qr">
          {!! $qr !!}
          <figcaption>¿Estás en el ordenador? Apunta con la cámara del móvil.</figcaption>
        </figure>
      </div>

      <div class="app__pasos" data-pasos>
        <section data-aparato="iphone">
          <h2 class="cartel">iPhone y iPad</h2>
          <ol>
            <li>Abre esta página en <b>Safari</b>.</li>
            <li>Toca <b>Compartir</b>, el cuadrado con una flecha. En los iPhone más nuevos está dentro de los tres puntos.</li>
            <li>Elige <b>Añadir a pantalla de inicio</b> y toca <b>Añadir</b>.</li>
          </ol>
        </section>
        <section data-aparato="android">
          <h2 class="cartel">Android</h2>
          <ol>
            <li>Abre esta página en <b>Chrome</b>.</li>
            <li>Toca los <b>tres puntos</b> de arriba.</li>
            <li>Elige <b>Añadir a pantalla de inicio</b> o <b>Instalar aplicación</b>, y confirma.</li>
          </ol>
        </section>
        <section data-aparato="ordenador">
          <h2 class="cartel">Ordenador</h2>
          <ol>
            <li>Abre esta página en <b>Chrome</b> o <b>Edge</b>.</li>
            <li>Pulsa el icono de <b>instalar</b>, a la derecha de la barra de direcciones.</li>
            <li>En un Mac con <b>Safari</b>: menú Archivo y <b>Añadir al Dock</b>.</li>
          </ol>
        </section>
      </div>
    </div>
  </section>
@endsection
