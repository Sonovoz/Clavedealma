/*
 * «Con los pies»: el nombre se clava en la suela, letra a letra, a golpe de tacón (ADR 0041).
 * Todas las medidas son las del vídeo a 1080 × 1920; ctx ya llega escalado.
 */
import { clavos } from './letras.js';

export const W = 1080, H = 1920;
const CAJA = { x: 532, y: 772, w: 716, h: 560, k: 1.75 };
const azar = (n) => { const s = Math.sin(n * 127.1) * 43758.5453; return s - Math.floor(s); };
const suave = (t) => { const v = Math.min(Math.max(t, 0), 1); return v * v * (3 - 2 * v); };

/** ¿Ese punto es cuero? El mismo contorno de scripts/generar-suela.py, con un margen. */
export const esCuero = (x, y) => {
  if (y < 170 || y > 1130) return false;
  const t = Math.min((y - 128) / 632, 1), medio = 446 * Math.sqrt(1 - (1 - t) ** 2.3) - 40, a = suave((y - 760) / 960);
  return x > 540 - medio + 110 * a && x < 540 + medio - 235 * a;
};

export function creaClavos({ suela, clavo, firma }) {
  let puntos = [], golpes = [], fin = 0, remate = 0, tam = 60;
  let puesto = null, hechos = 0, ultimo = 0;

  return {
    prepara(texto, extra = []) {
      const n = clavos(texto, CAJA);
      tam = n.clavo / 0.6;
      const hueco = Math.min(Math.max(2.8 / Math.max(n.letras, 1), 0.25), 0.55);
      const porLetra = Array.from({ length: n.letras }, (_, l) => n.puntos.filter((p) => p.letra === l));
      puntos = [];
      golpes = [];
      porLetra.forEach((ps, l) => ps.forEach((p, i) => {
        const ultima = i === ps.length - 1, t = 0.1 + l * hueco + ((i + 1) / ps.length) * hueco * 0.8;
        puntos.push({ ...p, t, tam, ultima });
        if (ultima) golpes.push({ t, x: p.x, y: p.y, f: 0.45 });
      }));
      fin = 0.1 + n.letras * hueco;
      extra.forEach((p, i) => puntos.push({ ...p, t: fin + 0.1 + i * 0.05, tam: 62 }));
      fin += extra.length ? 0.15 + extra.length * 0.05 : 0;
      remate = fin + 0.44;
      golpes.push({ t: fin + 0.24, x: 540, y: 800, f: 0.8 }, { t: remate, x: 540, y: 800, f: 1.2 });
      puesto = null;
      return { dura: remate + 2.6, golpes: puntos.map((p) => p.t) };
    },

    pinta(ctx, t) {
      const e = ctx.canvas.width / W;
      if (!puesto || t < ultimo || puesto.width !== ctx.canvas.width) {
        puesto = Object.assign(document.createElement('canvas'), { width: ctx.canvas.width, height: ctx.canvas.height });
        const c = puesto.getContext('2d');
        c.imageSmoothingQuality = 'high';
        c.scale(e, e);
        c.drawImage(suela, 0, 0, W, H);
        hechos = 0;
      }
      ultimo = t;
      const fijo = puesto.getContext('2d');
      const pon = (c, p, s, a = 1) => { c.globalAlpha = a; c.drawImage(clavo, p.x - s / 2, p.y - s / 2, s, s); c.globalAlpha = 1; };
      while (hechos < puntos.length && puntos[hechos].t <= t) { pon(fijo, puntos[hechos], puntos[hechos].tam); hechos++; }

      // El golpe mueve la cámara
      let mx = 0, my = 0, fogonazo = 0, foco = { x: 540, y: 850 }, peso = 0;
      for (const g of golpes) {
        const d = t - g.t;
        if (d < 0) break;
        const r = Math.exp(-d * 13) * g.f;
        mx += Math.sin(d * 95 + g.x) * 7 * r; my += Math.cos(d * 80) * 13 * r;
        fogonazo = Math.max(fogonazo, Math.exp(-d * 7) * g.f);
      }
      for (const p of puntos) { if (p.t > t + 0.05) break; const v = Math.exp((p.t - t) * 5); foco.x += p.x * v; foco.y += p.y * v; peso += v; }
      foco = { x: foco.x / (1 + peso), y: foco.y / (1 + peso) };

      ctx.save();
      ctx.translate(W / 2 + mx, H / 2 + my); ctx.scale(1.012, 1.012); ctx.translate(-W / 2, -H / 2);
      ctx.drawImage(puesto, 0, 0, W, H);
      // Los que están cayendo ahora mismo, y el polvo de los que acaban de entrar
      for (let i = hechos; i < puntos.length && puntos[i].t - t < 0.09; i++) { const q = 1 - (puntos[i].t - t) / 0.09; pon(ctx, puntos[i], puntos[i].tam * (1 + 1.9 * (1 - q) ** 2), q); }
      for (let i = hechos - 1; i >= 0 && t - puntos[i].t < 0.45; i--) {
        const p = puntos[i], d = (t - p.t) / 0.45, r = p.tam * 0.34;
        if (p.ultima) {
          ctx.strokeStyle = `rgba(255,236,214,${0.7 * (1 - d) ** 3})`; ctx.lineWidth = 5 * (1 - d) + 0.4;
          ctx.beginPath(); ctx.arc(p.x, p.y, r + p.tam * 2.4 * (1 - (1 - d) ** 3), 0, 7); ctx.stroke();
        }
        ctx.fillStyle = `rgba(226,170,116,${0.85 * (1 - d) ** 2})`;
        for (let k = 0; k < 4; k++) {
          const a = azar(i * 7 + k) * 6.283, l = r + p.tam * (0.5 + azar(i * 3 + k)) * (1 - (1 - d) ** 2);
          ctx.beginPath(); ctx.arc(p.x + Math.cos(a) * l, p.y + Math.sin(a) * l + 34 * d * d, 2.6 * (1 - d) + 0.6, 0, 7); ctx.fill();
        }
      }
      // La luz sigue al martillo y, al final, se abre
      const abre = suave((t - remate) / 0.35), sombra = 1 - abre;
      if (sombra > 0.01) {
        const g = ctx.createRadialGradient(foco.x, foco.y, 60, foco.x, foco.y, 900);
        const s = (v) => Math.round(255 - (255 - v) * sombra);
        g.addColorStop(0, '#fff'); g.addColorStop(0.35, `rgb(${s(176)},${s(164)},${s(178)})`); g.addColorStop(1, `rgb(${s(34)},${s(26)},${s(48)})`);
        ctx.globalCompositeOperation = 'multiply'; ctx.fillStyle = g; ctx.fillRect(-20, -20, W + 40, H + 40);
      }
      if (fogonazo > 0.02) {
        const g = ctx.createRadialGradient(540, 760, 0, 540, 760, 900);
        g.addColorStop(0, `rgba(255,214,170,${0.20 * fogonazo})`); g.addColorStop(1, 'rgba(110,40,220,0)');
        ctx.globalCompositeOperation = 'lighter'; ctx.fillStyle = g; ctx.fillRect(0, 0, W, 1500);
      }
      // Un brillo recorre los clavos
      const b = (t - remate - 0.35) / 1.1;
      if (b > 0 && b < 1) {
        ctx.globalCompositeOperation = 'lighter';
        for (const p of puntos) {
          const d = Math.abs(p.x + p.y * 0.35 - (b * 1900 - 250)) / 130;
          if (d >= 1) continue;
          const f = (1 - d) ** 2, x = p.x - p.tam * 0.1, y = p.y - p.tam * 0.12, r = p.tam * (0.5 + 0.8 * f);
          const g = ctx.createRadialGradient(x, y, 0, x, y, r);
          g.addColorStop(0, `rgba(255,255,255,${0.95 * f})`); g.addColorStop(0.25, `rgba(214,190,255,${0.4 * f})`); g.addColorStop(1, 'rgba(120,60,255,0)');
          ctx.fillStyle = g; ctx.fillRect(x - r, y - r, r * 2, r * 2);
        }
      }
      ctx.restore();
      if (t >= remate) firma(ctx);
    },
  };
}
