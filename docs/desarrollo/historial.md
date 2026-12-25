# Historial del proyecto

Qué se ha ido construyendo, entrega a entrega, de la más reciente a la más antigua. Cada línea es un pull request de GitHub (`Sonovoz/Clavedealma`) y, cuando hubo una decisión técnica, su ADR (pestaña *Decisiones*).

**Regla**: cada entrega nueva añade aquí su línea, en el mismo pull request. Si cambia cómo está hecho algo, se actualiza también la guía (*Cómo está hecho*) y, si toca, el árbol del sistema (`App\Platform\Development\SystemMap`).

## Diciembre de 2026

| Fecha | Entrega | PR | ADR |
| --- | --- | --- | --- |
| 25/12 | **`robots.txt` en el servidor.** El Nginx del servidor respondía 404 al archivo que leen los buscadores. Ahora queda escrito en `public/` al aplicar una actualización y se repasa cada hora. | #65 | 0012 |
| 25/12 | **Clave de Alma, app instalable.** Se instala desde el navegador en iPhone, Android, tableta y ordenador, con su icono y a pantalla completa. `/app` explica los pasos y lleva un QR. El espacio del artista tiene su propia app, con otro icono. Sin conexión sale una página de aviso; nunca se guardan precios ni datos. | #64 | 0040 |
| 25/12 | **Portada sin sonido.** Se retira por el momento el botón «Con sonido»; las luces y todo lo demás siguen igual. | #63 | 0039 |
| 25/12 | **Luz limpia alrededor del logo.** El destello de detrás del logo salía con un punteado de ruido; ahora es una luz suave, sin puntos, y sube poco a poco en vez de dar un fogonazo. | #62 | 0039 |
| 25/12 | **La portada es un concierto.** Focos, humo y público con «Clave de Alma» en el centro, y las prendas en las pantallas del escenario con su precio y «La quiero». El logo es el original, sin tocar. Las fotos con persona van siempre primero en toda la web: cada foto lo dice («Sale una persona») y el listado enseña a qué artículos les falta. | #61 | 0039 |
| 23/12 | **Velocidad** (entrega E de la revisión del frontend). Cada pantalla baja las fotos a su medida y el móvil ya no descarga la segunda foto de cada prenda, que nunca se veía: en las mediciones, las fotos de la portada pasan de 663 a 307 KB y las de la tienda de Farruquito de 1.614 a 491 KB. El lema de la portada ya no salta al cargar la letra. Las copias se crean solas. | #60 | 0038 |
| 23/12 | **Cesta y pago más claros** (entrega D de la revisión del frontend). El envío se ve desde el carrito (a la península, marcado como estimado, hasta saber el código postal) y el destino no se vuelve a pedir al pagar. «Tu pedido» y el carrito del móvil enseñan la foto de cada prenda, y en el móvil el pedido va arriba con el total. Las cantidades se guardan solas y pulsar «Intro» en una ya no quita la prenda. | #59 | — |
| 23/12 | **Páginas más cortas** (entrega C de la revisión del frontend). En el móvil, la portada pasa de 17 a 8 pantallas y la tienda de Farruquito de 20 a 7. The Club (`/club`) y «Cómo trabajamos» (`/como-trabajamos`) tienen página propia, y la historia de On Stage, Artist Voice e Iconic va en la página de cada colección, detrás de sus piezas. | #58 | 0037 |
| 23/12 | **Ficha que vende más** (entrega B de la revisión del frontend). La primera foto sale en grande y sin huecos; en el móvil, el precio y el botón de compra van fijos abajo; y **«Comprar el look»**: la prenda y otras dos de su colección, cada una con su talla, a la cesta de una vez. La guía de tallas saldrá al poner las medidas de cada prenda. | #57 | 0036 |
| 23/12 | **Confianza** (entrega A de la revisión del frontend). La lupa busca de verdad (`/buscar`): prendas de todas las tiendas por nombre, prenda, color, colección o artista, sin tildes y en singular o plural. Página de **Ayuda** (`/ayuda`) con envíos, fabricación, devoluciones y pago, con las tarifas del panel. Los enlaces del pie llevan a su sitio. Fuera de la portada los datos de ejemplo (63/100, cuenta atrás, noches y fechas pasadas) y los dos formularios que no guardaban nada. | #56 | — |
| 23/12 | **El foco, el nombre y el lema de Clave de Alma, sobre las prendas.** La portada recupera la luz del foco, que se enciende sobre el logo en grande y el lema «Somos el marketplace de los artistas actuales», a la vez que las cuatro prendas y sin taparlas ni retrasarlas. | #55 | 0035 |
| 23/12 | **Actualizar la tienda de ejemplo desde el panel.** En *Estado del sistema*, el botón de Farruquito desaparecía cuando la tienda ya existía, así que las fotos y artículos nuevos no llegaban a la web al subir una versión. Ahora pasa a llamarse «Actualizar la tienda de ejemplo Farruquito» y la pone al día sin duplicar nada. Solo con la web en pruebas. | #54 | 0030 |
| 23/12 | **Camisetas y polos, lo primero que entra por los ojos.** La portada abre con cuatro prendas en grande, a todo el ancho, con nombre y precio, sin el telón ni las animaciones que tardaban más de 3 segundos en enseñarlas. En las tiendas, franja más baja, filtros en una línea (primero por prenda) y camisetas y polos por delante dentro de los acabados y del resto. `?prenda=camiseta` abre la tienda ya filtrada. | #53 | 0035 |
| 23/12 | **Primero, las fotos con personas.** En la tienda de ejemplo de Farruquito, 21 artículos que abrían con la ilustración pasan a abrir con su foto de modelo (la ilustración queda segunda y sale al pasar el ratón). Regla del protocolo: la foto `01` de cada artículo es siempre una foto con persona. Tres artículos aún no tienen ninguna (FQ-AV-08, FQ-IC-06 y FQ-OS-02B). | #52 | — |
| 22/12 | **Farruquito: los 5 artículos de «Fichas de producto» con sus fotos definitivas.** En la tienda de ejemplo, la camiseta oversize y la sudadera Serás Farruquito, la tote bag Serás Farruquito, la camiseta boxy Iconic y la tote bag Iconic toman el nombre, la descripción y el precio del PDF (de ejemplo), salen como «Producto acabado» y llevan las 19 fotos mejoradas. El importador admite viñetas en la descripción (líneas que empiezan por «- »). | #51 | — |
| 22/12 | **Las tiendas abren con los productos** (entrega 2 del plan con la referencia de Polo Club). Toda tienda empieza con una franja corta del artista y, justo debajo, la rejilla con todas sus piezas (acabadas primero, con filtros y «Ordenar por»); las secciones de ambiente van después. Farruquito convierte su portada en esa franja. Desaparece «Destacados». Una prueba de arquitectura impide montar una tienda que no abra así. | #50 | 0034 |
| 22/12 | **Portada con escaparate de productos.** La entrada de Clave de Alma enseña, en la primera pantalla, fotos reales de los productos que se venden: hasta 6 piezas del catálogo (acabadas primero, un diseño de cada, sin agotados), con tienda, nombre y precio, y cada una abre su ficha. Es la entrega 1 del plan de tiendas con la referencia de Polo Club. Además, la prueba del modo mantenimiento ya no deja en 503 a las demás cuando las pruebas van en paralelo. | #49 | — |
| 16/12 | **Envíos a España y Portugal**: la ficha de producto y la barra de la tienda de Farruquito dicen lo mismo que la portada y el SEO («Envío a España y Portugal»), en vez de «Envío a península». | #48 | — |
| 15/12 | **Ficha de producto común y productos acabados** (formato «Farruquito · Fichas de producto»). La ficha tiene fotos en cuadrícula, «Añadir a la cesta», nota de corte y modelo, garantías, desplegables y «También te puede gustar», con los colores de cada tienda. **Regla: todas las tiendas muestran los productos con el mismo esquema** (tarjeta y ficha comunes; Farruquito deja su tarjeta propia), vigilada por una prueba de arquitectura. La casilla «Producto acabado · venta directa» (panel e importador) pone esos artículos los primeros, y cada tienda abre con «Destacados». | #47 | 0033 |
| 13/12 | **Portada centrada en las tiendas oficiales**. Las tiendas van justo después de la entrada, que enseña las que están «Abiertas ahora». Cada tarjeta lleva prendas con precio, «desde…» y «Entrar en la tienda». Se añaden las secciones «Novedades» (lo último de todas las tiendas) y «Garantías de compra». En la rejilla ya solo hay tiendas de verdad, y la dirección se ve como `clavedealma.es/<clave>`. | #46 | — |
| 09/12 | Espacio del artista: en «Dónde te compran» la cifra (unidades e importe) ya no se parte en dos líneas. | #46 | — |
| 09/12 | **Espacio del artista** (`/artista`): panel propio y premium. Incluye «Mi portal», «Mis ventas» con provincias (sin datos de clientes), «Gira y conciertos» con «Comprar entradas» (las venden terceros), «Noticias y fotos», «Enlaces y QR», «Recursos para redes» y «Mi equipo» (community manager, sin ver dinero). Lo que publica el artista lo revisa el equipo en *Tiendas → Gira / Noticias de artistas* y sale en su tienda. | #45 | 0032 |

