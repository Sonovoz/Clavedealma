# ADR 0033 · Ficha de producto común y productos acabados

- Estado: aceptado
- Fecha: 2026-12-15

## Contexto

La dirección ha montado en «Farruquito · Fichas de producto» (PDF) la estructura de venta de un artículo, y ese formato es el que se usará en **todas las tiendas**. Además, al entrar en la tienda de un artista hay que **priorizar los productos acabados para venta directa**: los que ya tienen sus fotos definitivas (modelo y detalles) y la ficha completa, por delante de los diseños que aún no las tienen.

Hasta ahora la ficha copiaba la de WooCommerce: una foto grande con miniaturas, cantidad, SKU y pestañas. La pasarela ordenaba solo por colecciones.

## Decisión

**Regla para todas las tiendas: un mismo esquema de producto.** Todas las tiendas que se construyan muestran los productos igual, sea cual sea el ambiente y los colores del artista:

- la **tarjeta** de los listados (`storefront/partials/card`): foto con segunda foto al pasar el ratón, nombre, prenda, precio con rebaja legal y colores. Es la misma en la pasarela, «Destacados», las colecciones, «También te puede gustar» y cualquier sección de la portada que enseñe productos;
- la **ficha** (`storefront/partials/product`), descrita más abajo;
- el **orden**: primero los acabados (punto 2).

El diseño del artista pone el ambiente: sus secciones, fotos y textos de portada, colores y letras (variables `--sf-*`, también el marco de la tarjeta, `--sf-card-frame`). No tiene tarjeta ni ficha propias y no pinta precios ni disponibilidad. Lo comprueba `tests/Architecture/StoreDesignsTest`. Las secciones de ambiente pueden enlazar a una ficha («Ver la sudadera»), pero cuando enseñan productos con su precio, usan la tarjeta común.

**1. Una sola ficha para todas las tiendas** (`storefront/partials/product`), con el orden del PDF:

1. Migas: Inicio / tienda / colección / artículo.
2. Todas las fotos a la vista: la primera en grande y las demás debajo (ADR 0036; antes, 2 × 2). En el móvil se deslizan una a una. Si el color elegido tiene fotos propias, solo se ven esas y las generales.
3. «Tienda · Colección X», nombre, precio con «IVA incluido».
4. «Color: …» con muestras y «Talla: …» con «Guía de tallas». Talla única si no hay tallas.
5. Botón a todo el ancho «Añadir a la cesta»; sin selector de cantidad (se cambia en la cesta).
6. Nota de corte y modelo: «Corte oversize. El modelo mide 1,80 m y lleva una M.» Sale de la prenda base (`fit`) y del producto (`model_info`).
7. Recuadro de garantías: «Fabricado bajo pedido · listo en 5–7 días», envío y devolución en 14 días (o «sin devolución» si es personalizado) y formas de pago.
8. Desplegables: **Descripción** (abierta), **Composición y cuidados** y **Envíos y devoluciones**. Las viñetas de la descripción se escriben en el editor del panel.
9. «También te puede gustar»: cuatro artículos de la tienda, primero los acabados.

**Los colores y las letras son los de cada diseño** (variables `--sf-*`). El PDF es blanco, pero la tienda de Farruquito conserva su negro y oro. La estructura es la misma en todas.

**2. «Producto acabado · venta directa»**: una casilla del producto (`products.finished`) que **marca el equipo** en la ficha del panel o con la columna `acabado` del importador.

- Los acabados van primero en la pasarela, en las colecciones, en «También te puede gustar», en las tarjetas de la portada del market y en sus «Novedades» (`StoreCatalog::cards`, `related`; `MarketController`).
- ~~Cada tienda abre con la sección «Destacados» (`storefront/partials/direct`).~~ Sustituido por el ADR 0034: la tienda abre con la pasarela completa, con los acabados los primeros.
- Los no acabados **siguen a la venta**, detrás.
- En el listado del panel hay una columna «Acabado» y un filtro.

## Consecuencias

- Una tienda nueva tiene la tarjeta y la ficha del formato sin hacer nada; su diseño solo pone colores y letras.
- La tienda de Farruquito deja su tarjeta propia (marco dorado, referencia, «Ver la pieza») y su bloque de tote bags con precio propio: ahora usa la tarjeta común con su negro y oro. Esto sustituye lo que permitía el ADR 0009 («y, si quieren, su propia tarjeta»).
- Para que un artículo luzca como en el PDF hacen falta en el panel:
  - 4 fotos;
  - una descripción con viñetas;
  - la información del modelo;
  - una prenda base con corte, composición y cuidados.

  La casilla es la forma de decir «este ya está listo».
- Se dejan de copiar de WooCommerce la cantidad, el SKU visible y las pestañas de la ficha (ADR 0025 sigue igual en el panel). El SKU sigue en los datos estructurados de Google.
