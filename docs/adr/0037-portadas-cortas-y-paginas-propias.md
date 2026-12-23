# ADR 0037 · Portadas cortas: vender primero y contar la historia en su página

- Estado: aceptado
- Fecha: 2026-12-23

## Contexto

En el móvil, la portada de Clave de Alma medía 17 pantallas y la tienda de Farruquito 20. Detrás de las prendas venían el manifiesto, las líneas de producto, el sistema de trabajo, The Club y, en la tienda, los mismos diseños contados varias veces. Quien llegaba al final ya no tenía nada que comprar cerca, y la página pesaba más.

## Decisión

1. **La portada de Clave de Alma solo vende:** prendas, tiendas, novedades, garantías y un manifiesto breve con dos enlaces.
2. **Lo demás tiene su página**, con la misma cabecera y el mismo pie (`storefront/layouts/matriz`):
   - `/como-trabajamos`: manifiesto completo, qué se hace con cada artista, el proceso y los pilares;
   - `/club`: The Club.
3. **La portada de una tienda lleva una entrada por colección**, no la historia de cada una. La historia va en la **página de la colección**, detrás de sus piezas (`designs/<clave>/historias/<colección>`, opcional).
4. Los efectos de cada bloque solo se cargan donde el bloque existe: el JavaScript no da por hecho que una sección esté en la página.

## Consecuencias

- En el móvil, la portada queda en unas 8 pantallas y la tienda de Farruquito en unas 7.
- No se pierde ningún texto ni efecto de On Stage, Artist Voice e Iconic: cambian de sitio. Del lookbook se quedan 3 de las 6 fotos; los tote bags dejan de repetirse porque ya están entre las piezas.
- Las páginas de colección ganan contenido propio, con un `h1`, que también sirve para buscadores.
- `como-trabajamos` queda reservada como dirección de tienda (`club` ya lo estaba).
