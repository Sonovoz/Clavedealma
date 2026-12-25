<?php

namespace App\Platform\Development;

/**
 * Esquema conceptual del sistema: quién usa qué y cómo viajan los datos.
 * Se mantiene a mano junto a docs/desarrollo/README.md.
 */
final class SystemMap
{
    public const TREE = <<<'TXT'
Clave de Alma (vendedor único)
├── Público
│   ├── Matriz · portada concierto, tiendas y novedades ... MarketController · storefront/market · concierto.js
│   ├── Tiendas · clavedealma.es/<artista> ................. StorefrontController
│   │   ├── Diseño propio (ambiente y colores) ............ storefront/designs/<clave>
│   │   ├── Apertura: franja y productos al entrar ........ storefront/partials/opening
│   │   └── Pasarela, tarjeta y ficha comunes ............. StoreCatalog · storefront/partials
│   ├── Compra como WooCommerce (un carrito, un pago) ...... checkout/* · CartController · CheckoutController
│   │   ├── Carrito ........................................... Cart (CartStore, PriceCart)
│   │   ├── Finalizar compra: datos, envío y pago ............. Shipping (ShippingQuoter) · Payments (Redsys / simulado)
│   │   ├── Pedido recibido · seguimiento · devolución · facturas  Orders · Returns · Invoicing
│   │   └── Mi cuenta (opcional): pedidos, facturas, direcciones . Identity (RegisterCustomer) · CustomerOrders
│   ├── Escenario del artista: Próximas fechas · Noticias ... ArtistStage · /entradas/{id} (no vendemos entradas)
│   ├── Cómo trabajamos (/como-trabajamos) · The Club (/club)  BrandController · storefront/layouts/matriz
│   ├── App instalable (/app) · aviso sin conexión ....... site.webmanifest · artista.webmanifest · sw.js
│   ├── Clava tu nombre (/clava-tu-nombre), para redes ... BrandController · js/storefront/nombre
│   ├── Fotos a la medida de la pantalla ................... Photo · PhotoController · fotos:miniaturas
│   ├── Buscador (/buscar) y ayuda (/ayuda) ............... ProductSearch · HelpController
│   └── SEO: metaetiquetas, JSON-LD, sitemap.xml, robots.txt  SeoBuilder · SitemapController · RobotsFile
│
├── Panel /admin (Filament, por roles)
│   ├── Escritorio .... Estado de la tienda (ventas del mes, procesando…) ......... superadmin
│   ├── Comercio ...... Pedidos · Clientes · Devoluciones · Facturas ................ superadmin
│   │   └── Fabricación (sin datos del cliente) .................................. superadmin + fabricante
│   ├── Productos ..... Todos los productos · Categorías · Prendas base (tienda activa)  superadmin + gestor
│   ├── Análisis ...... Informes ...................................................... superadmin
│   ├── Marketing ..... Cupones ....................................................... superadmin
│   ├── Tiendas ....... Artistas · Tiendas · Ventas por artista · Avisos · Gira y Noticias de artistas (revisión)  superadmin
│   ├── Minimedia ..... Comisión Minimedia (6 %, cierre y email del día 1) ........... superadmin
│   ├── Ajustes ....... Datos de facturación · Pagos (Redsys) · Correo (SMTP) · Zonas de envío · Transportistas · Textos legales
│   └── Herramientas .. Usuarios · Copias · Registro de seguridad · Estado del sistema · Desarrollo
│
├── Espacio del artista /artista (Filament, oscuro y con su marca; ADR 0032) ... artista + community manager
│   ├── Mi portal ..... tienda en directo, QR, cifras, próximas fechas, en revisión
│   ├── Mi tienda ..... Mis ventas (+ provincias, sin clientes; no el CM) · Enlaces y QR
│   ├── Mi escenario .. Gira y conciertos · Noticias y fotos (pasan por revisión)
│   ├── Mi comunidad .. Recursos para redes (textos, hashtags, UTM, fotos, ZIP)
│   └── Mi cuenta ..... Mi equipo (community manager) · Avisos
│
├── Negocio (app/Modules, solo se hablan por Contracts y eventos)
│   ├── Identity ..... usuarios, roles y cuentas de cliente
│   ├── Stores ....... artistas, tiendas, avisos, gira y noticias ─ StoreDirectory · ArtistNoticeSent
│   ├── Catalog ...... prendas, productos, variantes, precios ─ VariantLookup · VariantCreated
│   ├── Inventory .... inventario por producto ─────────── StockAvailability · StockShortage
│   ├── Shipping ..... zonas, baremo, transportistas ───── ShippingQuoter · CarrierDirectory
│   ├── Cart ......... cesta calculada en el servidor ──── PricedCart
│   ├── Promotions ... cupones y reparto del descuento ─── Coupons · CouponResult
│   ├── Orders ....... pedido inmutable y sus pasos ────── OrderLookup · OrderPaid · OrderShipped · PaidOrderCancelled
│   ├── Payments ..... cobros, avisos y devoluciones ───── PaymentGateway · Refunds · PaymentSucceeded · RefundIssued
│   ├── Returns ...... devoluciones de piezas ──────────── ReturnReceived
│   └── Invoicing .... facturas y Veri*Factu ───────────── VerifactuSender
│
├── Plataforma (app/Platform, transversal)
│   ├── IA (TextGenerator) · PDF (PdfRenderer) · Documentos · Importador de catálogo
│   ├── Copias de seguridad (programadas, también fuera del servidor) · Ajustes · Estado del sistema
│   ├── Avisos de errores por email (Monitoring\ErrorAlerts) · Correo SMTP (Mail\SmtpSettings)
│   ├── Minimedia: comisión mensual y cierres (Minimedia\MinimediaCommission)
│   ├── Registro de seguridad (accesos, dos pasos y acciones sensibles) · Recuperar acceso (/recuperar-acceso)
│   └── Instalador web /instalar (Install\RunInstall) · cron por URL secreta (/cron/<token>)
│
└── Servicios externos (siempre por contrato y driver)
    ├── Redsys ............ PaymentGateway (tarjeta y Bizum; Stripe, apagado)
    ├── IA (OpenAI o compatible) ... TextGenerator
    ├── AEAT Veri*Factu ... VerifactuSender (pendiente del certificado)
    ├── Correo (SMTP) ..... Laravel Mail, datos en Ajustes → Correo
    └── Almacenamiento .... disco local; copias también en Object Storage de OVH (S3)

Flujo de una venta
  Añadir → Cesta (PriceCart) → PlaceOrder (pendiente) → StartPayment → Redsys
    → HandleGatewayEvent → PaymentSucceeded → MarkOrderPaid → OrderPaid
        ├── Inventory: RecordSale (descuenta inventario / StockShortage)
        ├── Orders: emails al cliente y al equipo
        └── Invoicing: factura simplificada + registro Veri*Factu
  → Fabricación → Listo → Enviado (OrderShipped: email) → Entregado
  → (Devolución o cancelación) → Refunds → RefundIssued → factura rectificativa
TXT;
}
