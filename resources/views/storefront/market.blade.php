{{--
    Matriz de Clave de Alma: portada del market. Diseño portado de docs/diseno/matriz.
    Nada más entrar, camisetas y polos en grande (ADR 0035): fotos reales del catálogo,
    nunca imágenes sueltas. Las tiendas oficiales son el centro: van justo después del hero, cada tarjeta enseña
    sus prendas con precio y debajo están las novedades de todas las tiendas (MarketController).
    La plantilla no calcula precios ni rebajas: llegan hechos de StoreCatalog.
--}}
@extends('storefront.layouts.matriz', ['foco' => $showcase !== []])
@section('antes')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
@if ($staff && collect($stores)->contains('hidden', true))
    <div class="sf-preview" role="status">Vista previa para el equipo: las tiendas marcadas «solo equipo» no las ve el público. <a href="{{ url('/admin') }}">Volver al panel</a></div>
@endif
@if ($showcase === [])
<!-- Telón de apertura (con prendas a la venta no sale: nada las tapa) -->
<div class="telon" aria-hidden="true"><div class="telon__haz"></div><img class="telon__logo" src="{{ $a('logo.png') }}" alt=""></div>
@endif
@endsection

@section('content')
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
  @if ($showcase !== [])
  <!-- ESCENA 1 · Las prendas: camisetas y polos en grande nada más entrar (ADR 0035) -->
  <section class="hero hero--escaparate" id="hero" aria-label="Portada">
    {{-- El foco se enciende sobre el nombre y las prendas a la vez: es solo luz, no tapa ni retrasa nada. --}}
    <div class="haz" id="haz" aria-hidden="true"></div>
    <div class="foco-punto" aria-hidden="true"></div>
    <canvas id="polvo" aria-hidden="true"></canvas>
    <div class="wrap hero__cab">
      <img class="hero__marca" src="{{ $a('logo.png') }}" alt="Clave de Alma" width="614" height="243" fetchpriority="high">
      <h1 class="cartel hero__lema">Somos el marketplace de los artistas actuales</h1>
      <p class="cartel hero__que">{{ $lead['label'] }} oficiales de tus artistas</p>
      <div class="hero__ctas">
        @if (count($stores) === 1)
          <a class="btn btn--rojo" href="{{ $stores[0]['url'] }}{{ $lead['type'] ? '?prenda='.$lead['type'] : '' }}">{{ $lead['type'] ? 'Ver todas las '.\Illuminate\Support\Str::lower($lead['label']) : 'Ver todas las prendas' }}</a>
        @else
          <a class="btn btn--rojo" href="#novedades">Ver más prendas</a>
        @endif
        <a class="btn" href="#tiendas">Tiendas de artistas</a>
      </div>
    </div>
    {{-- Fotos reales del catálogo, cada una lleva a su ficha (MarketController::SHOWCASE). Sin telón ni retardos. --}}
    <ul class="escaparate" aria-label="Prendas a la venta">
      @foreach ($showcase as $k => $item)
        <li>
          <a href="{{ $item['url'] }}">
            <span class="escaparate__foto">
              <img src="{{ $item['image'] }}" {{ \App\Storefront\Photo::attributes($item['image'], '(min-width: 701px) 25vw, 50vw') }} alt="{{ $item['name'] }}" @if ($k < 2) fetchpriority="high" @endif decoding="async">
              @if ($item['hover'])<img class="escaparate__otra" data-src="{{ $item['hover'] }}" alt="" aria-hidden="true">@endif
              @if ($item['discount'])<span class="escaparate__tag">−{{ $item['discount']['percent'] }} %</span>@endif
            </span>
            <span class="escaparate__txt">
              <span class="escaparate__nombre">{{ $item['name'] }}</span>
              <span class="escaparate__precio">@if ($item['discount'])<s>{{ $item['discount']['before'] }}</s> @endif{{ $item['price'] }}</span>
              <span class="escaparate__tienda">{{ $item['store'] }}</span>
            </span>
          </a>
        </li>
      @endforeach
    </ul>
  </section>
  @else
  <!-- ESCENA 1 · El foco: solo mientras no haya prendas con foto a la venta -->
  <section class="hero" id="hero" aria-label="Portada">
    <div class="haz" id="haz" aria-hidden="true"></div>
    <div class="foco-punto" aria-hidden="true"></div>
    <div class="suelo" aria-hidden="true"></div>
    <img class="proyeccion" src="{{ $a('logo.png') }}" alt="" aria-hidden="true">
    <canvas id="polvo" aria-hidden="true"></canvas>
    <div class="wrap hero__in">
      <span class="eyebrow" style="color:var(--plata)">Tiendas oficiales de artistas</span>
      <h1 class="cartel hero__titulo" aria-label="El arte no se fabrica">
        <span class="ln" aria-hidden="true" data-split>El arte</span>
        <span class="ln" aria-hidden="true" data-split>no se fabrica</span>
      </h1>
      <p class="voz hero__sub">Ropa y piezas oficiales de tus artistas, hechas bajo pedido. Entra en su tienda y llévate su universo puesto.</p>
      <div class="hero__ctas">
        <a class="btn btn--rojo magnet" href="#tiendas">Entrar en las tiendas <svg viewBox="0 0 24 24"><path d="M4 12h15m-5-5 5 5-5 5"/></svg></a>
        @if ($latest !== [])<a class="btn magnet" href="#novedades">Ver novedades</a>@else<a class="btn magnet" href="#club">Entrar al Club</a>@endif
      </div>
      @if ($stores !== [])
        <nav class="hero__tiendas" aria-label="Tiendas abiertas">
          <span class="ficha muted">Abiertas ahora</span>
          @foreach (array_slice($stores, 0, 6) as $shop)
            <a href="{{ $shop['url'] }}">@if ($shop['image'])<img src="{{ $shop['image'] }}" alt="">@endif{{ $shop['name'] }}</a>
          @endforeach
        </nav>
      @endif
    </div>
    <div class="hero__pie">
      <div class="wrap">
        <span class="scroll-ind ficha muted"><i></i>Baja al escenario</span>
        <span class="ficha muted">Merchandising oficial · Un solo carrito para todas las tiendas</span>
      </div>
    </div>
  </section>
  @endif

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

  <!-- Garantías de compra -->
  <section class="garantias" aria-label="Comprar en Clave de Alma">
    <ul class="wrap">
      <li><b>Hecho para ti</b><span>Cada pieza se fabrica bajo pedido</span></li>
      <li><b>Envío a España y Portugal</b><span>Te avisamos por email cuando sale</span></li>
      <li><b>Pago seguro</b><span>Tarjeta · Bizum · Apple Pay · Google Pay</span></li>
      <li><b>Un solo carrito</b><span>Compra en varias tiendas y paga una vez</span></li>
    </ul>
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
        <div class="hero__ctas rv"><a class="btn" href="{{ route('about') }}">Cómo trabajamos</a><a class="btn" href="{{ route('club') }}">The Club</a></div>
      </div>
    </div>
  </section>
@endsection
