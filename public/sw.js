/*
 * Clave de Alma instalada como app (ADR 0040).
 * Solo hace una cosa: si no hay conexión, enseña una página propia en vez del error del navegador.
 * Nunca guarda páginas, precios, carrito ni datos de nadie: todo viene siempre del servidor.
 * Si cambias sin-conexion.html o el logo, sube el número de CAJA.
 */
const CAJA = 'cda-sin-conexion-1';
const PAGINA = '/sin-conexion.html';
const LOGO = '/_diseno/matriz/logo.png';

self.addEventListener('install', (e) => {
  e.waitUntil(caches.open(CAJA).then((c) => c.addAll([PAGINA, LOGO].map((u) => new Request(u, { cache: 'reload' })))));
  self.skipWaiting();
});

self.addEventListener('activate', (e) => {
  e.waitUntil((async () => {
    for (const nombre of await caches.keys()) if (nombre.startsWith('cda-') && nombre !== CAJA) await caches.delete(nombre);
    await self.registration.navigationPreload?.enable(); // así no retrasa la carga de ninguna página
    await self.clients.claim();
  })());
});

self.addEventListener('fetch', (e) => {
  if (e.request.method !== 'GET') return;
  const pagina = e.request.mode === 'navigate';
  if (!pagina && new URL(e.request.url).pathname !== LOGO) return;
  e.respondWith((async () => {
    try {
      return (await e.preloadResponse) || (await fetch(e.request));
    } catch {
      return (await caches.match(pagina ? PAGINA : LOGO)) || Response.error();
    }
  })());
});
