# ADR 0035 · Camisetas y polos, lo primero que se ve

- Estado: aceptado
- Fecha: 2026-12-23
- La forma de la portada (puntos 1 y 3) la cambia el [ADR 0039](0039-portada-concierto-y-fotos-con-persona.md); la prioridad de camisetas y polos sigue igual.

## Contexto

Lo que se vende son, sobre todo, camisetas y polos de los artistas, y la dirección quiere que sea lo primero que entre por los ojos. Hasta ahora:

- la portada empezaba con un telón (casi 2 segundos), un titular grande y dos botones; las prendas salían después de 3 segundos, en miniatura y sin distinguir camisetas de gorras o tote bags;
- en la tienda, la franja del artista y dos filas de filtros dejaban las fotos en la parte baja de la pantalla.

## Decisión

1. **La portada abre con cuatro prendas en grande**, a todo el ancho y con nombre y precio (en el móvil, de dos en dos). Sin telón ni retardos: esa entrada queda solo para cuando no hay ninguna pieza con foto a la venta.
   - **El foco y el nombre de Clave de Alma se mantienen** (petición de dirección): el foco se enciende sobre el logo, en la misma pantalla y a la vez que las prendas. Es solo luz: no las tapa, no las retrasa y apenas toca las fotos, para no cambiar el color de las prendas.
2. **Camisetas y polos primero** (`StoreCatalog::LEAD_TYPES`):
   - en la primera pantalla de la portada, delante de cualquier otra prenda;
   - en cada tienda, por delante dentro de los acabados y dentro del resto. La regla «los acabados van siempre primero» (ADR 0033) se mantiene;
   - en el filtro de prendas, los primeros.
3. **El lema es el titular**: «Somos el marketplace de los artistas actuales», bajo el nombre y dentro de la luz. **La línea de apoyo solo anuncia lo que existe**: «Camisetas oficiales…», «Camisetas y polos oficiales…» o «Polos oficiales…» según el catálogo a la venta.
4. **La apertura de tienda (ADR 0034) se acorta**: franja más baja y los dos filtros en una sola línea. `/<clave>?prenda=<tipo>` abre la tienda filtrada; lo usa el botón de la portada.

El tipo de prenda es la primera palabra de la prenda base, como en el filtro. Un polo se reconoce si su prenda base empieza por «Polo».

## Consecuencias

- Las fotos de los artículos pasan a ser la portada de la web: importa que la `01` sea con persona (protocolo de carga).
- «El arte no se fabrica» deja de abrir la portada; la idea sigue en el manifiesto.
- Cambiar qué prendas van por delante es cambiar una constante.
