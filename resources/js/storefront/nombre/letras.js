/*
 * Letras de clavos (ADR 0041): cada letra es un solo trazo en una caja de 100 × 200, y sobre
 * ese trazo se reparten los clavos. No es una tipografía: son las líneas que seguiría un zapatero.
 */
const O = 'M50 0 Q100 0 100 60 L100 140 Q100 200 50 200 Q0 200 0 140 L0 60 Q0 0 50 0';
const N = 'M0 200 L0 0 L100 200 L100 0';
const P = 'M0 200 L0 0 L52 0 Q100 0 100 54 Q100 108 52 108 L0 108';
const TRAZOS = {
  A: 'M0 200 L50 0 L100 200 M22 128 L78 128', B: 'M0 0 L0 200 M0 0 L52 0 Q94 0 94 48 Q94 96 52 96 L0 96 M52 96 Q100 96 100 148 Q100 200 52 200 L0 200',
  C: 'M100 52 Q100 0 50 0 Q0 0 0 60 L0 140 Q0 200 50 200 Q100 200 100 148', D: 'M0 0 L0 200 M0 0 L42 0 Q100 0 100 66 L100 134 Q100 200 42 200 L0 200',
  E: 'M92 0 L0 0 L0 200 L92 200 M0 98 L74 98', F: 'M92 0 L0 0 L0 200 M0 98 L74 98',
  G: 'M100 52 Q100 0 50 0 Q0 0 0 60 L0 140 Q0 200 50 200 Q100 200 100 140 L100 108 L58 108', H: 'M0 0 L0 200 M100 0 L100 200 M0 98 L100 98',
  I: 'M0 0 L0 200', J: 'M86 0 L86 146 Q86 200 43 200 Q0 200 0 152', K: 'M0 0 L0 200 M96 0 L0 116 M36 74 L100 200', L: 'M0 0 L0 200 L88 200',
  M: 'M0 200 L0 0 L64 124 L128 0 L128 200', N, O, P, Q: `${O} M62 152 L106 212`, R: `${P} M50 108 L100 200`,
  S: 'M100 48 Q100 0 50 0 Q0 0 0 48 Q0 88 50 100 Q100 112 100 152 Q100 200 50 200 Q0 200 0 152', T: 'M0 0 L100 0 M50 0 L50 200',
  U: 'M0 0 L0 140 Q0 200 50 200 Q100 200 100 140 L100 0', V: 'M0 0 L50 200 L100 0', W: 'M0 0 L34 200 L70 64 L106 200 L140 0',
  X: 'M0 0 L100 200 M100 0 L0 200', Y: 'M0 0 L50 100 L100 0 M50 100 L50 200', Z: 'M0 0 L100 0 L0 200 L100 200',
  0: O, 1: 'M0 38 L44 0 L44 200', 2: 'M0 52 Q0 0 50 0 Q100 0 100 52 Q100 92 58 132 L0 200 L100 200', 3: 'M0 42 Q4 0 50 0 Q97 0 97 48 Q97 96 46 96 Q100 96 100 148 Q100 200 50 200 Q4 200 0 158',
  4: 'M76 200 L76 0 L0 142 L100 142', 5: 'M94 0 L8 0 L3 88 Q20 72 50 72 Q100 72 100 136 Q100 200 50 200 Q8 200 0 160', 6: 'M94 40 Q90 0 50 0 Q0 0 0 70 L0 140 Q0 200 50 200 Q100 200 100 146 Q100 92 50 92 Q8 92 0 132',
  7: 'M0 0 L100 0 L34 200', 8: 'M50 0 Q94 0 94 48 Q94 96 50 96 Q6 96 6 48 Q6 0 50 0 M50 96 Q100 96 100 148 Q100 200 50 200 Q0 200 0 148 Q0 96 50 96', 9: 'M6 160 Q10 200 50 200 Q100 200 100 130 L100 60 Q100 0 50 0 Q0 0 0 54 Q0 108 50 108 Q92 108 100 68',
  '&': 'M100 200 L26 56 Q6 0 46 0 Q86 0 76 45 Q66 75 25 105 Q0 125 0 155 Q0 200 45 200 Q86 200 100 128',
};
// Tildes, diéresis, eñe y cedilla (español y portugués), encima o debajo de la letra
const SIGNOS = {
  '\u0301': 'M38 -28 L64 -60', '\u0300': 'M62 -28 L36 -60', '\u0302': 'M24 -30 L50 -58 L76 -30', '\u0303': 'M16 -34 Q34 -62 50 -46 Q66 -30 84 -58',
  '\u0308': 'M24 -40 L24 -40 M76 -40 L76 -40', '\u0327': 'M52 224 L38 246',
};
const ANCHO = { I: 0, M: 128, W: 140, J: 86, L: 88, E: 92, F: 92, 1: 44, ' ': 46 };
const ancho = (l) => ANCHO[l] ?? 100;
const HUECO = 50;

export const MAXIMO = 14;

