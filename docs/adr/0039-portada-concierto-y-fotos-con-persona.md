# ADR 0039 · La portada es un concierto, y las fotos con persona van primero

- Estado: aceptado
- Fecha: 2026-12-25
- Cambia: la forma de la portada de los ADR 0035 y 0037. Sus reglas (camisetas y polos primero, el lema, portada corta) siguen en pie.

## Contexto

Dirección pide que entrar en la web se sienta como un concierto: las luces, el humo y la emoción con «Clave de Alma». Y fija tres condiciones:

- **sin modelos 3D**, que siempre dan problemas;
- **el logo, respetado al 100 %**;
- **los artículos se enseñan primero con las fotos de los modelos (con personas)**.

Hasta ahora, que la primera foto fuera con persona era una norma del protocolo de carga: nada la recordaba si alguien cambiaba el orden, ni impedía que una prenda sin esa foto abriera la portada.

## Decisión

### 1. Las fotos con persona, siempre delante

- Cada foto dice si sale una persona (`product_images.with_person`; en el panel, «Sale una persona»).
- `Product::images()` las devuelve siempre primero. Como todo pinta la primera foto, la regla vale de una vez para la tarjeta, la ficha, la portada, el carrito y lo que se comparte.
- Un artículo sin foto con persona se sigue vendiendo, pero va **detrás** de los que sí la tienen (dentro de los acabados y de cada tipo de prenda) y no sale en las pantallas de la portada mientras haya otros para llenarlas.
- El importador marca la foto `01` (norma del protocolo), salvo `no` en la columna `foto_persona`. El listado del panel tiene el filtro «Falta la foto con persona».

### 2. La portada es el escenario

- **Siete pantallas** (`MarketController::SHOWCASE`) con prendas reales: primero las que tienen foto con persona; después, camisetas y polos (ADR 0035), y los acabados (ADR 0033). Con varias tiendas, los artistas se turnan.
- Todo lo que vende **viene hecho del servidor y se ve desde el primer momento**: foto, artista, nombre, precio, rebaja y enlace. Sin telón, sin esperas y sin nada que tape las fotos.
- Encima se mueve la luz: focos, humo y rayos detrás del logo, más el público a los pies. Es un solo plano pintado por la tarjeta gráfica (`luces.js`) y dos dibujos (`publico.js`); ninguna librería ni modelo 3D.
- Los focos laten a compás de bulería y cambian de color con cada prenda. La portada **no tiene sonido**: hubo un botón «Con sonido» (palmas y público) y dirección lo retiró por el momento; está en el historial de Git (`directo.js`, #61).

- Los rayos de detrás del logo se difuminan en dos pasadas sobre una imagen pequeña, **sin muestreo al azar**: la primera versión lo usaba y dejaba un punteado que parpadeaba alrededor del logo.

### 3. El logo, tal cual

Se usa el archivo original (`resources/designs/matriz/logo.png`) sin filtros, sin deformar, sin transparencias y nunca más grande que el original. La luz pasa por detrás. En el pie también deja de salir difuminado. Lo comprueba una prueba.

### 4. Una sola letra

Archivo variable (un archivo de 90 KB) sustituye a Bebas Neue y a los cuatro grosores sueltos de Archivo (57 KB en la portada). Los titulares son la misma letra en negra y estrecha.

## Si algo falla

| Caso | Qué se ve |
| --- | --- |
| Sin JavaScript, o la tarjeta gráfica no puede | Las mismas prendas, con un haz de luz fijo |
| Quien pide menos movimiento en su aparato | Las luces quietas; las prendas no pasan solas |
| Aparato lento | Las luces se pintan con menos detalle |
| Portada fuera de la vista o pestaña oculta | Todo parado |
| Ninguna prenda con foto a la venta | El logo, el lema y «Entrar en las tiendas» |

## Consecuencias

- La primera foto de cada prenda pasa a ser «el cartel»: una foto floja se nota más que antes.
- En el móvil, la portada baja más fotos que antes (tres pantallas grandes en vez de cuatro pequeñas). La foto principal aparece en 1,8 s con una conexión móvil lenta simulada; el límite recomendado es 2,5 s.
- Solo existe el logo a 614 × 243. Para verlo más grande hace falta el original en vectorial.
