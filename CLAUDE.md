# Clave de Alma · guía para agentes y desarrolladores

Marketplace de ropa de artistas. **Clave de Alma es el vendedor único**: cada artista tiene una tienda interna en `clavedealma.es/<artista>`, pero el cliente compra, paga (Redsys, el TPV del banco: tarjeta y Bizum; ADR 0026) y recibe la factura de Clave de Alma. Los artistas cobran una comisión mensual mediante autofacturación (Veri*Factu).

Documento de bases y arquitectura completa: ver `docs/README.md`. Cómo está hecho cada parte (también en el panel, *Desarrollo*): `docs/desarrollo/README.md`; mantenlo al día al añadir módulos o flujos. **Cada entrega añade su línea en `docs/desarrollo/historial.md`** (pestaña *Historial* de Desarrollo) y, si cambia la estructura, el árbol `App\Platform\Development\SystemMap`.

## Reglas de arquitectura (obligatorias)

- **Monolito modular.** El negocio vive en `app/Modules/<Módulo>/` con subcarpetas `Domain/`, `Application/`, `Infrastructure/`, `Contracts/`, `Database/`.
- Un módulo **no** usa clases internas de otro: solo su `Contracts/` o sus eventos (`Contracts/Events`, ADR 0006). Lo comprueba `tests/Architecture`.
- Cada modelo que aparece en el panel tiene una política con **todas** sus acciones declaradas (`strictAuthorization`).
- `Domain/` no depende de Laravel HTTP, Filament ni proveedores externos.
- La interfaz (`app/Http`, `app/Filament`, `resources/views`) es la capa externa: no contiene reglas de negocio.
- Servicios externos (Redsys, correo, transporte, Veri*Factu) siempre detrás de un contrato propio con driver.
- **Dinero en céntimos enteros** (`int`, `App\Support\Money`) y porcentajes en puntos básicos (`2500` = 25 %), nunca `float` (ADR 0005).
- Los artículos reales entran por la ficha del panel (o, para cargas grandes, por el importador interno `catalogo:importar` del protocolo de `docs/protocolo`), con las mismas reglas (`PublicationCheck`, `ConfigureStock`); nunca a mano en el código ni en seeders con datos inventados.
- En el panel el catálogo se trabaja siempre dentro de la **tienda activa** (`ActiveStore`, `ScopedToActiveStore`): productos, colecciones y prendas base son de una tienda (ADR 0010).
- Inventario por producto (ADR 0022): se fabrica bajo pedido; cada producto tiene «Hay existencias / Agotado» y, si se quiere, una cantidad para todas sus tallas. No hay stock por variante.
- Envíos: Clave de Alma elige el transportista de cada destino; el cliente paga según el baremo por peso (`Shipping\Application\QuoteShipping`). Las tarifas se configuran en el panel, nunca en el código.
- Cada tienda = diseño propio (`storefront/designs/<clave>`) + pasarela común (`storefront/partials`, `App\Storefront\StoreCatalog`). Un diseño nunca calcula precios, rebajas ni disponibilidad (ADR 0009, `docs/tiendas`).
- Dirección de cada tienda: `clavedealma.es/<clave>` (ADR 0013); el subdominio y `/tienda/<clave>` solo redirigen. Toda ruta pública de un tramo (`/carrito`…) reserva su palabra en `Subdomain::RESERVED`.
- Compra (ADR 0014, `docs/compra`): una cesta y un pago para todas las tiendas. Precios, envío e IVA siempre en el servidor (`Cart\Application\PriceCart`); el pago solo por `Payments\Contracts\PaymentGateway` y se da por bueno cuando lo confirma la pasarela. `PAYMENT_DRIVER=fake` nunca en producción. El stock se descuenta al pagar.
- «Mi cuenta» (ADR 0021): cuenta de cliente opcional, de Clave de Alma (no de cada tienda), con las pantallas y nombres de WooCommerce. Un cliente solo ve sus pedidos (`CustomerOrders`); los de invitado, solo con el email confirmado.
- Cupones (ADR 0024): solo por `Promotions\Contracts\Coupons`, recalculados en el servidor; el descuento se reparte en las líneas del pedido (`discount_cents`), así IVA, factura, comisión y devoluciones salen de lo cobrado.
- Minimedia (ADR 0029): cobra un porcentaje (6 %) de las ventas de todas las tiendas, sin IVA ni envío y menos lo devuelto en el mes, por `App\Platform\Minimedia\MinimediaCommission`; cada mes se cierra (inmutable) y se le envía el día 1. Todo el correo sale por SMTP (*Ajustes → Correo*, `SmtpSettings`).
- Espacio del artista (ADR 0032): el artista y su community manager usan `/artista` (`ArtistPanelProvider`), nunca `/admin`. Solo cifras sumadas, sin datos de clientes (provincias con `SalesRegions`); el community manager no ve dinero (`ArtistScope::seesMoney`). Gira, noticias y fotos pasan por revisión del equipo (`ArtistContent`) antes de salir en la tienda. Clave de Alma no vende entradas: «Comprar entradas» solo enlaza (`/entradas/{id}`).
- Servidor (ADR 0030, `docs/instalacion-servidor.md`): OVH con PHP 8.3 + MariaDB 10.11 + Redis detrás de Nginx Proxy Manager. Se instala con el instalador web `/instalar` (datos de la base de datos en el navegador, nunca en GitHub) y el ZIP de la acción «Paquete para el servidor». Las tareas programadas, por cron o `/cron/<CRON_TOKEN>`.
- Facturación (ADR 0018, `docs/facturacion.md`): las facturas las emite solo `Invoicing` (al cobrar y al devolver dinero), con numeración correlativa y registro Veri*Factu encadenado; el envío a la AEAT va por `Invoicing\Contracts\VerifactuSender`. Ningún dato fiscal en el código: se rellenan en el panel.
- Seguridad (ADR 0019 y 0028): toda acción sensible nueva del panel se anota con `App\Platform\Security\SecurityLog::record()`; nunca contraseñas, tokens ni datos de tarjeta. El equipo entra al panel con verificación en dos pasos; los errores avisan por email (`ErrorAlerts`) sin datos de clientes.
- Textos legales (ADR 0020): se generan con `App\Platform\Legal\LegalGenerator` a partir de datos reales del sistema (plantillas `resources/views/legal/*`), por versiones inmutables y con revisión de la asesoría. Si cambias una regla que aparece en ellos (devoluciones, envíos, cookies), actualiza la plantilla.
- SEO: toda página pública pasa por `App\Storefront\Seo\SeoBuilder` (título, canónica, JSON-LD) y las reglas de `docs/seo/README.md`; un diseño nunca escribe sus propias metaetiquetas. Fuera de producción no se indexa nada.
- IA: siempre por el contrato `App\Platform\Ai\TextGenerator` (driver en `config/ai.php`); solo propone textos que revisa una persona y nunca recibe datos de clientes.
- Esquema de producto (ADR 0033): todas las tiendas muestran los productos igual, sea cual sea el ambiente del artista: una sola tarjeta (`storefront/partials/card`) y una sola ficha (`storefront/partials/product`, formato «Fichas de producto»). El diseño solo pone colores y letras; nunca tiene tarjeta ni ficha propias ni pinta precios (`tests/Architecture/StoreDesignsTest`). Los productos marcados «Producto acabado» (`products.finished`) van siempre primero.
- Apertura de tienda (ADR 0034): toda tienda abre con `storefront/partials/opening`: una franja corta del artista (`band`, solo ambiente) y, de inmediato, la pasarela con todas las piezas. Las secciones del diseño van después.
- Camisetas y polos, lo primero (ADR 0035): abren la portada en grande, sin telón ni animaciones que los tapen, y van por delante en cada tienda (dentro de los acabados y dentro del resto). `StoreCatalog::LEAD_TYPES`; lo que anuncia la portada solo nombra prendas que existen en el catálogo.
- Fotos con persona, siempre primero (ADR 0039): `product_images.with_person` y `Product::images()`; un artículo sin foto con persona va detrás y no abre la portada. La portada es un concierto (`resources/js/storefront/concierto.js`): sin modelos 3D, las prendas las pinta el servidor y el logo es el archivo original, sin filtros ni deformaciones.
- Fotos del catálogo (ADR 0038): en la web se pintan siempre con `App\Storefront\Photo::attributes()` (copias a la medida de la pantalla); la segunda foto, en `data-src`.
- App instalable (ADR 0040): la misma web se instala desde el navegador (`/app`, `data-instalar`); el espacio del artista es otra app (`artista.webmanifest`). `public/sw.js` solo guarda la página sin conexión y el logo: nunca páginas, precios, carrito ni datos.
- «Clava tu nombre» (ADR 0041): pieza para redes en `/clava-tu-nombre`. Se hace entera en el aparato del visitante: el nombre nunca llega al servidor. El logo, siempre entero.
- El precio tachado de las rebajas lo calcula el sistema con el historial de precios (30 días, ADR 0008): nunca se guarda un «precio anterior» escrito a mano.
- Pedidos, apuntes contables, movimientos de stock y facturas son inmutables: se corrigen con un registro nuevo.
- El mismo código corre en Hostinger (drivers `database`) y en Docker/OVH (Redis, Meilisearch, S3). No uses nada que solo exista en un entorno sin su alternativa.

## Comandos

```bash
composer install && npm install
cp .env.example .env && php artisan key:generate
php artisan migrate --seed        # crea roles y el superadmin de SUPERADMIN_*
php artisan db:seed --class=DemoSeeder   # datos ficticios para ver el panel
php artisan db:seed --class=FarruquitoSeeder   # primera tienda de prueba (precios de ejemplo)
php artisan catalogo:importar hoja.xlsx --fotos=fotos.zip [--aplicar]   # alta de artículos (docs/protocolo)
composer test                     # pruebas (Pest)
composer lint                     # Pint + Larastan
php artisan copias:crear          # copia de seguridad ahora (se programa en el panel; docs/copias-de-seguridad.md)
bash scripts/build-zip.sh         # ZIP para Hostinger
```

## Convenciones

- Código, clases y tablas en inglés; textos de interfaz, documentación y commits en español.
- Toda decisión técnica relevante se anota en `docs/adr/`.
- Cada cambio entra por rama y pull request; CI debe pasar en verde.
