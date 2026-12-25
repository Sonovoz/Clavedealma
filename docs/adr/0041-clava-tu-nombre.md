# ADR 0041 · «Clava tu nombre»: una pieza para compartir en redes

- Estado: aceptado
- Fecha: 2026-12-25

## Contexto

Dirección mandó dos fotos (unos zapatos de baile con el logo bordado y clavos en la suela, y unas púas) y pidió algo original, muy visual y pensado para redes. Hasta ahora la web no tenía nada que la gente quisiera compartir.

## Decisión

**`/clava-tu-nombre`**: escribes un nombre y se clava, clavo a clavo, en la suela de un zapato flamenco. O una púa rasguea las cuerdas y, al vibrar, dibujan el nombre. Te llevas un vídeo vertical, una foto, o un enlace para mandárselo a alguien.

1. **Sale de los productos, no de un filtro de moda.** Los clavos de la suela y la púa son los de las fotos. Se elige tocando la propia foto.
2. **Pensado para historias, Reels y TikTok**: 9:16, el primer clavo cae en la primera décima, dura unos 6 segundos y cierra con el logo y «¿Y el tuyo? clavedealma.es». Nombre, logo y dirección quedan por encima de y = 1540 (de 1920): más abajo, las redes ponen sus botones.
3. **Se pasa de uno a otro**: el enlace lleva el nombre, y a quien lo abre se le invita a devolverlo.
4. **Todo ocurre en el aparato** de quien lo usa. El nombre va en el enlace detrás de «#», que el navegador no manda al servidor. No se guarda nada, así que no cambia la política de privacidad.
5. **El logo es el archivo original**, entero y sin tocar (ADR 0039). El nombre se escribe con clavos, nunca con el logo.
6. **No vende ni promete nada.** Los zapatos y las púas no están en el catálogo; si algún día se venden, entrarán por la ficha del panel como cualquier artículo.
7. En la portada va **después de las prendas** (ADR 0035).
8. El artista tiene un botón en *Recursos para redes* que abre la pieza con su nombre.

## Cómo está hecho

- `resources/js/storefront/nombre/`: `letras.js` (cada letra es una línea y sobre ella se reparten los clavos; con tildes, eñe y cedilla), `clavos.js`, `cuerdas.js` y `taller.js` (la página, el vídeo y la foto). Solo se descarga en esa página.
- La suela, la pizarra y el clavo los calcula `scripts/generar-suela.py`: sin fotos, sin bancos de imágenes y sin modelos 3D.
- El vídeo lo graba el navegador (`MediaRecorder`): MP4 donde se puede (iPhone, Chrome) y WebM en el resto. Donde no se puede grabar, queda la foto.
- No suena (decisión de dirección del 25/12). En Android, el móvil vibra al clavar.

## Lo que hay que saber

- Cualquiera puede escribir la palabra que quiera, y saldrá junto al logo. Pasa con todas las piezas de este tipo; no se ha puesto un filtro porque también quitaría nombres de verdad.
