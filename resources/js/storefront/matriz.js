/*
 * Matriz de Clave de Alma: efectos comunes de la portada, «Cómo trabajamos» y The Club.
 * Sin productos ni carrito de ejemplo: las tiendas reales llegan del servidor.
 */
import './hover.js';
import './instalar.js';

(() => {
  const reduce = matchMedia('(prefers-reduced-motion: reduce)').matches;
  const fine = matchMedia('(pointer: fine)').matches;
  const $ = (s, c = document) => c.querySelector(s);
  const $$ = (s, c = document) => [...c.querySelectorAll(s)];

  /* Portada: las luces, el público y las pantallas (ADR 0039) */
  const escena = $('#concierto');
  if (escena) import('./concierto.js').then(m => m.concierto(escena));

  /* «Clava tu nombre» y las fotos de cerca (ADR 0041) */
  const mesa = $('[data-taller]');
  if (mesa) {
    $('form', mesa).addEventListener('submit', e => e.preventDefault()); // Intro antes de que cargue: no recarga
    import('./nombre/taller.js').then(m => { m.taller(mesa); $$('[data-decerca]').forEach(m.decerca); });
  }

  /* Palabras de los titulares */
  $$('.palabras').forEach(el => {
    let k = 0;
    const walk = node => {
      [...node.childNodes].forEach(n => {
        if (n.nodeType === 3) {
          const frag = document.createDocumentFragment();
          n.textContent.split(/(\s+)/).forEach(t => {
            if (!t) return;
            if (/^\s+$/.test(t)) { frag.append(t); return; }
            const s = document.createElement('span'); s.className = 'w'; s.style.setProperty('--i', k++); s.textContent = t; frag.append(s);
          });
          n.replaceWith(frag);
        } else if (n.nodeType === 1) walk(n);
      });
    };
    walk(el);
  });

  /* Revelado al entrar en pantalla: solo se oculta lo que está por debajo del pliegue */
  const toReveal = $$('.rv, .palabras');
  if ('IntersectionObserver' in window && !reduce) {
    const io = new IntersectionObserver(es => es.forEach(e => { if (e.isIntersecting) { e.target.classList.remove('pre'); io.unobserve(e.target); } }), { rootMargin: '0px 0px -8% 0px' });
    toReveal.forEach(el => { if (el.getBoundingClientRect().top > innerHeight * .92) { el.classList.add('pre'); io.observe(el); } });
    setTimeout(() => toReveal.forEach(el => el.classList.remove('pre')), 9000);
  }

  /* Cabecera, progreso */
  const cab = $('#cab'), prog = $('.progreso');
  let lastY = scrollY;
  const onScrollHeader = () => {
    const y = scrollY;
    cab.classList.toggle('is-solid', y > 40);
    cab.classList.toggle('is-hidden', y > 400 && y > lastY && !document.body.classList.contains('lock'));
    lastY = y;
    const max = document.documentElement.scrollHeight - innerHeight;
    prog.style.transform = `scaleX(${max > 0 ? y / max : 0})`;
  };

  /* Linterna que sigue al cursor */
  const lin = $('.linterna');
  let mx = innerWidth / 2, my = innerHeight / 3, lx = mx, ly = my;
  if (fine && !reduce) {
    addEventListener('pointermove', e => { mx = e.clientX; my = e.clientY; lin.style.opacity = 1; }, { passive: true });
    document.addEventListener('pointerleave', () => lin.style.opacity = 0);
  }

  /* Revelado con foco en la bailaora */
  const rev = $('#revelado');
  let rvTarget = { x: 50, y: 40 }, rvCur = { x: 50, y: 40 }, rvHover = false;
  rev?.addEventListener('pointermove', e => { const r = rev.getBoundingClientRect(); rvTarget = { x: (e.clientX - r.left) / r.width * 100, y: (e.clientY - r.top) / r.height * 100 }; rvHover = true; });
  rev?.addEventListener('pointerleave', () => rvHover = false);

  /* Tarjetas con inclinación 3D */
  if (fine && !reduce) $$('.tilt').forEach(c => {
    c.addEventListener('pointermove', e => {
      const r = c.getBoundingClientRect(), px = (e.clientX - r.left) / r.width, py = (e.clientY - r.top) / r.height;
      c.style.setProperty('--ry', `${(px - .5) * 8}deg`); c.style.setProperty('--rx', `${(.5 - py) * 8}deg`);
      c.style.setProperty('--gx', `${px * 100}%`); c.style.setProperty('--gy', `${py * 100}%`);
    });
    c.addEventListener('pointerleave', () => { c.style.setProperty('--rx', '0deg'); c.style.setProperty('--ry', '0deg'); });
  });

  /* Botones magnéticos */
  if (fine && !reduce) document.addEventListener('pointermove', e => {
    const b = e.target.closest && e.target.closest('.magnet');
    $$('.magnet').forEach(m => { if (m !== b) { m.style.setProperty('--mx', '0px'); m.style.setProperty('--my', '0px'); } });
    if (!b) return;
    const r = b.getBoundingClientRect();
    b.style.setProperty('--mx', `${(e.clientX - r.left - r.width / 2) * .28}px`);
    b.style.setProperty('--my', `${(e.clientY - r.top - r.height / 2) * .35}px`);
  }, { passive: true });

  /* Filtro de tiendas por estilo */
  $$('.chip').forEach(ch => ch.addEventListener('click', () => {
    $$('.chip').forEach(c => c.setAttribute('aria-pressed', String(c === ch)));
    const g = ch.dataset.g;
    $$('.tienda').forEach(t => t.classList.toggle('is-off', g !== 'todos' && !t.dataset.g.split(' ').includes(g) && t.dataset.g !== 'todos'));
  }));

  /* Proceso: la línea roja avanza con el scroll */
  const proceso = $('#proceso'), pasos = $$('.paso'), linea = $('.proceso__linea');
  const onProceso = () => {
    if (!proceso) return;
    const r = proceso.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (innerHeight * .75 - r.top) / (r.height + innerHeight * .25)));
    linea.style.setProperty('--p', p.toFixed(3));
    pasos.forEach((el, k) => el.classList.toggle('on', p >= (k + .5) / pasos.length - .08));
  };

  /* Club: el haz barre al hacer scroll */
  const club = $('#club'), clubHaz = $('#club-haz');
  const onClub = () => {
    if (!club) return;
    const r = club.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, 1 - (r.top + r.height * .3) / (innerHeight + r.height * .3)));
    clubHaz.style.setProperty('--crot', `${-28 + p * 26}deg`);
  };

  /* Cita final: las palabras se encienden con el scroll */
  const cita = $('#cita');
  if (cita) (() => {
    const out = [];
    cita.childNodes.forEach(n => {
      if (n.nodeType === 3) n.textContent.split(/\s+/).filter(Boolean).forEach(t => out.push(`<span class="w">${t}</span>`));
      else out.push(`<span class="w clave">${n.textContent}</span>`);
    });
    cita.innerHTML = out.join(' ');
  })();
  const citaW = cita ? $$('.w', cita) : [], finalImg = $('#final-img'), finalSec = $('#final');
  const onCita = () => {
    if (!cita) return;
    const r = finalSec.getBoundingClientRect();
    const p = Math.min(1, Math.max(0, (innerHeight * .8 - r.top) / (r.height * .7)));
    citaW.forEach((w, k) => w.classList.toggle('on', p > k / citaW.length));
    finalImg.style.setProperty('--fs', (1.15 - p * .12).toFixed(3));
  };
  if (reduce) citaW.forEach(w => w.classList.add('on'));

  /* Bucle de animación */
  const loop = (t) => {
    lx += (mx - lx) * .12; ly += (my - ly) * .12;
    lin.style.transform = `translate3d(${lx}px,${ly}px,0)`;
    if (!rvHover && !reduce) rvTarget = { x: 50 + Math.sin(t / 2400) * 22, y: 38 + Math.cos(t / 3100) * 18 };
    rvCur.x += (rvTarget.x - rvCur.x) * .08; rvCur.y += (rvTarget.y - rvCur.y) * .08;
    rev?.style.setProperty('--mx', `${rvCur.x}%`); rev?.style.setProperty('--my', `${rvCur.y}%`);
    requestAnimationFrame(loop);
  };
  const onScroll = () => { onScrollHeader(); onProceso(); onClub(); onCita(); };
  addEventListener('scroll', onScroll, { passive: true });
  addEventListener('resize', onScroll);
  onScroll();
  if (reduce) rev?.style.setProperty('--mx', '50%'); else requestAnimationFrame(loop);

  /* Menú móvil */
  const mm = $('#menu-movil'), mb = $('#menu-btn');
  const toggleMenu = (on) => { if (on) { mm.hidden = false; requestAnimationFrame(() => mm.classList.add('on')); } else { mm.classList.remove('on'); setTimeout(() => { if (!mm.classList.contains('on')) mm.hidden = true; }, 700); } mb.setAttribute('aria-expanded', String(on)); };
  mb.addEventListener('click', () => toggleMenu(mb.getAttribute('aria-expanded') !== 'true'));
  $$('a', mm).forEach(a => a.addEventListener('click', () => toggleMenu(false)));
})();
