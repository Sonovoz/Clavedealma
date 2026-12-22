# ADR 0034 · Las tiendas abren con los productos

- Estado: aceptado
- Fecha: 2026-12-22

## Contexto

El cliente quiere que, al entrar en la tienda de un artista, **los productos se vean de inmediato**, con la referencia de Polo Club y adaptados a los colores de cada artista. Es una regla para todas las webs de artistas que se hagan.

Hasta ahora cada diseño abría con su portada: la de Farruquito ocupaba toda la pantalla, con «Destacados» (ADR 0033) debajo y la pasarela completa al final de la página.

## Decisión

**Toda tienda abre con la apertura común** (`storefront/partials/opening`):

1. **Una franja corta con el ambiente del artista** (`<header class="sf-band">`):
   - La de por defecto (`storefront/partials/band`) lleva el nombre de la tienda (h1) y su frase.
   - Un diseño puede tener la suya (`designs/<clave>/band.blade.php`), con su logo, foto y efectos. Es solo ambiente: ni productos, ni precios, ni pasarela.
2. **Justo debajo, la pasarela común con todas las piezas** (`storefront/partials/showcase`, modo compacto):
   - sin cabecera visible;
   - con los filtros de colección y de prenda, «Ordenar por» y la rejilla;
   - los productos acabados primero (ADR 0033).

Las secciones propias del diseño (colecciones, historia, lookbook, gira…) van **después**. El diseño no incluye otra pasarela en su portada: la de la apertura ya tiene todas las piezas.

- La sección «Destacados» (`storefront/partials/direct`) desaparece. Los acabados ya salen los primeros en la rejilla que abre la tienda.
- Lo comprueba `tests/Architecture/StoreDesignsTest`:
  - la portada de cada diseño empieza por `@include('storefront.partials.opening')` y no incluye otra pasarela;
  - la franja de un diseño no enseña productos.
- Las pruebas de la tienda comprueban, en la página servida, que tras la franja va la pasarela.

En Farruquito, la franja es su portada en corto: «On Stage», el retrato, el polvo dorado, el logo y la frase. La pasarela lleva el ancla `#coleccion`, a la que ya apuntan su menú y sus botones.

## Consecuencias

- Una tienda nueva cumple la regla sin hacer nada si usa la portada base. Si tiene diseño propio, solo dibuja su franja y sus secciones.
- En ordenador, la primera fila de productos se ve sin bajar. En el móvil, los filtros van en una línea que se desliza, para que las fotos queden arriba.
- Lo siguiente del plan (tarjeta y ficha con la referencia de Polo Club) se apoya en esta apertura.
