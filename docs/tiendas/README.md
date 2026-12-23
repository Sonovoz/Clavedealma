# Esquema de tienda

Todas las tiendas de artistas siguen el mismo esquema: **un diseño propio y una pasarela de productos común**.

| Pieza | Qué es | Quién la hace | Dónde vive |
| --- | --- | --- | --- |
| **Diseño** | Portada, secciones, ambiente de cada colección, cabecera y pie con la imagen del artista. | El equipo de desarrollo, a partir de las fotos y estilos del artista. | `resources/views/storefront/designs/<clave>/`, `resources/css/storefront/designs/<clave>.css`, `resources/js/storefront/designs/<clave>.js` e imágenes en `resources/designs/<clave>/`. |
| **Pasarela** | Colecciones, filtros, rejilla de artículos y ficha del artículo: tallas, colores, guía de tallas, rebaja legal, composición y cuidados. | Nadie la toca. Muestra sola lo que el catálogo asigna a la tienda. | `resources/views/storefront/partials/` y `app/Storefront/StoreCatalog.php`. |
| **Artículos** | Los productos de la tienda. | El gestor de catálogo, desde la ficha del panel o la hoja del [protocolo](../protocolo/README.md). | Panel: *Catálogo*. |

El artista **no edita nada**. Solo recibe información de sus ventas.

## Direcciones

La dirección principal de cada tienda es **`https://clavedealma.es/<clave>`**, por ejemplo `clavedealma.es/farruquito` (ADR 0013). Es la única que usan los enlaces, la canónica y el mapa del sitio.

Además, dos direcciones redirigen ahí de forma permanente (301), conservando la página:
- `https://<clave>.clavedealma.es`, para quien la escriba así. Solo funciona si el DNS tiene el comodín `*.clavedealma.es`, que es opcional.
- `https://clavedealma.es/tienda/<clave>`, la dirección antigua de las pruebas.

La clave se elige en *Tiendas → Dirección de la tienda* y **no se cambia después de publicar**. No pueden usarse las palabras reservadas del market (`admin`, `carrito`, `pedidos`, `ayuda`, `legal`…; lista en `App\Modules\Stores\Domain\Subdomain::RESERVED`).

Páginas de cada tienda:

| Página | Ruta |
| --- | --- |
| Portada (diseño + pasarela) | `/<clave>` |
| Colección | `/<clave>/coleccion/<colección>` |
| Ficha de artículo | `/<clave>/p/<artículo>` |

La portada del market (`/`) es la **matriz de Clave de Alma**, con el diseño de [`docs/diseno/matriz`](../diseno/matriz/index.html). **Las tiendas oficiales son el centro de la portada**: todo está pensado para que quien entre visite una tienda y compre. Se rellena sola (`MarketController`), en este orden:

1. **Camisetas y polos en grande** (ADR 0035): el lema «Somos el marketplace de los artistas actuales» y cuatro fotos a todo el ancho (`MarketController::SHOWCASE`), bajo el foco y el nombre de Clave de Alma, sin telón ni retardos; en el móvil, de dos en dos. Primero las camisetas y los polos, y entre ellos los acabados y un diseño de cada; si no llegan a cuatro, completan las demás prendas. Salen siempre del catálogo: solo piezas publicadas, con foto y a la venta. Cada una lleva nombre, precio (con la rebaja, si la hay) y tienda, y abre su ficha. La línea de apoyo («Camisetas oficiales de tus artistas») dice lo que hay de verdad: «polos» aparece solo cuando alguna tienda vende uno. Si todavía no hay ninguna pieza con foto, sale la entrada con el telón y la fila «Abiertas ahora».
2. **Tiendas oficiales:** una tarjeta por tienda, la primera en grande. Cada tarjeta lleva su dirección (`clavedealma.es/<clave>`), tres prendas con foto y precio que enlazan a su ficha, cuántas piezas tiene y desde qué precio, y «Entrar en la tienda». Al final va la tarjeta «Tu línea oficial», que es para artistas.
3. **Novedades:** los 8 últimos artículos publicados de todas las tiendas, primero un artículo por diseño y sin repetir los de la primera pantalla mientras haya otros. Cada uno lleva su tienda, su prenda, su precio y, si la hay, la rebaja. Si solo hay una tienda, debajo va «Ver toda la tienda de…».
4. **Garantías de compra:** fabricación bajo pedido, envío a España y Portugal, formas de pago y un solo carrito.
5. Detrás, el universo de marca: manifiesto, merchan dinámico, sistema de trabajo, The Club y los pilares.

