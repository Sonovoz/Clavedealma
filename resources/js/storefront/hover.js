/*
 * Segunda foto de las prendas: solo se ve al pasar el ratón, así que solo se descarga donde
 * hay ratón. En el móvil nunca se pide (ADR 0038).
 */
if (matchMedia('(hover: hover)').matches) {
  const load = () => document.querySelectorAll('img[data-src]').forEach(img => {
    img.loading = 'lazy';
    img.src = img.dataset.src;
    img.removeAttribute('data-src');
  });
  if (document.readyState === 'complete') load(); else addEventListener('load', load);
}
