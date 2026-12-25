/*
 * «Con las manos»: una púa rasguea las cuerdas y, al vibrar, dibujan el nombre (ADR 0041).
 * Cada cuerda se ensancha donde pasa una letra. Medidas de 1080 × 1920; ctx ya llega escalado.
 */
import { lineas } from './letras.js';

const W = 1080, H = 1920, N = 78, S = W / N, PASO = 8, ARRIBA = 250, ABAJO = 1098, M = (ABAJO - ARRIBA) / PASO;
const LETRA = '900 200px Cartel, "Arial Narrow", Impact, sans-serif';
const suave = (t) => { const v = Math.min(Math.max(t, 0), 1); return v * v * (3 - 2 * v); };

export function creaCuerdas({ pizarra, firma }) {
  let fondo = null;
  /** Pizarra y dos púas que asoman por abajo, donde las redes ponen sus botones. */
  const mesa = (c) => {
    if (fondo?.width === c.canvas.width) return fondo;
    fondo = Object.assign(document.createElement('canvas'), { width: c.canvas.width, height: c.canvas.height });
    const f = fondo.getContext('2d');
    f.scale(fondo.width / W, fondo.width / W);
    f.drawImage(pizarra, 0, 0, W, H);
    dibujaPua(f, { x: 392, y: 1868, giro: 0.5, z: 1.22, morada: true });
    dibujaPua(f, { x: 640, y: 1935, giro: -0.42, z: 1.35 });
    return fondo;
  };
  let mapa = [], toques = [];
  const IDA = 0.05, DURA = 1.9, VUELTA = IDA + DURA + 0.35, REMATE = VUELTA + 0.34;

  /** Dónde está la púa. Baja por las cuerdas de izquierda a derecha, vuelve deprisa y se queda en medio. */
  const pua = (t) => {
    if (t < VUELTA) { const x = -90 + 1260 * ((t - IDA) / DURA); return { x: Math.min(x, 1170), giro: -0.16 }; }
    const v = 1 - (1 - Math.min((t - VUELTA) / 0.5, 1)) ** 3;
    return { x: 1170 - 630 * v, giro: 0.22 * (1 - v) };
  };

  return {
    prepara(texto) {
      const c = document.createElement('canvas').getContext('2d', { willReadFrequently: true });
      c.canvas.width = W; c.canvas.height = H;
      c.font = LETRA;
      const alto = 146; // altura de las mayúsculas a 200 px
      const { k, filas } = lineas(texto, (f) => c.measureText(f).width, { w: 930, h: 700, k: 3.7 }, (n) => n * alto + (n - 1) * 42);
      const total = (filas.length * alto + (filas.length - 1) * 42) * k;
      c.fillStyle = '#fff'; c.textAlign = 'center';
      c.setTransform(k, 0, 0, k, W / 2, 660 - total / 2);
      filas.forEach((f, i) => c.fillText(f, 0, alto + i * (alto + 42)));
      const px = c.getImageData(0, 0, W, H).data;
      mapa = Array.from({ length: N }, (_, i) => {
        const x = Math.round((i + 0.5) * S), fila = [];
        for (let m = 0; m <= M; m++) {
          let v = 0;
          for (let dx = -4; dx <= 4; dx += 4) for (let dy = -3; dy <= 3; dy += 3) v += px[((ARRIBA + m * PASO + dy) * W + x + dx) * 4 + 3];
          fila.push(v / 2295);
        }
        return fila;
      });
      toques = Array(N).fill(-9);
      return { dura: REMATE + 2.9, golpes: Array.from({ length: N }, (_, i) => IDA + DURA * ((i + 0.5) * S + 90) / 1260) };
    },

    toca(i, t) { if (i >= 0 && i < N) toques[i] = t; },
    cuerda: (x) => Math.floor(x / S),

    pinta(ctx, t) {
      ctx.drawImage(mesa(ctx), 0, 0, W, H);
      const p = pua(t);
      const luz = ctx.createRadialGradient(p.x, 900, 40, p.x, 900, 620);
      luz.addColorStop(0, `rgba(150,92,255,${0.26 * (1 - suave((t - REMATE) / 0.6)) + 0.07})`); luz.addColorStop(1, 'rgba(90,30,200,0)');
      ctx.globalCompositeOperation = 'lighter'; ctx.fillStyle = luz; ctx.fillRect(0, 0, W, H); ctx.globalCompositeOperation = 'source-over';

      const acero = ctx.createLinearGradient(0, 0, W, 900);
      acero.addColorStop(0, '#fff6ea'); acero.addColorStop(0.55, '#ffffff'); acero.addColorStop(1, '#dcc6ff');
      const quieto = ctx.createLinearGradient(0, 0, 0, 1330);
      quieto.addColorStop(0, 'rgba(222,212,232,.50)'); quieto.addColorStop(0.72, 'rgba(222,212,232,.40)'); quieto.addColorStop(1, 'rgba(222,212,232,0)');

      const lleno = new Path2D(), filo = new Path2D(), hilo = new Path2D(), sombra = new Path2D();
      for (let i = 0; i < N; i++) {
        const x = (i + 0.5) * S, ida = t - (IDA + DURA * (x + 90) / 1260), vuelta = t - (VUELTA + (0.5 * (1170 - x)) / 1260), mano = t - toques[i];
        const letra = ida < 0 ? 0 : (0.90 + 0.26 * Math.exp(-ida * 2.6) * Math.cos(ida * 30)) * Math.min(ida / 0.05, 1) + 0.035 * Math.sin(t * 7 + i * 0.7);
        let onda = 0;
        for (const [d, f] of [[ida, 0.42], [vuelta, 0.5], [mano, 0.95]]) if (d >= 0 && d < 3) onda += f * Math.exp(-d * 3.4) * Math.cos(d * 60);
        sombra.moveTo(x + 5, 0); sombra.lineTo(x + 5, 1250);
        hilo.moveTo(x, 0); hilo.lineTo(x, ARRIBA);
        if (letra <= 0 && Math.abs(onda) < 0.01) { hilo.lineTo(x, 1330); continue; }
        const der = [];
        for (let m = 0; m <= M; m++) {
          const y = ARRIBA + m * PASO, arco = Math.sin((Math.PI * y) / 1330);
          const centro = x + onda * arco * S * 0.55, a = mapa[i][m] * letra * S * 0.47;
          hilo.lineTo(centro, y);
          der.push(centro, a, y);
        }
        hilo.lineTo(x, 1330);
        // Solo se rellena donde hay letra
        for (let j = 0, dentro = -1; j <= der.length; j += 3) {
          const hay = j < der.length && der[j + 1] > 0.35;
          if (hay && dentro < 0) dentro = j;
          if (!hay && dentro >= 0) {
            lleno.moveTo(der[dentro], der[dentro + 2] - 3); filo.moveTo(der[dentro], der[dentro + 2] - 3);
            for (let q = dentro; q < j; q += 3) { lleno.lineTo(der[q] + der[q + 1], der[q + 2]); filo.lineTo(der[q] + der[q + 1], der[q + 2]); }
            filo.moveTo(der[dentro], der[dentro + 2] - 3);
            for (let q = dentro; q < j; q += 3) filo.lineTo(der[q] - der[q + 1], der[q + 2]);
            for (let q = j - 3; q >= dentro; q -= 3) lleno.lineTo(der[q] - der[q + 1], der[q + 2]);
            dentro = -1;
          }
        }
      }
      ctx.lineJoin = 'round';
      ctx.strokeStyle = 'rgba(0,0,0,.5)'; ctx.lineWidth = 3; ctx.stroke(sombra);
      ctx.strokeStyle = quieto; ctx.lineWidth = 1.9; ctx.stroke(hilo);
      ctx.fillStyle = acero; ctx.globalAlpha = 0.88; ctx.fill(lleno); ctx.globalAlpha = 1;
      ctx.strokeStyle = acero; ctx.lineWidth = 1.7; ctx.stroke(filo);
      // Las cuerdas recién tocadas brillan
      const cerca = ctx.createLinearGradient(p.x - 330, 0, p.x + 20, 0), v = t < VUELTA ? 0.75 : 0.9 * Math.exp(-7 * (t - REMATE) ** 2), queda = t < REMATE ? 0 : 0.22;
      cerca.addColorStop(0, 'rgba(190,140,255,0)'); cerca.addColorStop(0.9, `rgba(216,186,255,${v})`); cerca.addColorStop(1, 'rgba(190,140,255,0)');
      ctx.save(); ctx.globalCompositeOperation = 'lighter'; ctx.shadowColor = '#9a5cff'; ctx.shadowBlur = 26 * (ctx.canvas.width / W);
      ctx.fillStyle = cerca; ctx.fill(lleno);
      if (queda) { ctx.fillStyle = `rgba(200,170,255,${queda})`; ctx.fill(lleno); }
      ctx.restore();
      dibujaPua(ctx, p);
      if (t >= REMATE) firma(ctx);
    },
  };
}