- Muestra las tiendas publicadas. El equipo, con la sesión iniciada, ve también las ocultas, marcadas «solo equipo».
- Precios, rebajas y agotados salen de `StoreCatalog`: la plantilla no calcula nada.
- La foto de cada tarjeta es `resources/designs/<diseño>/tarjeta.webp`, si existe.
- Los estilos para el filtro se eligen en el panel: *Tiendas → Estilos musicales*. El filtro solo aparece si las tiendas tienen más de un estilo, y solo con los estilos que existen.
- Del prototipo se ha quitado el drop de productos inventados y su carrito, y también las tarjetas de ejemplo de la rejilla de tiendas (Fusión, Gira y directo, Láminas firmadas, Artista × marca): en la rejilla solo hay tiendas de verdad.
- Los formularios del Club y de la comunidad todavía no guardan datos.

## Visibilidad

| Estado de la tienda | Quién la ve |
| --- | --- |
| Publicada | Todo el mundo. |
| Oculta / En preparación | Solo el superadministrador y el gestor de catálogo con sesión iniciada. Ven una franja amarilla de «vista previa», y la página no se indexa. |

Las imágenes del diseño (retratos, logotipos…) se sirven por `/_diseno/<clave>/<fichero>` y siguen la misma regla: las de una tienda oculta no salen a Internet.

Los artículos en borrador no aparecen en la pasarela. El equipo puede abrir su ficha para revisarla antes de publicar.

## Crear el diseño de una tienda nueva

1. Dar de alta el artista y la tienda en el panel, con la tienda en estado *Oculta*.
2. Crear `resources/views/storefront/designs/<clave>/`. Es obligatorio:
   - `layout.blade.php` (cabecera, `@yield('content')` y pie), que extiende `storefront.layouts.shop`.

   Es opcional, y si falta se usa la versión de la plantilla base:
   - `home.blade.php`: **empieza siempre por** `@include('storefront.partials.opening')` (franja + todas las piezas, ADR 0034) y después van las secciones propias. No incluye otra pasarela.
   - `band.blade.php`: la franja de apertura con el ambiente del artista (logo, foto, frase). Es corta y nunca enseña productos. Se pasa así: `@include('storefront.partials.opening', ['band' => 'storefront.designs.<clave>.band'])`.
   - `collection.blade.php`: incluye la pasarela común.

   **No se crean** `card.blade.php` ni `product.blade.php`: la tarjeta y la ficha son las mismas en todas las tiendas (ADR 0033). Si una sección de la portada enseña productos con su precio, usa `@include('storefront.partials.card')`.
3. Crear la hoja de estilos del diseño:
   - Importa `../showcase.css`.
   - Define las variables `--sf-*`: fondo, tinta, acento, líneas, fuentes y color de rebaja.
   - Carga las fuentes con `@fontsource`. Nunca desde Google Fonts.
4. El JS del diseño importa `../app.js` (filtros y ficha) y añade sus efectos.
5. Registrar el diseño en `config/storefront.php` y sus entradas en `vite.config.js`.
6. En el panel, *Tiendas → Diseño de la tienda*, elegir el diseño nuevo.
7. Cargar los artículos (ficha o hoja). Cuando el artista lo apruebe, pasar la tienda a *Publicada*.

**Reglas del diseño:**

