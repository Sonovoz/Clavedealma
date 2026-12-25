/*
 * Clave de Alma como app instalable (ADR 0040), en todas las páginas públicas.
 * Los enlaces [data-instalar] llevan a /app, con los pasos de cada aparato; donde el navegador
 * lo permite (Android, Chrome y Edge), abren directamente su ventana de instalar.
 */
const raiz = document.documentElement;
let ventana = null;

if ('serviceWorker' in navigator) addEventListener('load', () => navigator.serviceWorker.register('/sw.js').catch(() => {}));

addEventListener('beforeinstallprompt', (e) => {
  e.preventDefault(); // sin la barra del navegador encima de las prendas: se ofrece en nuestros enlaces
  ventana = e;
  raiz.classList.add('app-lista');
});
addEventListener('appinstalled', () => { ventana = null; raiz.classList.remove('app-lista'); raiz.classList.add('app-puesta'); });

document.addEventListener('click', async (e) => {
  const enlace = e.target.closest('[data-instalar]');
  if (!enlace || !ventana) return;
  e.preventDefault();
  const pide = ventana;
  ventana = null; // el navegador solo deja usarla una vez
  raiz.classList.remove('app-lista');
  pide.prompt();
  await pide.userChoice;
});

/* Página /app: primero, los pasos de este aparato */
const pasos = document.querySelector('[data-pasos]');
if (pasos) {
  const ua = navigator.userAgent;
  const iphone = /iPhone|iPad|iPod/.test(ua) || (/Macintosh/.test(ua) && navigator.maxTouchPoints > 1);
  const aparato = iphone ? 'iphone' : /Android/.test(ua) ? 'android' : 'ordenador';
  pasos.querySelector(`[data-aparato="${aparato}"]`)?.setAttribute('data-mio', '');
  if (matchMedia('(display-mode: standalone)').matches || navigator.standalone) raiz.classList.add('app-puesta');
  // Desde dentro de Instagram, TikTok o Facebook no se puede instalar nada.
  if (/Instagram|FBAN|FBAV|TikTok|musical_ly|Bytedance/i.test(ua)) document.querySelector('[data-dentro-de-otra]').hidden = false;
}