function dibujaPua(ctx, { x, y = 1262, giro, z = 0.86, morada = false }) {
  ctx.save();
  ctx.translate(x, y); ctx.scale(z, z); ctx.rotate(giro);
  const f = new Path2D('M0 0 C-16 0 -30 -18 -44 -44 C-74 -98 -106 -150 -106 -196 C-106 -238 -58 -252 0 -252 C58 -252 106 -238 106 -196 C106 -150 74 -98 44 -44 C30 -18 16 0 0 0 Z');
  ctx.shadowColor = 'rgba(0,0,0,.85)'; ctx.shadowBlur = 46 * (ctx.canvas.width / W); ctx.shadowOffsetX = 16 * (ctx.canvas.width / W); ctx.shadowOffsetY = 26 * (ctx.canvas.width / W);
  const g = ctx.createLinearGradient(-90, -250, 70, 0);
  (morada ? ['#5b2b4d', '#391a31', '#1a0b17'] : ['#4a474d', '#2a282c', '#131214']).forEach((tono, i) => g.addColorStop([0, 0.35, 1][i], tono));
  ctx.fillStyle = g; ctx.fill(f);
  ctx.shadowColor = 'transparent';
  ctx.clip(f);
  const v = ctx.createLinearGradient(-106, 0, 106, -60);
  v.addColorStop(0, 'rgba(255,255,255,.34)'); v.addColorStop(0.3, 'rgba(255,255,255,.04)'); v.addColorStop(0.62, 'rgba(150,70,255,.12)'); v.addColorStop(1, 'rgba(170,90,255,1)');
  ctx.strokeStyle = v; ctx.lineWidth = 11; ctx.stroke(f);
  ctx.restore();
}
