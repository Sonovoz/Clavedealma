/*
 * «Clava tu nombre» (ADR 0041): escribe un nombre, elige pies o manos y llévate el vídeo.
 * Todo ocurre en el aparato de quien lo usa: ni el nombre ni el vídeo salen de él.
 */
import { creaClavos, esCuero, W, H } from './clavos.js';
import { creaCuerdas } from './cuerdas.js';
import { limpia } from './letras.js';

const MUESTRA = 'ALMA';
const imagen = (src) => new Promise((ok, mal) => { const i = new Image(); i.onload = () => ok(i); i.onerror = mal; i.src = src; });

export async function taller(raiz) {
  const $ = (s) => raiz.querySelector(s);
  const lienzo = $('canvas'), ctx = lienzo.getContext('2d'), campo = $('#nombre'), estado = $('[data-estado]');
  const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const [suela, clavo, pizarra, logo] = await Promise.all([...['suela', 'clavo', 'pizarra', 'logo'].map((k) => imagen(raiz.dataset[k])), document.fonts?.load('900 200px Cartel', MUESTRA)]);

  /*
   * Cierre: el logo, tal cual es el archivo, y la invitación. Va por encima de y = 1540: más
   * abajo, Instagram y TikTok ponen sus botones y el texto de la publicación.
   */
  const firma = (c) => {
    c.imageSmoothingQuality = 'high';
    c.drawImage(logo, 540 - 235, 1278, 470, (470 * 243) / 614);
    c.textAlign = 'center'; c.fillStyle = '#fff'; c.font = '700 36px Archivo, Arial, sans-serif';
    c.fillText('¿Y el tuyo?  clavedealma.es', 540, 1522);
  };
  const escenas = { pies: creaClavos({ suela, clavo, firma }), manos: creaCuerdas({ pizarra, firma }) };

  let modo = 'pies', nombre = '', mios = [], guion = { dura: 1, golpes: [] }, t0 = 0, t = 0, marcha = 0, visible = false, grabando = false, hecho = null;
  const texto = () => nombre.trim() || MUESTRA;

  const pinta = (c, cuando) => { c.setTransform(c.canvas.width / W, 0, 0, c.canvas.width / W, 0, 0); c.imageSmoothingQuality = 'high'; escenas[modo].pinta(c, cuando); };
  const cuadro = (ahora) => {
    marcha = 0;
    t = (ahora - t0) / 1000;
    pinta(ctx, t);
    // Las cuerdas siguen temblando un rato; la suela se queda como está.
    if (visible && t < guion.dura + (modo === 'manos' ? 9 : 0)) marcha = requestAnimationFrame(cuadro);
  };
  const sigue = () => { if (!marcha && visible) marcha = requestAnimationFrame(cuadro); };
  const empieza = (entero = false) => {
    guion = escenas[modo].prepara(texto(), mios);
    raiz.dataset.modo = modo;
    lienzo.setAttribute('aria-label', modo === 'pies' ? `${texto()}, escrito con clavos en la suela de un zapato flamenco` : `${texto()}, dibujado por las cuerdas de una guitarra al vibrar`);
    t0 = performance.now() - (entero || (quieto && !grabando) ? guion.dura * 1000 : 0);
    if (entero || (quieto && !grabando)) pinta(ctx, guion.dura); else sigue();
  };
  const cambia = () => { hecho = null; $('[data-video]').textContent = 'Guardar vídeo'; estado.textContent = ''; };

  /* Nombre y modo; en la dirección van detrás de «#», que el navegador no manda al servidor */
  const enlace = () => `${location.origin}${location.pathname}#${new URLSearchParams({ n: nombre.trim(), con: modo })}`;
  let espera = 0;
  campo.addEventListener('input', () => {
    const limpio = limpia(campo.value);
    if (campo.value.toLocaleUpperCase('es') !== limpio) campo.value = limpio;
    if (limpio === nombre) return;
    nombre = limpio; mios = []; cambia(); botones();
    clearTimeout(espera); espera = setTimeout(empieza, 380);
  });
  raiz.querySelectorAll('[name=con]').forEach((r) => r.addEventListener('change', () => { modo = r.value; mios = []; cambia(); botones(); empieza(); }));
  $('form').addEventListener('submit', (e) => { e.preventDefault(); campo.blur(); clearTimeout(espera); empieza(); lienzo.scrollIntoView({ block: 'center', behavior: quieto ? 'auto' : 'smooth' }); });
  $('[data-otra]').addEventListener('click', () => empieza());
  $('[data-quita]').addEventListener('click', () => { mios = []; cambia(); botones(); empieza(true); });
  const botones = () => { $('[data-quita]').hidden = !mios.length; };

  /* Tocar el lienzo: en la suela clavas tú; en las cuerdas, suenan bajo el dedo */
  const donde = (e) => { const r = lienzo.getBoundingClientRect(); return { x: ((e.clientX - r.left) / r.width) * W, y: ((e.clientY - r.top) / r.height) * H }; };
  lienzo.addEventListener('click', (e) => {
    const p = donde(e);
    if (modo !== 'pies' || grabando || t < guion.dura - 2.4 || mios.length >= 60 || !esCuero(p.x, p.y)) return;
    mios.push(p); cambia(); botones();
    guion = escenas.pies.prepara(texto(), mios);
    const suyo = guion.golpes.at(-1);
    escenas.pies.pinta(ctx, 0);
    navigator.vibrate?.(14);
    // Solo se ve caer el último: el resto ya estaba clavado
    t0 = performance.now() - (suyo - 0.09) * 1000;
    sigue();
  });
  let antes = null;
  lienzo.addEventListener('pointermove', (e) => {
    if (modo !== 'manos' || grabando) return;
    const c = escenas.manos.cuerda(donde(e).x), de = antes ?? c;
    for (let i = Math.min(c, de); i <= Math.max(c, de); i++) if (i !== antes) escenas.manos.toca(i, t);
    if (c !== antes) { if (e.pointerType !== 'mouse') navigator.vibrate?.(4); if (t > guion.dura) t0 = performance.now() - guion.dura * 1000; sigue(); }
    antes = c;
  });
  lienzo.addEventListener('pointerleave', () => { antes = null; });

  /* Llevárselo */
  const archivo = (blob, ext) => new File([blob], `${texto().toLocaleLowerCase('es').replace(/[^\p{L}\d]+/gu, '-')}-clave-de-alma.${ext}`, { type: blob.type });
  const entrega = async (f) => {
    if (matchMedia('(pointer: coarse)').matches && navigator.canShare?.({ files: [f] })) {
      try { await navigator.share({ files: [f] }); return; } catch (err) { if (err.name === 'AbortError') return; }
    }
    const a = Object.assign(document.createElement('a'), { href: URL.createObjectURL(f), download: f.name });
    a.click(); setTimeout(() => URL.revokeObjectURL(a.href), 30000);
  };

  $('[data-foto]').addEventListener('click', () => {
    const c = Object.assign(document.createElement('canvas'), { width: W, height: H });
    pinta(c.getContext('2d'), guion.dura);
    pinta(ctx, t);
    c.toBlob((b) => entrega(archivo(b, 'jpg')), 'image/jpeg', 0.93);
  });

  const tipo = window.MediaRecorder && lienzo.captureStream && ['video/mp4;codecs=avc1.640028', 'video/mp4;codecs=avc1.42E01F', 'video/mp4', 'video/webm;codecs=vp9', 'video/webm'].find((m) => MediaRecorder.isTypeSupported(m));
  const video = $('[data-video]');
  video.hidden = !tipo;
  video.addEventListener('click', async () => {
    if (grabando) return;
    if (hecho) { entrega(hecho); return; }
    grabando = true; raiz.classList.add('grabando');
    const trozos = [], grabadora = new MediaRecorder(lienzo.captureStream(30), { mimeType: tipo, videoBitsPerSecond: 9e6 });
    grabadora.ondataavailable = (e) => e.data.size && trozos.push(e.data);
    const fin = new Promise((ok) => { grabadora.onstop = ok; });
    empieza();
    grabadora.start();
    const cuenta = setInterval(() => { video.textContent = `Grabando… ${Math.min(99, Math.round((t / guion.dura) * 100))} %`; }, 120);
    await new Promise((ok) => setTimeout(ok, guion.dura * 1000 + 80));
    grabadora.stop(); await fin; clearInterval(cuenta);
    grabando = false; raiz.classList.remove('grabando');
    const mp4 = tipo.startsWith('video/mp4');
    hecho = archivo(new Blob(trozos, { type: mp4 ? 'video/mp4' : 'video/webm' }), mp4 ? 'mp4' : 'webm');
    // Compartir exige un toque nuevo: por eso el vídeo queda listo en el mismo botón.
    const movil = matchMedia('(pointer: coarse)').matches && navigator.canShare?.({ files: [hecho] });
    video.textContent = movil ? 'Compartir vídeo' : 'Descargar otra vez';
    estado.textContent = movil ? 'Vídeo listo. Tócalo para mandarlo a tus historias.' : 'Vídeo descargado.';
    if (!movil) entrega(hecho);
  });

  $('[data-enlace]').addEventListener('click', async () => {
    const datos = { title: 'Clave de Alma', text: `He clavado tu nombre, ${texto()}.`, url: enlace() };
    if (matchMedia('(pointer: coarse)').matches && navigator.share) { try { await navigator.share(datos); } catch { /* lo ha cerrado */ } return; }
    try { await navigator.clipboard.writeText(datos.url); estado.textContent = 'Enlace copiado. Quien lo abra verá su nombre.'; } catch { estado.textContent = datos.url; }
  });

  /* Alguien te lo manda: el nombre llega en el enlace */
  const lee = () => {
    const h = new URLSearchParams(location.hash.slice(1)), n = limpia(h.get('n') ?? '').trim();
    if (['pies', 'manos'].includes(h.get('con'))) modo = h.get('con');
    raiz.querySelector(`[name=con][value=${modo}]`).checked = true;
    if (n) { nombre = n; campo.value = n; $('[data-lema]').hidden = true; $('[data-recibido]').hidden = false; }
  };
  // Lo que se haya escrito o elegido mientras cargaba la página también cuenta
  modo = $('[name=con]:checked').value;
  nombre = campo.value = limpia(campo.value);
  lee();
  addEventListener('hashchange', () => { lee(); mios = []; cambia(); botones(); empieza(); });

  let vista = false;
  new IntersectionObserver(([e]) => {
    visible = e.isIntersecting;
    if (visible && !vista) { vista = true; empieza(); raiz.classList.add('listo'); } else if (visible) sigue();
  }, { threshold: 0.15 }).observe(lienzo);
}

/* Fotos de cerca: cada botón acerca la foto a un detalle */
export function decerca(raiz) {
  const img = raiz.querySelector('img');
  raiz.querySelectorAll('[data-x]').forEach((b) => b.addEventListener('click', () => {
    raiz.querySelectorAll('[data-x]').forEach((o) => o.setAttribute('aria-pressed', String(o === b)));
    img.style.transformOrigin = `${b.dataset.x}% ${b.dataset.y}%`;
    img.style.transform = `scale(${b.dataset.z})`;
  }));
}