/** Solo letras, cifras, «&» y espacios sencillos, en mayúsculas. */
export const limpia = (t) => [...t.normalize('NFC').toLocaleUpperCase('es').replace(/\s+/g, ' ').trimStart()]
  .filter((c) => c === ' ' || TRAZOS[c.normalize('NFD')[0]]).slice(0, MAXIMO).join('');

/** Reparte las palabras en una, dos o tres líneas: las que dejen la letra más grande. */
export function lineas(texto, medir, caja, alto) {
  const palabras = texto.trim().split(' ').filter(Boolean);
  let mejor = { k: 0, filas: [texto.trim()] };
  for (let corte = 0; corte < 2 ** (palabras.length - 1); corte++) {
    const filas = [palabras[0] ?? ''];
    palabras.slice(1).forEach((p, i) => { if (corte & (1 << i)) filas.push(p); else filas[filas.length - 1] += ` ${p}`; });
    const k = Math.min(caja.w / Math.max(...filas.map(medir), 1), caja.h / alto(filas.length), caja.k);
    if (k > mejor.k) mejor = { k, filas };
  }
  return mejor;
}

const largo = (fila) => { const l = [...fila].map((c) => c.normalize('NFD')[0]); return l.reduce((s, c) => s + ancho(c), 0) + HUECO * (l.length - 1); };

/** Puntos de cada clavo, letra a letra. caja: centro (x, y), ancho, alto y escala máxima. */
export function clavos(texto, caja) {
  const { k, filas } = lineas(texto, largo, caja, (n) => n * 200 + (n - 1) * 96);
  const paso = Math.min(Math.max(29 * k, 16), 38);
  // Los nombres largos quedan estrechos: se estiran hacia arriba para que se lean de un vistazo
  const medio = filas.length * 200 + (filas.length - 1) * 96;
  const ky = Math.min(k * 2.1, caja.h / medio, Math.max(k, 1.25));
  const puntos = [];
  let letra = 0;
  filas.forEach((fila, f) => {
    let x = caja.x - (largo(fila) * k) / 2;
    const y = caja.y + (f * 296 - medio / 2) * ky;
    for (const c of fila) {
      const [base, ...signos] = c.normalize('NFD');
      if (base !== ' ') {
        const mia = [];
        const centro = base === 'I' ? -50 : (ancho(base) - 100) / 2;
        const pon = (px, py) => { if (!mia.some((p) => Math.hypot(p.x - px, p.y - py) < paso * 0.62)) mia.push({ x: px, y: py, letra }); };
        recorre(TRAZOS[base], k, ky, paso, (a, b) => pon(x + a, y + b));
        signos.forEach((s) => SIGNOS[s] && recorre(SIGNOS[s], k, Math.min(ky, k * 1.3), paso, (a, b) => pon(x + a + centro * k, y + b + (s === '\u0327' ? 200 * (ky - Math.min(ky, k * 1.3)) : 0))));
        puntos.push(...mia);
        letra++;
      }
      x += (ancho(base) + HUECO) * k;
    }
  });
  return { puntos, letras: letra, clavo: paso * 0.86 };
}

/** Camina por el trazo dejando un clavo a cada paso; en las esquinas, siempre hay uno. */
function recorre(trazo, kx, ky, paso, pon) {
  const n = trazo.match(/[MLQ]|-?\d+(?:\.\d+)?/g);
  let i = 0, x = 0, y = 0, curva = [];
  const cierra = () => {
    if (curva.length < 2) { curva = []; return; }
    const tramos = curva.slice(1).map((p, j) => Math.hypot(p[0] - curva[j][0], p[1] - curva[j][1]));
    const total = tramos.reduce((a, b) => a + b, 0), veces = Math.max(1, Math.round(total / paso));
    for (let v = 0; v <= veces; v++) {
      let d = (total * v) / veces, j = 0;
      while (j < tramos.length - 1 && d > tramos[j]) d -= tramos[j++];
      const t = tramos[j] ? Math.min(d / tramos[j], 1) : 0;
      pon(curva[j][0] + (curva[j + 1][0] - curva[j][0]) * t, curva[j][1] + (curva[j + 1][1] - curva[j][1]) * t);
    }
    curva = [];
  };
  const lx = () => Number(n[i++]) * kx, ly = () => Number(n[i++]) * ky;
  while (i < n.length) {
    const orden = n[i++];
    if (orden === 'M') { cierra(); x = lx(); y = ly(); continue; }
    if (orden === 'L') {
      cierra();
      const a = lx(), b = ly();
      curva = [[x, y], [a, b]]; cierra();
      x = a; y = b; continue;
    }
    const cx = lx(), cy = ly(), a = lx(), b = ly();
    if (!curva.length) curva.push([x, y]);
    for (let s = 1; s <= 14; s++) { const t = s / 14, u = 1 - t; curva.push([u * u * x + 2 * u * t * cx + t * t * a, u * u * y + 2 * u * t * cy + t * t * b]); }
    x = a; y = b;
  }
  cierra();
}
