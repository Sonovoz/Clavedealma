{{-- The Club (ADR 0037). --}}
@extends('storefront.layouts.matriz')

@section('content')
  <!-- The Club -->
  <section class="club escena pagina" id="club">
    <div class="club__haz" id="club-haz" aria-hidden="true"></div>
    <div class="wrap">
      <div class="club__head">
        <h1 class="cartel palabras">The Club <span class="club__sub">un club, no una sala</span></h1>
        <p class="rv">La sede física donde el universo del artista se convierte en experiencia, comunidad y memoria. Conciertos boutique, jam sessions, lanzamientos y noches con aforo limitado en Madrid.</p>
      </div>

      <div class="formatos">
        <div class="formato rv"><h3>Artist Goods Launch</h3><p>Colección oficial, actuación, firma y venta exclusiva.</p></div>
        <div class="formato rv" style="--d:1"><h3>Album Release</h3><p>Escucha, conversación, visuales, fiesta y cápsula limitada.</p></div>
        <div class="formato rv" style="--d:2"><h3>Concierto boutique</h3><p>El artista a un metro del público. La emoción se vuelve exclusiva.</p></div>
        <div class="formato rv"><h3>Meet the Artist</h3><p>Firma, fotos, piezas especiales y vínculo directo.</p></div>
        <div class="formato rv" style="--d:1"><h3>Jam Session</h3><p>Colaboraciones inesperadas. Lo imprevisible es el lujo.</p></div>
        <div class="formato rv" style="--d:2"><h3>Culture &amp; Brand Night</h3><p>Arte, diseño, moda, producto, networking y música.</p></div>
      </div>

      <div class="estilos rv" aria-label="Estilos musicales">
        <span>Flamenco</span><span>Música latina</span><span>Fusión</span><span>DJ's</span><span>Performances</span>
      </div>
    </div>
  </section>
@endsection
