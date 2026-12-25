{{--
    Páginas de Clave de Alma con el diseño de la matriz: la portada, «Cómo trabajamos» y The Club.
    Cabecera, menú y pie comunes. Variables: $seo. Secciones: antes (avisos), content. $foco: la portada, que ya lleva el logo en grande.
--}}
@php($a = fn (string $file): string => \App\Storefront\Urls::designAsset('matriz', $file))
<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
    <meta name="theme-color" content="#070707">
    @include('storefront.partials.seo')
    {{-- La letra, cuanto antes: es lo primero que se lee. --}}
    <link rel="preload" as="font" type="font/woff2" crossorigin href="{{ \Illuminate\Support\Facades\Vite::asset('node_modules/@fontsource-variable/archivo/files/archivo-latin-wdth-normal.woff2') }}">
    @vite(['resources/css/storefront/matriz.css', 'resources/js/storefront/matriz.js'])
</head>
<body @class(['con-foco' => $foco ?? false])>
@yield('antes')
@unless ($foco ?? false)<div class="grano" aria-hidden="true"></div>@endunless
<div class="linterna" aria-hidden="true"></div>
<div class="progreso" aria-hidden="true"></div>

<header class="cab" id="cab">
  <div class="wrap cab__in">
    <a class="cab__logo" href="{{ route('market') }}" aria-label="Clave de Alma, inicio"><img src="{{ $a('logo.png') }}" alt="Clave de Alma" width="614" height="243"></a>
    <nav class="cab__nav" aria-label="Principal">
      <a href="{{ route('market') }}#tiendas">Tiendas</a>
      <a href="{{ route('market') }}#novedades">Novedades</a>
      <a href="{{ route('about') }}">Cómo trabajamos</a>
      <a href="{{ route('club') }}">The Club</a>
      <a href="{{ route('help') }}">Ayuda</a>
    </nav>
    <div class="cab__acc">
      <a class="icono" href="{{ route('search') }}" aria-label="Buscar" title="Buscar"><svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="6.5"/><path d="m16 16 4.5 4.5"/></svg></a>
      <a class="icono" href="{{ route('account.show') }}" aria-label="Mi cuenta" title="Mi cuenta"><svg viewBox="0 0 24 24"><circle cx="12" cy="8" r="4"/><path d="M4 21c1.5-4 4.5-6 8-6s6.5 2 8 6"/></svg></a>
      <a class="icono" href="{{ route('cart.show') }}" id="abrir-carrito" aria-label="Carrito ({{ $cartCount ?? 0 }})"><svg viewBox="0 0 24 24"><path d="M5 8h14l-1.2 12H6.2z"/><path d="M9 8V6.5a3 3 0 0 1 6 0V8"/></svg><span @class(['badge', 'on' => ($cartCount ?? 0) > 0]) id="badge" data-cart-count>{{ $cartCount ?? 0 }}</span></a>
      <button class="icono menu-btn" type="button" id="menu-btn" aria-label="Abrir menú" aria-expanded="false"><svg viewBox="0 0 24 24"><path d="M4 8h16M4 16h16"/></svg></button>
    </div>
  </div>
</header>

<nav class="menu-movil" id="menu-movil" aria-label="Menú móvil" hidden>
  <a href="{{ route('market') }}#tiendas">Tiendas</a><a href="{{ route('market') }}#novedades">Novedades</a><a href="{{ route('about') }}">Cómo trabajamos</a><a href="{{ route('club') }}">The Club</a><a href="{{ route('your-name') }}">Clava tu nombre</a><a href="{{ route('help') }}">Ayuda</a><a href="{{ route('app') }}" data-instalar data-solo-web>Instalar la app</a>
</nav>

<main id="inicio">
@yield('content')
</main>

<footer class="pie">
  <div class="wrap">
    <div class="pie__grid">
      <div class="pie__news">
        <h4>Clave de Alma</h4>
        <p>Tiendas oficiales de artistas. Cada pieza se fabrica bajo pedido y se envía a España y Portugal.</p>
        <ul class="pie__marcas"><li><a href="{{ route('about') }}">Cómo trabajamos</a></li><li><a href="{{ route('club') }}">The Club</a></li></ul>
      </div>
      <div><h4>Comprar</h4><ul><li><a href="{{ route('market') }}#tiendas">Tiendas de artistas</a></li><li><a href="{{ route('market') }}#novedades">Novedades</a></li><li><a href="{{ route('search') }}">Buscar una prenda</a></li><li><a href="{{ route('cart.show') }}">Carrito</a></li></ul></div>
      <div><h4>Ayuda</h4><ul><li><a href="{{ route('help') }}#envios">Envíos</a></li><li><a href="{{ route('help') }}#devoluciones">Devoluciones</a></li><li><a href="{{ route('help') }}#fabricacion">Fabricación bajo pedido</a></li><li><a href="{{ route('account.show') }}">Mis pedidos</a></li><li data-solo-web><a href="{{ route('app') }}" data-instalar>Instalar la app</a></li></ul></div>
      <div><h4>Información legal</h4><ul>@foreach (\App\Platform\Legal\LegalPage::cases() as $page)<li><a href="{{ route('legal', $page->value) }}">{{ $page->label() }}</a></li>@endforeach</ul></div>
    </div>
    <div class="pie__marca"><img src="{{ $a('logo.png') }}" alt="Clave de Alma" width="614" height="243"></div>
    <div class="pie__legal"><span>Clave de Alma · Premium Artists Platform · Madrid</span><span>Un solo carrito y un solo pago para todas las tiendas</span></div>
  </div>
</footer>
</body>
</html>