## Noviembre de 2026

| Fecha | Entrega | PR | ADR |
| --- | --- | --- | --- |
| 19/11 | **Recuperar el acceso, arreglo**: si las tablas se crearon sin los roles (`migrate` sin `--seed`), se crean al poner la contraseña, en vez de dar error. | #43 | 0031 |
| 19/11 | **Recuperar el acceso al panel**: con una clave de un solo uso en el `.env` (`RECUPERAR_ACCESO`), `/recuperar-acceso` pone una contraseña nueva sin línea de comandos. | #42 | 0031 |
| 12/11 | **Instalador web y servidor PHP + MariaDB (OVH)**: al abrir la web sin instalar sale `/instalar`, que comprueba el servidor, pide la base de datos (nombre, usuario y contraseña) y crea el administrador. Opción de crear la tienda de ejemplo Farruquito publicada (en el instalador o con un botón en *Estado del sistema*). Tareas programadas por cron o por dirección secreta, con aviso en *Estado del sistema*. GitHub genera el paquete ZIP listo para subir. | #41 | 0030 |
| 10/11 | **Farruquito publicada**: la tienda de ejemplo queda abierta por ahora al crearla en el servidor de pruebas (y se abre si ya existía oculta). | #40 | — |
| 10/11 | **Farruquito en el servidor de pruebas**: la tienda de ejemplo se puede crear en el servidor mientras la web está en pruebas (`SEO_INDEXING=false`); con la web lanzada se sigue negando. | #39 | — |
| 10/11 | **Icono del sitio**: la clave de sol de la marca en blanco sobre el rojo, en todos los tamaños (pestaña, iOS, Android y panel), con el script que los genera desde el logo. | #38 | — |
| 06/11 | **Minimedia y correo SMTP**: apartado *Minimedia* con la comisión del 6 % (sin IVA ni envío, menos lo devuelto), cierre mensual inmutable y resumen el día 1 a info@minimedia.es con PDF y CSV; *Ajustes → Correo* con el SMTP de toda la web (contraseña cifrada) y email de prueba. | #37 | 0029 |
| 06/11 | **Servidor OVH y seguridad**: instalación Docker revisada y probada de punta a punta (Traefik v3.6, HTTPS detrás del proxy, imagen limpia) con guía paso a paso; copias también fuera del servidor (Object Storage); avisos de errores por email; verificación en dos pasos obligatoria para el equipo del panel. | #36 | 0028 |
| 05/11 | **Ajustes → Pagos**, como en WooCommerce: estado del TPV de Redsys, URL de notificación para el banco, pasos para ponerlo en marcha (se marcan solos), datos del TPV con la clave cifrada y contraseña en cada cambio, comercio de pruebas con un botón, «Pasar a cobros reales» y últimos cobros. | #35 | 0027 |
| 05/11 | **Redsys como pasarela de pago**: «Métodos de pago» como en WooCommerce (Tarjeta de crédito o débito / Bizum), pago en la página segura de Redsys, aviso y vuelta firmados, devoluciones automáticas por su API y aviso de cobro doble. Stripe queda apagado. | #34 | 0026 |
| 05/11 | **Panel como WooCommerce, 2.ª parte**: en el pedido, «Notas del pedido» (privadas o para el cliente, que le llegan por email y las ve en su pedido) y «Acciones del pedido» (reenviar emails, ver como el cliente, PDF). Listado de productos con imagen, SKU, categorías y filtros por categoría y estado del inventario. | #33 | 0025 |
| 05/11 | **WooCommerce 4, cupones**: *Marketing → Cupones* (porcentaje o fijo, envío gratis, fechas, gasto mínimo, tienda, excluir rebajas, límites), «Aplicar cupón» en el carrito y «¿Tienes un cupón?» al finalizar. El descuento se reparte en las líneas: IVA, factura, comisión y devoluciones cuadran al céntimo. | #32 | 0024 |
| 05/11 | **Portal de artistas**: «Mis ventas» (ventas por producto y día, comisión estimada y comparación con el periodo anterior, sin datos de clientes) y «Avisos» al equipo con fotos o PDF, email y campana del panel. *Tiendas → Ventas por artista / Avisos de artistas* para el superadmin. Pestaña «Historial» en Desarrollo. | #31 | 0023 |
| 05/11 | **Inventario por producto, como WooCommerce**: pestaña «Inventario» (Hay existencias / Agotado, ¿Gestionar inventario?, cantidad, umbral), columna y acciones masivas en el listado. Se quita *Productos → Inventario* y el stock por talla. | #30 | 0022 |
| 05/11 | **WooCommerce 3, «Mi cuenta»**: cuenta opcional del cliente (Escritorio, Pedidos, Ver pedido, Facturas, Devoluciones, Direcciones, Detalles de la cuenta), «¿Crear una cuenta?» al comprar y *Comercio → Clientes*. | #29 | 0021 |
| 05/11 | **WooCommerce 2**: «Finalizar compra» en una sola página, con el pago de Stripe dentro, y «Pedido recibido». | #28 | — |
| 04/11 | **Panel como WooCommerce**: menú (Comercio, Productos, Análisis, Tiendas, Ajustes, Herramientas), estados del pedido con nombres de Woo y «Estado de la tienda» en el Escritorio. Arreglo de las pestañas que daban error 500. | #27 | — |
| 04/11 | **WooCommerce 1**: tienda con «Ordenar por» y paginación, ficha con cantidad, SKU, pestañas y relacionados, y carrito con «Actualizar carrito» y «Calcular envío». | #26 | — |
| 04/11 | **Textos legales** generados por tienda con los datos reales, por versiones y con revisión de la asesoría. | #25 | 0020 |
| 04/11 | **Veri*Factu desactivado** hasta que sea obligatorio; la huella encadenada se sigue guardando. | #24 | 0018 |
| 04/11 | **Desarrollo**: esta guía para Diego, el árbol del sistema y el registro de seguridad. | #23 | 0019 |
| 04/11 | **Fase 6a, facturación**: facturas simplificadas y rectificativas, series correlativas y Veri*Factu preparado. | #22 | 0018 |
| 04/11 | Barra lateral del panel con desplazamiento fino. | #21 | — |
| 04/11 | Pantalla de Fabricación sin barra horizontal. | #20 | — |
| 04/11 | **PDF**: informe de ventas, orden de fabricación, albarán y estado de envíos; página *Informes*. | #19 | 0017 |
| 04/11 | **Fase 5b, devoluciones**: solicitud del cliente, aprobación, recepción y reembolso. | #18 | 0016 |
| 04/11 | **Fase 5a, fabricación y envío**: pasos del pedido, seguimiento y cancelación con devolución del dinero. | #17 | 0015 |
| 04/11 | Botón «Ver tienda» en el panel. | #16 | — |
| 04/11 | **Fase 4, compra**: carrito único, pedidos, pago con Stripe o simulado y webhook. | #15 | 0014 |
| 04/11 | Dirección de cada tienda: `clavedealma.es/<tienda>`. | #14 | 0013 |
| 04/11 | **SEO e IA**: metaetiquetas, canónica, datos estructurados, sitemap, semáforo SEO y asistente de textos. | #13 | 0012 |
| 04/11 | **Copias de seguridad** programadas, con aviso y guía de restauración. | #12 | 0011 |
| 04/11 | Tiendas ocultas visibles para el equipo, en vista previa. | #11 | — |
| 04/11 | **Tienda activa** en el panel y **envíos** por zonas y peso. | #10 | 0010 |
| 04/11 | Matriz de Clave de Alma. | #9 | — |
| 04/11 | **Tienda pública**: diseño propio por tienda y pasarela común. | #8 | 0009 |
| 04/11 | **Ficha de artículo** por pestañas, guía de tallas y precio de referencia de 30 días. | #7 | 0008 |
| 04/11 | **Protocolo de artículos**: importador de hoja + fotos. | #6 | 0007 |
| 04/11 | Farruquito, primera tienda de prueba. | #5 | — |
| 03/11 | Prototipos de diseño. | #4 | — |
| 03/11 | **Fase 2**: módulos de tiendas, catálogo e inventario y sus pantallas. | #3 | 0006 |
| 03/11 | **Fase 1, cimientos**: Laravel + Filament, monolito modular, roles, entornos (Hostinger y Docker) y calidad (pruebas, Pint, Larastan, CI). | #1 | 0001–0005 |
