{{--
    «Clava tu nombre» (ADR 0041): un nombre escrito con clavos en la suela de un zapato flamenco,
    o dibujado por las cuerdas al rasguearlas, y un vídeo vertical para compartir. Nace de las
    fotos de los zapatos y las púas. No vende nada ni manda nada al servidor.
--}}
@extends('storefront.layouts.matriz')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))

@section('content')
  <section class="escena pagina taller" data-taller data-suela="{{ $a('suela.webp') }}" data-pizarra="{{ $a('pizarra.webp') }}" data-clavo="{{ $a('clavo.webp') }}" data-logo="{{ $a('logo.png') }}">
    <div class="wrap taller__in">
      <div class="taller__txt">
        <h1 class="cartel">Clava tu nombre</h1>
        <p data-lema>Clavo a clavo en la suela, o rasgueando las cuerdas. Llévate el vídeo para tus historias.</p>
        <p data-recibido hidden>Alguien ha clavado este nombre para ti. Ahora escribe el suyo y devuélveselo.</p>
      </div>

      <figure class="taller__escena">
        <canvas width="720" height="1280" role="img" aria-label="Tu nombre escrito con clavos en la suela de un zapato flamenco"></canvas>
        <figcaption>
          <span class="solo-pies">Toca el cuero y clava los tuyos.</span><span class="solo-manos">Pasa el dedo por las cuerdas.</span>
          <button type="button" data-quita hidden>Quitar mis clavos</button>
          <button type="button" data-otra>Repetir</button>
        </figcaption>
      </figure>

      <form class="taller__mandos">
        <div class="taller__campo">
        <label for="nombre">Tu nombre, o el de alguien</label>
        {{-- Sin «name» a propósito: así el navegador no puede mandarlo al servidor. --}}
        <input id="nombre" type="text" maxlength="14" placeholder="Escríbelo aquí" autocomplete="off" autocapitalize="characters" spellcheck="false" enterkeyhint="go">
        </div>
        <fieldset>
          <legend>¿Cómo lo hacemos?</legend>
          <label class="modo"><input type="radio" name="con" value="pies" checked><img src="{{ $a('zapatos-p.webp') }}" alt="Zapatos de baile flamenco con clavos en la suela" width="480" height="320"><span><b>Con los pies</b> Clávalo</span></label>
          <label class="modo"><input type="radio" name="con" value="manos"><img src="{{ $a('puas-p.webp') }}" alt="Púas de guitarra de Clave de Alma" width="480" height="320"><span><b>Con las manos</b> Rasguéalo</span></label>
        </fieldset>
        <div class="taller__llevar">
          <button type="button" class="btn btn--luz" data-video>Guardar vídeo</button>
          <button type="button" class="btn" data-foto>Guardar foto</button>
          <button type="button" class="btn" data-enlace>Enviar a alguien</button>
        </div>
        <p class="taller__estado" data-estado role="status"></p>
        <p class="taller__nota">Se hace en tu propio aparato: ni el nombre ni el vídeo pasan por nosotros.</p>
        <noscript><p class="taller__nota">Para verlo hace falta activar JavaScript en el navegador.</p></noscript>
      </form>
    </div>
  </section>

  <section class="escena decerca" id="de-cerca">
    <div class="wrap">
      <h2 class="cartel">Míralos de cerca</h2>
      <div class="decerca__fotos">
        <figure data-decerca>
          <div class="decerca__marco"><img src="{{ $a('zapatos.webp') }}" srcset="{{ $a('zapatos-m.webp') }} 960w, {{ $a('zapatos.webp') }} 1536w" sizes="(min-width: 900px) 50vw, 100vw" alt="Zapatos de baile flamenco de ante negro con el logo de Clave de Alma bordado y clavos en la suela" width="1536" height="1024" loading="lazy"></div>
          <figcaption role="group" aria-label="Acercar la foto de los zapatos">
            <button class="acerca" type="button" data-x="50" data-y="50" data-z="1" aria-pressed="true">Entera</button>
            <button class="acerca" type="button" data-x="100" data-y="49" data-z="2.1" aria-pressed="false">El bordado</button>
            <button class="acerca" type="button" data-x="1" data-y="33" data-z="2.4" aria-pressed="false">Los clavos</button>
            <button class="acerca" type="button" data-x="68" data-y="26" data-z="2.4" aria-pressed="false">La hebilla</button>
          </figcaption>
        </figure>
        <figure data-decerca>
          <div class="decerca__marco"><img src="{{ $a('puas.webp') }}" srcset="{{ $a('puas-m.webp') }} 960w, {{ $a('puas.webp') }} 1536w" sizes="(min-width: 900px) 50vw, 100vw" alt="Tres púas de guitarra, dos negras y una morada, con el logo de Clave de Alma" width="1536" height="1024" loading="lazy"></div>
          <figcaption role="group" aria-label="Acercar la foto de las púas">
            <button class="acerca" type="button" data-x="50" data-y="50" data-z="1" aria-pressed="true">Entera</button>
            <button class="acerca" type="button" data-x="93" data-y="56" data-z="2" aria-pressed="false">El logo</button>
            <button class="acerca" type="button" data-x="36" data-y="29" data-z="1.8" aria-pressed="false">La morada</button>
          </figcaption>
        </figure>
      </div>
    </div>
  </section>
@endsection
