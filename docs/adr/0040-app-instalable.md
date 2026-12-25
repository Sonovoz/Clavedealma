# ADR 0040 · Clave de Alma, app instalable desde el navegador

- Estado: aceptado
- Fecha: 2026-12-25

## Contexto

Dirección quiere que el portal sea una webapp para cualquier aparato y que se instale en el móvil. Hacer apps para App Store y Google Play supondría dos programas más que mantener, sus revisiones y sus condiciones. La web ya se adapta a todas las pantallas; le faltaba poder instalarse.

## Decisión

**La misma web se instala como app** (PWA). Hay una sola: lo que se cambia en la web cambia en la app al momento, sin actualizaciones.

1. **Dos apps, cada una con su icono**:
   - **Clave de Alma** (`site.webmanifest`): todas las tiendas, la compra y «Mi cuenta». Icono rojo.
   - **Espacio del artista** (`artista.webmanifest`): solo `/artista`. Icono negro.
   - El panel del equipo (`/admin`) no se ofrece como app.
2. **`/app`** explica los pasos en iPhone, Android y ordenador, y pone primero los del aparato que la mira. Lleva un QR para pasar del ordenador al móvil. Es la dirección que se comparte en redes o en los paquetes.
3. **«Instalar la app»** está en la portada, el menú del móvil y los pies de página (`data-instalar`, `resources/js/storefront/instalar.js`). Donde el navegador lo permite abre su ventana de instalar; si no, lleva a `/app`. No hay avisos emergentes: nada tapa las prendas (ADR 0035). Con la app ya instalada, la invitación no sale (`data-solo-web`).
4. **Sin conexión** se ve una página propia con el logo, y vuelve sola cuando hay red (`public/sw.js`, `public/sin-conexion.html`). **Es lo único que se guarda**: nunca páginas, precios, carrito ni datos. Así no se enseña jamás un precio viejo ni quedan datos de un cliente en el aparato.

## Lo que hay que saber

- En el iPhone no existe un botón que instale: lo impide Apple. Hay que seguir los pasos de «Compartir».
- En el iPhone, la app no comparte la sesión con Safari: el carrito y «Mi cuenta» empiezan de cero la primera vez.
- Desde dentro de Instagram, TikTok o Facebook no se puede instalar; `/app` avisa y pide abrir el navegador.
- Las dos direcciones son del mismo sitio. Si alguien ya tiene la app general, su navegador puede no ofrecer el botón en `/artista`; el menú «Añadir a pantalla de inicio» funciona igual.
- Necesita HTTPS: en un servidor sin certificado no se ofrece.
- Si se cambia `sin-conexion.html` o el logo, hay que subir el número de `CAJA` en `sw.js`.

## Más adelante

- Avisos en el móvil (novedades, pedido enviado). Hace falta permiso de cada cliente y revisar la privacidad.
- App Store y Google Play, si algún día interesa: se puede envolver esta misma web.