- **Camisetas y polos por delante** (ADR 0035): dentro de los acabados y dentro de los demás, y los primeros en el filtro de prendas. El tipo es la primera palabra de la prenda base, así que un polo se da de alta con una prenda base que empiece por «Polo». `/<clave>?prenda=camiseta` abre la tienda ya filtrada.
- **Al entrar, los productos de inmediato** (ADR 0034): primero la franja corta del artista y justo debajo la pasarela con todas las piezas. Las secciones de ambiente van después. Lo vigila `tests/Architecture/StoreDesignsTest`.

- Puede enlazar a artículos concretos por su modelo (en la portada, `$p('FQ-OS-01')` lleva a la ficha).
- No calcula precios, rebajas ni disponibilidad: los recibe de la pasarela.
- No guarda datos de producto en el código. Si una sección necesita un artículo, lo busca por su modelo, y si ese artículo no está publicado, el enlace va a la pasarela.

## Funcionamiento como WooCommerce

La pasarela, la ficha y el carrito siguen los flujos y los nombres de WooCommerce, para que quien venga de WordPress los reconozca. Se copia el funcionamiento, no el aspecto: cada tienda conserva su diseño.

- **Tienda**: «Mostrando 1–12 de N resultados», desplegable «Ordenar por» (predeterminado, popularidad, últimos, precio bajo a alto y alto a bajo) y paginación de 12 en 12. La popularidad son las unidades vendidas en pedidos pagados y no cancelados.
- **Ficha**: tiene su propio formato, común a todas las tiendas (ADR 0033; ver «Ficha de producto y productos acabados», más abajo).
- **Carrito**: tabla con ×, Producto, Precio, Cantidad y Subtotal, botón «Actualizar carrito», y caja «Totales del carrito» con «Calcular envío» y «Finalizar compra».
- Lo que no se copia es el «precio anterior» escrito a mano: el tachado lo calcula el sistema (ADR 0008).

## Ficha de producto y productos acabados (ADR 0033)

**Regla: todas las tiendas muestran los productos con el mismo esquema**, sea cual sea el ambiente del artista: la misma tarjeta (`storefront/partials/card`), la misma ficha (`storefront/partials/product`) y el mismo orden (acabados primero). El diseño solo pone colores, letras y el marco de la tarjeta (`--sf-card-frame`, `--sf-card-frame-hover`). Lo vigila la prueba `tests/Architecture/StoreDesignsTest`.

La ficha sigue el formato de «Farruquito · Fichas de producto», igual en todas las tiendas y con los colores de cada diseño:

- fotos en cuadrícula de 2 × 2 (en el móvil se deslizan);
- «Tienda · Colección», nombre, precio con «IVA incluido»;
- «Color: …», «Talla: …» con «Guía de tallas», y el botón «Añadir a la cesta»;
- nota de corte y modelo;
- recuadro de garantías (fabricado bajo pedido, envío y devolución, pago);
- desplegables Descripción · Composición y cuidados · Envíos y devoluciones;
- «También te puede gustar».

**Productos acabados.** En la ficha del panel, la casilla **«Producto acabado · venta directa»** (o la columna `acabado` del importador) marca los artículos que ya tienen sus fotos definitivas y la ficha completa:

- salen los primeros en la pasarela, las colecciones, «También te puede gustar» y la portada del market;
- la tienda abre con ellos: son las primeras piezas de la rejilla que se ve nada más entrar (ADR 0034).

Los demás siguen a la venta, detrás.

Para que una ficha luzca como en el formato, rellena en el panel:
- 4 fotos (modelo y detalles);
- una descripción con un párrafo y viñetas;
- la información del modelo (`El modelo mide 1,80 m y lleva una M.`);
- en la prenda base: corte, composición y cuidados.

## Diseños disponibles

| Clave | Tienda | Origen |
| --- | --- | --- |
| `base` | Plantilla neutra para tiendas sin diseño propio. | — |
| `farruquito` | Farruquito: On Stage, Artist Voice e Iconic. | Prototipo [`docs/diseno/farruquito`](../diseno/farruquito/index.html), confidencial. |
