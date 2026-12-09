# ADR 0032 · Espacio del artista (/artista)

- Estado: aceptado
- Fecha: 2026-12-09

## Contexto

Los artistas tenían «Mis ventas» y «Avisos» dentro del panel de gestión (ADR 0023). Queremos que tengan una sensación premium, de que **pilotan su portal**:

- ver cómo van sus ventas (sin datos de clientes);
- publicar su gira (con el enlace de venta de entradas: **Clave de Alma no vende entradas**) y sus noticias y fotos;
- tener a mano los enlaces y códigos QR de su tienda;
- dar recursos a su community manager.

Más adelante entrará la IA (OpenAI, por `TextGenerator`).

## Decisión

**Un panel propio**, `App\Providers\Filament\ArtistPanelProvider`:

- Dirección: `clavedealma.es/artista`, con su propio acceso (`/artista/login`).
- Aspecto: oscuro y dorado, con el nombre del artista.
- Verificación en dos pasos: recomendada, no obligatoria.
- `RedirectArtistsToTheirSpace` lleva allí al artista y a su equipo si entran en `/admin`. «Ventas por artista» queda en `/admin` solo para el superadmin.

Pantallas:

| Pantalla | Qué hace | Quién |
| --- | --- | --- |
| **Mi portal** (`Cockpit`) | Saludo, tienda en directo con su QR, cifras de 30 días, próximas fechas, lo que está en revisión y accesos directos. | Todos |
| **Mis ventas** (`MySales`) | Lo de ADR 0023 más **«Dónde te compran»**, por provincia. | Artista |
| **Enlaces y QR** | Tienda, colecciones y artículos, con «Copiar», QR SVG (imprenta) y PNG (redes). | Todos |
| **Gira y conciertos** | Sus fechas con el enlace de venta de entradas. | Todos |
| **Noticias y fotos** | Lo que cuenta a sus fans. | Todos |
| **Recursos para redes** | Textos para copiar, hashtags, un enlace con UTM por red, fotos y precio de cada artículo, y un ZIP con todas las fotos. | Todos |
| **Avisos** | El mismo recurso de ADR 0023. | Todos |
| **Mi equipo** | Da o quita acceso a su community manager. | Artista |

**«Dónde te compran»** (`SalesRegions`):

- La provincia sale de las dos primeras cifras del código postal; fuera de España, el país.
- Solo se suman cifras.
- Una zona con menos de 3 unidades se suma en «Otras zonas», para que nadie sea reconocible.

**Los QR** (`QrCodeController`) van en una dirección firmada y solo para enlaces de la web.

**Community manager** (rol `community_manager` y tabla `artist_members`):

- Lo crea el artista en «Mi equipo»: nombre, email y contraseña de 12 caracteres o más.
- Entra en `/artista`.
- **No ve dinero**: ni ventas ni comisiones (`ArtistScope::seesMoney`).
- Al quitarlo se le retira el rol.
- Todo queda en el registro de seguridad.

**Revisión antes de publicar**:

- Gira, noticias y fotos entran como «Pendiente de revisión» (`ContentReview`).
- Cada cambio del artista vuelve a revisión.
- El equipo las revisa en *Tiendas → Gira de artistas / Noticias de artistas*, con un contador de pendientes y la campana. Puede «Aprobar», «Pedir cambios» (con una nota obligatoria) u «Ocultar».
- Lo hace `App\Platform\Artists\ArtistContent`, que avisa por la campana y lo anota en el registro de seguridad.
- El superadmin puede mirar el espacio de cualquier artista («Ver como…»), pero no publica en su nombre.

**En la tienda** (`storefront/partials/stage`, `App\Storefront\ArtistStage`):

- Muestra «Próximas fechas» y «Noticias», solo con lo aprobado.
- «Comprar entradas» va a `/entradas/{id}`:
  - cuenta el clic sin saber quién lo hace;
  - redirige a la web de venta;
  - solo funciona si el concierto está publicado, por venir, a la venta y con un enlace `https`.
- Cada fecha se marca para Google como `MusicEvent` (`SeoBuilder::store`). Su oferta apunta a quien vende las entradas.
- Las condiciones y el aviso legal dicen que las entradas las venden terceros.

## Consecuencias

- Hay un rol más. La migración `create_missing_roles` lo crea en el servidor solo con «Migrate».
- Las fotos van al disco público (`artistas/noticias`). Necesita `storage:link`, como las de los productos. Al borrar la noticia, se borran sus fotos.
- Se reservan `entradas` y `artista` como claves de tienda. `robots.txt` excluye `/entradas/` y `/artista`.
- Fuera de esta fase:
  - **Fase 2**: QR con atribución por concierto, página «link en bio», kit de prensa, lanzamientos y cupones para fans.
  - **Fase 3**: asistente con IA (OpenAI por `TextGenerator`), que solo propone textos que revisa una persona y sin datos de clientes.
