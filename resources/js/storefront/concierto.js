/*
 * Portada «concierto» (ADR 0039). Las prendas, sus precios y sus enlaces vienen hechos del
 * servidor y se ven desde el primer momento; aquí solo se mueven las pantallas y la luz.
 */
import { luces } from './luces.js';
import { publico } from './publico.js';
import { ACENTOS, PULSO, directo } from './directo.js';

// Colores de los focos: cambian con cada pantalla.
const FOCOS = [['#ff2412', '#ff9a1f'], ['#c43bff', '#2f8bff'], ['#ff5a14', '#ff2ea6'], ['#5a6bff', '#19c8ff'], ['#ffb11f', '#1f58ff'], ['#ff1f2e', '#4f7dff'], ['#ffb35a', '#ff6a2a']];
const CADA = 6500; // milisegundos que está cada prenda en el centro

const quieto = matchMedia('(prefers-reduced-motion: reduce)').matches;
const estrecho = matchMedia('(max-width: 820px)');

export function concierto(escena) {
  const $ = (s) => escena.querySelector(s);
  const pantallas = [...escena.querySelectorAll('.pantalla')], total = pantallas.length;
  const logo = $('.concierto__logo'), lienzo = $('.concierto__humo'), comprar = $('.concierto__quiero');
  let foco = null, actual = 0, aMano = false, encima = false, cambio = performance.now();

  /* ── Pantallas ── */
  const elige = (n) => {
    actual = (n + total) % total;
    cambio = performance.now();
    pantallas.forEach((p, k) => {
      let o = (k - actual + total) % total;
      if (o > total / 2) o -= total;
      p.style.setProperty('--o', o);
      p.style.setProperty('--a', Math.abs(o));
      p.toggleAttribute('data-centro', o === 0);
      p.toggleAttribute('data-lejos', Math.abs(o) > 1);
      if (Math.abs(o) <= (estrecho.matches ? 1 : 2)) p.querySelector('img').loading = 'eager'; // la siguiente, ya descargada
    });
    const { url, precio, nombre } = pantallas[actual].dataset;
    comprar.href = url;
    comprar.textContent = `La quiero · ${precio}`;
    comprar.setAttribute('aria-label', `La quiero · ${precio} · ${nombre}`);
    const [a, b] = FOCOS[actual % FOCOS.length];
    escena.style.setProperty('--foco-a', a);
    escena.style.setProperty('--foco-b', b);
    foco?.color(a, b);
    if (quieto) pintaQuieto();
  };
  const mueve = (n) => { aMano = true; elige(n); };

  if (total > 1) {
    const lista = $('.pantallas');
    let desde = null, recorrido = 0;
    lista.addEventListener('pointerdown', (e) => { desde = e.clientX; recorrido = 0; });
    addEventListener('pointermove', (e) => { if (desde !== null) recorrido = e.clientX - desde; }, { passive: true });
    const suelta = () => {
      if (desde !== null && Math.abs(recorrido) > 40) mueve(actual + (recorrido < 0 ? 1 : -1));
      desde = null;
    };
    addEventListener('pointerup', suelta);
    addEventListener('pointercancel', suelta);
    lista.addEventListener('dragstart', (e) => e.preventDefault());
    // La del centro lleva a su ficha; una de los lados pasa primero al centro.
    lista.addEventListener('click', (e) => {
      const n = pantallas.indexOf(e.target.closest('.pantalla'));
      if (n < 0 || e.metaKey || e.ctrlKey || e.shiftKey) return;
      if (Math.abs(recorrido) > 8) e.preventDefault();
      else if (n !== actual) { e.preventDefault(); mueve(n); }
    });
    lista.addEventListener('focusin', (e) => {
      const n = pantallas.indexOf(e.target.closest('.pantalla'));
      if (n >= 0 && n !== actual && e.target.matches(':focus-visible')) mueve(n);
    });
    lista.addEventListener('pointerenter', (e) => { encima = e.pointerType === 'mouse'; });
    lista.addEventListener('pointerleave', () => { encima = false; cambio = performance.now(); });
    escena.querySelectorAll('[data-paso]').forEach((b) => {
      b.hidden = false;
      b.addEventListener('click', () => mueve(actual + Number(b.dataset.paso)));
    });
  }

  /* ── Luces ── */
  try { foco = luces(lienzo); } catch { foco = null; }
  lienzo.addEventListener('webglcontextlost', () => { foco = null; escena.classList.remove('con-luces'); });
  let calidad = 1, centro = [.5, .8];
  const mide = () => {
    const E = escena.getBoundingClientRect(), l = logo.getBoundingClientRect();
    if (foco) {
      const x = l.left - E.left, y = l.top - E.top;
      foco.medida(E.width, E.height, Math.min(1.25, 900 / E.width) * calidad);
      foco.figura(E.width, E.height, (c) => c.drawImage(logo, x, y, l.width, l.height));
      centro = [(x + l.width / 2) / E.width, 1 - (y + l.height / 2) / E.height];
      foco.centro = [...centro];
    }
    const m = estrecho.matches;
    publico($('.concierto__publico--lejos'), { talla: m ? 17 : 25, cuantos: Math.round(E.width / (m ? 30 : 48)), color: '#160f1c', luz: ['#7fb4ff', '#ff7ac0'], semilla: 11, base: m ? .36 : .52 });
    publico($('.concierto__publico--cerca'), { talla: m ? 27 : 40, cuantos: Math.round(E.width / (m ? 49 : 76)), color: '#040405', luz: ['#ffb46b', '#ff5f8f'], semilla: 29, base: .7 });
    if (quieto) pintaQuieto();
  };
  const pintaQuieto = () => foco?.pinta(12, 9, { on: 1, abre: 1, pulso: .3 });

  // La intensidad sube en los acentos de la bulería (menos de 3 destellos por segundo).
  const compas = (t) => {
    const b = t / PULSO, i = Math.floor(b);
    let v = 0;
    for (let k = 0; k < 4; k++) v = Math.max(v, ACENTOS[(i - k + 1200) % 12] * Math.exp(-(b % 1 + k) * 1.15));
    return v;
  };

  let raton = [.5, .5], pulso = 0, antes = 0, empieza = 0, pide = 0, lentos = 0, cuadros = 0;
  const pinta = (ahora) => {
    const t = ahora / 1000, dt = Math.min(.05, t - antes);
    antes = t; empieza ||= t;
    if (foco) {
      const T = t - empieza, sigue = Math.min(1, dt * 3);
      const meta = [centro[0] + Math.sin(t * .5) * .09 + (raton[0] - .5) * .16, centro[1] + Math.sin(t * .37) * .035 + (raton[1] - .5) * .05];
      foco.centro = foco.centro.map((v, i) => v + (meta[i] - v) * sigue);
      foco.pinta(t, dt, { on: Math.min(1, .3 + T), abre: Math.min(1, .15 + T * .8), pulso: pulso += (compas(t) - pulso) * Math.min(1, dt * 12) }); // sube suave, sin fogonazo
      // Si el aparato no llega a unos 30 cuadros por segundo, se pinta con menos detalle.
      if (++cuadros > 40 && dt > .034 && calidad > .5) { if (++lentos > 45) { lentos = 0; calidad *= .7; mide(); } } else if (lentos > 0) lentos -= .5;
    }
    if (total > 1 && !aMano && !encima && ahora - cambio > CADA) elige(actual + 1);
    pide = requestAnimationFrame(pinta);
  };

  let visible = true;
  const ritmo = () => {
    cancelAnimationFrame(pide); pide = 0;
    if (quieto || !visible || document.hidden) return;
    antes = performance.now() / 1000; cambio = performance.now();
    pide = requestAnimationFrame(pinta);
  };

  /* ── Sonido ── */
  const boton = $('.concierto__sonido');
  let apaga = null;
  const sonido = (si) => {
    if (si === Boolean(apaga)) return;
    if (si) apaga = directo(); else { apaga(); apaga = null; }
    boton.textContent = si ? 'Quitar sonido' : 'Con sonido';
  };
  if (window.AudioContext || window.webkitAudioContext) {
    boton.hidden = false;
    boton.addEventListener('click', () => sonido(!apaga));
  }

  /* ── Arranque ── */
  const listo = () => {
    mide();
    if (total) elige(0);
    if (foco) { foco.color(...FOCOS[0], true); escena.classList.add('con-luces'); }
    if (quieto) pintaQuieto();
    new IntersectionObserver(([e]) => { visible = e.isIntersecting; if (!visible) sonido(false); ritmo(); }).observe(escena);
    document.addEventListener('visibilitychange', () => { if (document.hidden) sonido(false); ritmo(); });
    addEventListener('pointermove', (e) => { if (e.pointerType === 'mouse') raton = [e.clientX / innerWidth, 1 - e.clientY / innerHeight]; }, { passive: true });
    let espera = 0, ancho = innerWidth;
    addEventListener('resize', () => {
      if (estrecho.matches && innerWidth === ancho) return; // en el móvil, la barra del navegador que sube y baja
      ancho = innerWidth;
      clearTimeout(espera); espera = setTimeout(() => { mide(); if (total) elige(actual); }, 140);
    });
  };
  logo.decode().then(listo, listo);
}
