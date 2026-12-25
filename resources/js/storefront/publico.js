/*
 * Público de un concierto, de espaldas: siluetas con brazos y móviles en alto (ADR 0039).
 * El azar lleva semilla: la misma escena sale siempre igual.
 */
const VUELTA = Math.PI * 2;

export function publico(lienzo, { talla, cuantos, color, luz, semilla, base }) {
  const k = Math.min(2, devicePixelRatio || 1), W = lienzo.clientWidth, H = lienzo.clientHeight;
  if (!W || !H) return;
  lienzo.width = W * k; lienzo.height = H * k;
  const x = lienzo.getContext('2d');
  x.setTransform(k, 0, 0, k, 0, 0);

  let q = semilla;
  const r = () => (q = (q * 16807) % 2147483647) / 2147483647;
  r(); r();

  x.fillStyle = color;
  x.fillRect(0, Math.min(H - 24, H * base + talla * 1.3), W, H);
  for (let i = 0; i < cuantos; i++) {
    const X = (i + .5 + (r() - .5) * .7) / cuantos * W, z = talla * (.86 + r() * .3), Y = H * base + (r() - .5) * talla * .9;
    const gesto = r(), pelo = r(), lado = r() < .5 ? -1 : 1;
    x.save();
    x.translate(X, Y); x.rotate((r() - .5) * .16);
    x.fillStyle = x.strokeStyle = color; x.lineCap = x.lineJoin = 'round';

    // Hombros y cabeza
    x.beginPath();
    x.moveTo(-z * 1.12, H); x.lineTo(-z * 1.12, z * 1.1); x.quadraticCurveTo(-z * 1.08, z * .56, -z * .42, z * .44); x.lineTo(-z * .2, z * .2);
    x.lineTo(z * .2, z * .2); x.lineTo(z * .42, z * .44); x.quadraticCurveTo(z * 1.08, z * .56, z * 1.12, z * 1.1); x.lineTo(z * 1.12, H);
    x.fill();
    x.beginPath(); x.ellipse(0, -z * .16, z * .37, z * .47, 0, 0, VUELTA); x.fill();

    // Pelo: melena, moño, rizos o corto
    if (pelo < .34) {
      x.beginPath(); x.moveTo(-z * .4, -z * .3); x.quadraticCurveTo(-z * .6, z * .5, -z * .42, z * .95); x.lineTo(z * .42, z * .95);
      x.quadraticCurveTo(z * .6, z * .5, z * .4, -z * .3); x.quadraticCurveTo(0, -z * .95, -z * .4, -z * .3); x.fill();
    } else if (pelo < .5) {
      x.beginPath(); x.arc(z * .05, -z * .72, z * .2, 0, VUELTA); x.fill();
    } else if (pelo < .66) {
      x.beginPath(); x.ellipse(0, -z * .3, z * .5, z * .46, 0, 0, VUELTA); x.fill();
    }

    const brazo = (l, alto, abierto) => {
      const hx = l * z * (.72 + abierto), hy = -z * alto;
      x.lineWidth = z * .33; x.beginPath(); x.moveTo(l * z * .78, z * .78); x.quadraticCurveTo(l * z * (1.22 + abierto * .5), -z * .1, hx, hy); x.stroke();
      return [hx, hy];
    };
    const mano = ([hx, hy]) => {
      x.beginPath(); x.ellipse(hx, hy - z * .1, z * .15, z * .2, 0, 0, VUELTA); x.fill();
      x.lineWidth = z * .075;
      for (let f = -1.5; f < 2; f++) { x.beginPath(); x.moveTo(hx + f * z * .075, hy - z * .18); x.lineTo(hx + f * z * .12, hy - z * (.44 - Math.abs(f) * .05)); x.stroke(); }
    };
    if (gesto < .26) {
      mano(brazo(-1, 1.5 + r() * .5, r() * .4)); mano(brazo(1, 1.5 + r() * .5, r() * .4));
    } else if (gesto < .42) {
      mano(brazo(lado, 1.7 + r() * .5, r() * .3));
    } else if (gesto < .6) { // grabando con el móvil
      const [hx, hy] = brazo(lado, 1.35 + r() * .4, -.15);
      x.save(); x.translate(hx, hy - z * .2); x.rotate(lado * -.08);
      x.fillStyle = '#0a0a0d'; x.fillRect(-z * .25, -z * .48, z * .5, z * .86);
      const pantalla = x.createLinearGradient(0, -z * .44, 0, z * .34);
      pantalla.addColorStop(0, luz[0]); pantalla.addColorStop(.55, '#fff'); pantalla.addColorStop(1, luz[1]);
      x.fillStyle = pantalla; x.fillRect(-z * .21, -z * .44, z * .42, z * .78);
      x.restore();
    }
    x.restore();
  }
}
