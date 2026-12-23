# ADR 0036 · Ficha que vende: foto grande, compra fija en el móvil y «Comprar el look»

- Estado: aceptado
- Fecha: 2026-12-23

## Contexto

En la revisión del frontend, la ficha tenía tres frenos: la primera foto salía al mismo tamaño que los detalles, en el móvil había que bajar más de una pantalla para encontrar el botón de compra, y no invitaba a llevarse más de una prenda.

## Decisión

1. **La primera foto, en grande** y las demás debajo, sin huecos. Cambia el punto 2 de la ficha del ADR 0033 (cuadrícula de 2 × 2). En el móvil siguen deslizándose.
2. **Botón de compra fijo en el móvil**, con el precio. Sale cuando el botón principal no está a la vista. Sin talla elegida, lleva a las tallas.
3. **«Comprar el look»** en todas las tiendas (`storefront/partials/look`): la prenda de la ficha y hasta dos más, cada una con su talla, a la cesta de una vez.
   - Las elige el sistema (`StoreCatalog::look`): misma colección, un tipo de prenda distinto cada una (camiseta y polo cuentan como el mismo), con foto y sin agotar. Van primero las del mismo diseño y las acabadas. Si no hay con qué combinar, no sale.
   - `POST /carrito/look` valida con el mismo cálculo que la cesta. **O entran todas o ninguna.** Cualquier prenda se puede quitar («Sin esta prenda»).
   - No hay precio de conjunto ni descuento: cada prenda, a su precio. Un descuento sería un cupón (ADR 0024).
   - «También te puede gustar» no repite las del look.

## Consecuencias

- El equipo no tiene que montar los looks; dependen de que las colecciones estén bien puestas.
- Si más adelante se quieren looks elegidos a mano, basta con cambiar de dónde salen las prendas.
