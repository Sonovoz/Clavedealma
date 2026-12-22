{{--
    APERTURA DE TIENDA (común a todas las tiendas, ADR 0034).
    Regla: al entrar en la tienda de un artista se ven los productos de inmediato.
    1. Una franja corta con el ambiente del artista (logo, frase, foto). Por defecto,
       storefront.partials.band; un diseño puede pasar la suya en $band
       (designs/<clave>/band.blade.php): solo ambiente, nunca productos ni precios.
    2. Justo debajo, la pasarela común con todas las piezas (acabados primero).
    Las secciones propias del diseño (historia, colecciones, lookbook…) van después.
    Variables: las de la pasarela. Opcionales: $band (vista), $id (ancla, «tienda»).
--}}
<header class="sf-band">
    @include($band ?? 'storefront.partials.band')
</header>
@include('storefront.partials.showcase', ['id' => $id ?? 'tienda', 'compact' => true])
