{{--
    Matriz de Clave de Alma: portada del market. Abre como un concierto (ADR 0039): el logo a
    contraluz y camisetas y polos (ADR 0035) en las pantallas del escenario, con fotos reales del
    catálogo y siempre con persona si la hay. Las tiendas oficiales son el centro: van justo después del hero, cada tarjeta enseña
    sus prendas con precio y debajo están las novedades de todas las tiendas (MarketController).
    La plantilla no calcula precios ni rebajas: llegan hechos de StoreCatalog.
--}}
@extends('storefront.layouts.matriz', ['foco' => true])
@section('antes')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
@if ($staff && collect($stores)->contains('hidden', true))
    <div class="sf-preview" role="status">Vista previa para el equipo: las tiendas marcadas «solo equipo» no las ve el público. <a href="{{ url('/admin') }}">Volver al panel</a></div>
@endif
@endsection

@section('content')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
  <!-- ESCENA 1 · El concierto: el nombre a contraluz y las prendas en las pantallas del escenario (ADR 0039) -->
  <section @class(['concierto', 'concierto--sin-prendas' => $showcase === []]) id="concierto" aria-label="Portada">
    {{-- Solo luz y público: no tapan ni retrasan las prendas. Sin JavaScript queda el haz. --}}
    <div class="concierto__haz" aria-hidden="true"></div>
    <canvas class="concierto__humo" aria-hidden="true"></canvas>
    <div class="concierto__marca">
      {{-- El logo es siempre el archivo original: sin filtros, sin deformar y sin cambiar de color. --}}
      <img class="concierto__logo" src="{{ $a('logo.png') }}" alt="Clave de Alma" width="614" height="243" fetchpriority="high">
      <h1>Somos el marketplace de los artistas actuales</h1>
      @if ($showcase === [])
        <p>Ropa y piezas oficiales de tus artistas, hechas bajo pedido.</p>
        @if ($stores !== [])<a class="btn btn--luz" href="#tiendas">Entrar en las tiendas</a>@endif
      @endif
    </div>
    @if ($showcase !== [])
      {{-- Fotos reales del catálogo, siempre con persona si la hay (MarketController::showcase). --}}
      <ul class="pantallas" aria-label="Prendas a la venta">
        @foreach ($showcase as $k => $item)
          @php($o = $k > intdiv(count($showcase), 2) ? $k - count($showcase) : $k)
          <li class="pantalla" style="--o:{{ $o }};--a:{{ abs($o) }}" @if ($o === 0) data-centro @endif @if (abs($o) > 1) data-lejos @endif data-url="{{ $item['url'] }}" data-precio="{{ $item['price'] }}" data-nombre="{{ $item['name'] }}">
            <a href="{{ $item['url'] }}" draggable="false">
              {{-- Las de más lejos se descargan cuando se acercan. --}}
              <img @if (abs($o) > 1) loading="lazy" @endif src="{{ $item['image'] }}" {{ \App\Storefront\Photo::attributes($item['image'], '(min-width: 821px) 360px, 88vw') }} alt="{{ $item['name'] }}" fetchpriority="{{ $o === 0 ? 'high' : 'low' }}" decoding="async">
              @if ($item['discount'])<span class="pantalla__rebaja">−{{ $item['discount']['percent'] }} %</span>@endif
              <span class="pantalla__txt">
                <span class="pantalla__artista">{{ $item['store'] }}</span>
                <span class="cartel pantalla__nombre">{{ $item['name'] }}</span>
                <span class="pantalla__precio">@if ($item['discount'])<s>{{ $item['discount']['before'] }}</s> @endif{{ $item['price'] }}</span>
              </span>
            </a>
          </li>
        @endforeach
      </ul>
    @endif
    <canvas class="concierto__publico concierto__publico--lejos" aria-hidden="true"></canvas>
    <canvas class="concierto__publico concierto__publico--cerca" aria-hidden="true"></canvas>
    @if ($showcase !== [])
      <div class="concierto__compra">
        <button type="button" class="concierto__paso" data-paso="-1" aria-label="Prenda anterior" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m15 5-7 7 7 7"/></svg></button>
        <a class="btn btn--luz concierto__quiero" href="{{ $showcase[0]['url'] }}">La quiero · {{ $showcase[0]['price'] }}</a>
        <button type="button" class="concierto__paso" data-paso="1" aria-label="Prenda siguiente" hidden><svg viewBox="0 0 24 24" aria-hidden="true"><path d="m9 5 7 7-7 7"/></svg></button>
      </div>
      @if (count($stores) === 1)
        <a class="concierto__todas" href="{{ $stores[0]['url'] }}{{ $lead['type'] ? '?prenda='.$lead['type'] : '' }}">{{ $lead['all'] }}</a>
      @else
        <a class="concierto__todas" href="#novedades">{{ $lead['more'] }}</a>
      @endif
    @endif
  </section>

  <!-- ESCENA 2 · Tiendas oficiales: el centro de la portada -->
  <section class="escena escena--tiendas" id="tiendas">
    <div class="wrap">
      <div class="cabecera-seccion">
        <div>
          <span class="eyebrow rv">Artist Goods</span>
          <h2 class="cartel palabras">Tiendas oficiales</h2>
        </div>
        <p class="rv">Cada artista tiene su propia tienda, con su universo visual y su dirección. Entra, elige y llévate su música puesta. Un solo carrito y un solo pago para todas.</p>
      </div>
      @if ($genres !== [])
        <div class="generos rv" role="group" aria-label="Filtrar por estilo">
          <button class="chip" type="button" aria-pressed="true" data-g="todos">Todos</button>
          @foreach ($genres as $key => $label)
            <button class="chip" type="button" aria-pressed="false" data-g="{{ $key }}">{{ $label }}</button>
          @endforeach
        </div>
      @endif
      <div class="tiendas">
        @forelse ($stores as $k => $shop)
          <article class="tienda {{ $k === 0 ? 'tienda--primera' : '' }} {{ $shop['image'] ? '' : 'tienda--sin-foto' }} tilt rv" data-g="{{ $shop['genres'] }}" style="--d:{{ $k % 4 }}">
            @if ($shop['image'])<img class="tienda__foto" src="{{ $shop['image'] }}" alt="" loading="lazy" decoding="async" style="object-position:50% 20%">@endif
            <a class="tienda__enlace" href="{{ $shop['url'] }}" aria-label="Entrar en la tienda de {{ $shop['name'] }}"></a>
            @if ($shop['hidden'])<span class="tienda__oculta">{{ $shop['status'] }} · solo equipo</span>@endif
            <span class="ficha">{{ $shop['ficha'] }}</span>
            <h3>{{ $shop['name'] }}</h3>
            <span class="url">{{ \Illuminate\Support\Str::beforeLast($shop['address'], '/') }}/<b>{{ \Illuminate\Support\Str::afterLast($shop['address'], '/') }}</b></span>
            @if ($shop['products'] !== [])
              <ul class="tienda__prendas" aria-label="Prendas de {{ $shop['name'] }}">
                @foreach ($shop['products'] as $item)
                  <li><a href="{{ $item['url'] }}"><img src="{{ $item['image'] }}" {{ \App\Storefront\Photo::attributes($item['image'], '(min-width: 900px) 160px, 28vw') }} alt="{{ $item['name'] }}" loading="lazy" decoding="async"><span>@if ($item['discount'])<s>{{ $item['discount']['before'] }}</s> @endif{{ $item['price'] }}</span></a></li>
                @endforeach
              </ul>
            @endif
            <div class="tienda__pie">
              @if ($shop['count'] > 0)<span class="tienda__desde">{{ $shop['count'] }} {{ $shop['count'] === 1 ? 'pieza' : 'piezas' }} · desde {{ $shop['from'] }}</span>@else<span class="tienda__desde">Muy pronto, sus primeras piezas</span>@endif
              <span class="tienda__cta" aria-hidden="true">Entrar en la tienda <svg viewBox="0 0 24 24"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></span>
            </div>
          </article>
        @empty
          <p class="tiendas__vacio">Muy pronto, las primeras tiendas oficiales.</p>
        @endforelse
        <div class="tienda tienda--artista tilt rv" data-g="todos" style="--d:1">
          <div>
            <span class="ficha">Para artistas</span>
            <h3>Tu línea oficial</h3>
            <ul>
              <li>Dirección creativa: concepto, narrativa y estética</li>
              <li>Producción bajo pedido y control de calidad</li>
              <li>Tienda, pagos, envíos y devoluciones</li>
              <li>Liquidación mensual de tus ventas</li>
            </ul>
          </div>
          <a class="btn magnet" href="{{ route('about') }}" style="align-self:flex-start">Cómo trabajamos</a>
        </div>
      </div>
    </div>
  </section>

  @if ($latest !== [])
    <!-- ESCENA 3 · Novedades de todas las tiendas -->
    <section class="escena escena--novedades" id="novedades">
      <div class="wrap">
        <div class="cabecera-seccion">
          <div>
            <span class="eyebrow rv">Recién llegado</span>
            <h2 class="cartel palabras">Novedades</h2>
          </div>
          <p class="rv">Lo último que han estrenado tus artistas en sus tiendas. Cada pieza se fabrica bajo pedido para ti.</p>
        </div>
        <div class="productos productos--tiendas">
          @foreach ($latest as $k => $item)
            <a class="producto rv" href="{{ $item['url'] }}" style="--d:{{ $k % 4 }}">
              <div class="producto__vis">
                @if ($item['image'])<img src="{{ $item['image'] }}" {{ \App\Storefront\Photo::attributes($item['image'], '(min-width: 900px) 25vw, 50vw') }} alt="" loading="lazy" decoding="async">@endif
                @if ($item['hover'])<img class="producto__otra" data-src="{{ $item['hover'] }}" alt="" aria-hidden="true">@endif
                @if ($item['sold_out'])<span class="producto__tag">Agotado</span>@elseif ($item['discount'])<span class="producto__tag producto__tag--rojo">−{{ $item['discount']['percent'] }} %</span>@endif
              </div>
              <span class="ficha producto__tienda">{{ $item['store'] }}@if ($item['garment']) <span class="muted">· {{ $item['garment'] }}</span>@endif</span>
              <div class="producto__fila">
                <h3>{{ $item['name'] }}</h3>
                <span class="precio">@if ($item['discount'])<s>{{ $item['discount']['before'] }}</s> @endif{{ $item['price'] }}</span>
              </div>
            </a>
          @endforeach
        </div>
        @if (count($stores) === 1)
          <a class="btn btn--rojo magnet novedades__todo" href="{{ $stores[0]['url'] }}">Ver toda la tienda de {{ $stores[0]['name'] }} <svg viewBox="0 0 24 24"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></a>
        @endif
      </div>
    </section>
  @endif

  <!-- «Clava tu nombre» (ADR 0041): después de las prendas -->
  <section class="invita" aria-label="Clava tu nombre">
    <a class="invita__foto" href="{{ route('your-name') }}" tabindex="-1" aria-hidden="true"><img src="{{ $a('zapatos.webp') }}" srcset="{{ $a('zapatos-m.webp') }} 960w, {{ $a('zapatos.webp') }} 1536w" sizes="(min-width: 900px) 62vw, 100vw" alt="" width="1536" height="1024" loading="lazy" decoding="async"></a>
    <a class="invita__suela" href="{{ route('your-name') }}" tabindex="-1" aria-hidden="true"><img src="{{ $a('clava.webp') }}" alt="" width="720" height="1280" loading="lazy" decoding="async"></a>
    <div class="invita__txt">
      <h2 class="cartel palabras">Clava tu nombre</h2>
      <p class="rv">Escríbelo y se clava en la suela, clavo a clavo. Te llevas un vídeo para tus historias.</p>
      <a class="btn btn--luz" href="{{ route('your-name') }}">Clavar el mío</a>
    </div>
  </section>

  <!-- Garantías de compra -->
  <section class="garantias" aria-label="Comprar en Clave de Alma">
    <ul class="wrap">
      <li><b>Hecho para ti</b><span>Cada pieza se fabrica bajo pedido</span></li>
      <li><b>Envío a España y Portugal</b><span>Te avisamos por email cuando sale</span></li>
      <li><b>Pago seguro</b><span>Tarjeta · Bizum · Apple Pay · Google Pay</span></li>
      <li><b>Un solo carrito</b><span>Compra en varias tiendas y paga una vez</span></li>
    </ul>
  </section>

  <!-- App instalable (ADR 0040) -->
  <section class="instala" data-solo-web aria-label="Instalar la app">
    <div class="wrap">
      <img src="/icon-192.png" alt="" width="192" height="192" loading="lazy">
      <p><b>Clave de Alma, en tu móvil</b>Instálala en un momento, sin pasar por ninguna tienda de aplicaciones.</p>
      <a class="btn" href="{{ route('app') }}" data-instalar>Instalar la app</a>
    </div>
  </section>

  <!-- Quiénes somos, en corto: el resto está en «Cómo trabajamos» y The Club -->
  <section class="escena escena--breve" id="manifiesto">
    <div class="wrap manif">
      <figure class="revelado rv" id="revelado" style="margin:0">
        <img class="base" src="{{ $a('bailaora.webp') }}" alt="" aria-hidden="true" loading="lazy">
        <img class="luz" src="{{ $a('bailaora.webp') }}" alt="Bailaora de flamenco con mantón, en blanco y negro, entre humo" loading="lazy">
      </figure>
      <div class="manif__txt">
        <h2 class="cartel palabras">El arte y las emociones <em>no se fabrican</em></h2>
        <p class="rv">Clave de Alma nace para escuchar el universo creativo de cada artista y convertirlo en productos oficiales, experiencias y comunidad.</p>
        <div class="botones rv"><a class="btn" href="{{ route('about') }}">Cómo trabajamos</a><a class="btn" href="{{ route('club') }}">The Club</a></div>
      </div>
    </div>
  </section>
@endsection
