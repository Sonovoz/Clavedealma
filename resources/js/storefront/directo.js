/*
 * Sonido del directo: palmas por bulería y murmullo de público, hechos en el navegador
 * (no es la grabación de nadie, así que no hay derechos que pagar). Solo si lo pide quien entra.
 */
export const PULSO = .36; // segundos entre golpes
export const ACENTOS = [1, 0, 0, .8, 0, 0, 1, 0, .7, 0, .8, 0]; // 12, 3, 6, 8 y 10

let ac, ruido;

function palma(t, fuerza) {
  [0, .008, .017].forEach((retraso, i) => {
    const s = ac.createBufferSource(), filtro = ac.createBiquadFilter(), g = ac.createGain(), a = t + retraso;
    s.buffer = ruido;
    filtro.type = 'bandpass'; filtro.frequency.value = fuerza > .3 ? 1500 : 2500; filtro.Q.value = 1.1;
    g.gain.setValueAtTime(0, a);
    g.gain.linearRampToValueAtTime((i === 2 ? 1.5 : .7) * fuerza, a + .001);
    g.gain.exponentialRampToValueAtTime(.001, a + (i === 2 ? .11 : .02));
    s.connect(filtro).connect(g).connect(ac.destination);
    s.start(a); s.stop(a + .2);
  });
}

/** Enciende el sonido, a compás con las luces. Devuelve la función que lo apaga. */
export function directo() {
  ac ??= new (window.AudioContext || window.webkitAudioContext)();
  ac.resume();
  if (!ruido) {
    ruido = ac.createBuffer(1, ac.sampleRate * .3, ac.sampleRate);
    const datos = ruido.getChannelData(0);
    for (let i = 0; i < datos.length; i++) datos[i] = Math.random() * 2 - 1;
  }

  const s = ac.createBufferSource(), filtro = ac.createBiquadFilter(), g = ac.createGain();
  s.buffer = ruido; s.loop = true;
  filtro.type = 'bandpass'; filtro.frequency.value = 700; filtro.Q.value = .5;
  g.gain.value = 0; g.gain.linearRampToValueAtTime(.05, ac.currentTime + 1.4);
  s.connect(filtro).connect(g).connect(ac.destination);
  s.start();

  let golpe = Math.ceil(performance.now() / 1000 / PULSO);
  const reloj = setInterval(() => {
    const desfase = ac.currentTime - performance.now() / 1000;
    while (golpe * PULSO + desfase < ac.currentTime + .25) {
      const t = golpe * PULSO + desfase;
      if (t > ac.currentTime) palma(t, ACENTOS[golpe % 12] ? .42 : .09);
      golpe++;
    }
  }, 90);

  return () => {
    clearInterval(reloj);
    g.gain.linearRampToValueAtTime(0, ac.currentTime + .4);
    s.stop(ac.currentTime + .5);
  };
}
