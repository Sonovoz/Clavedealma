# ADR 0038 · Fotos a la medida de cada pantalla

- Estado: aceptado
- Fecha: 2026-12-23

## Contexto

En el móvil, la portada bajaba unos 890 KB en fotos y la tienda de Farruquito unos 2,3 MB. Las fotos iban a tamaño completo y cada prenda descargaba también la segunda, que solo se ve al pasar el ratón. El servidor no era el problema: monta cada página en unos 60 ms, así que guardar páginas en caché daría poco y arriesgaría precios o existencias atrasados.

## Decisión

1. **Copias WebP de 400, 640, 960 y 1400 px** (`App\Storefront\Photo`), en `storage/miniaturas/<ancho>/<ruta>`. El navegador elige con `srcset`. La original no se toca y nunca se agranda.
2. **Se crean solas**: la tarea `fotos:miniaturas` (cada 15 minutos) prepara las de las fotos nuevas y borra las que sobran. Si un cliente llega antes, `PhotoController` la crea en ese momento. Después las sirve el servidor web, sin PHP.
3. **La segunda foto solo se descarga donde hay ratón** (`data-src`, `js/storefront/hover.js`).
4. **Lo primero que se ve, con prioridad**: el logo o el retrato, las dos primeras prendas y la letra de los titulares. Una letra de reserva del mismo ancho evita que el lema salte de línea.
5. **Sin caché de páginas**: precios, rebajas y existencias salen siempre al momento.

## Consecuencias

- Toda foto del catálogo que se pinte en la web usa `Photo::attributes()`.
- Las copias no entran en la copia de seguridad: se rehacen solas.
- Con las fotos en S3, o sin la extensión `gd`, se usa la original y todo sigue funcionando.
