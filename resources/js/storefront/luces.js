/*
 * Luces de concierto (ADR 0039): humo, focos que se mueven y rayos que nacen detrás de una
 * figura (el logo). Es un solo plano pintado por la tarjeta gráfica, sin modelos 3D.
 * La figura solo tapa la luz: el logo de verdad va encima, tal cual es, como imagen.
 * Los rayos se difuminan en dos pasadas, sin azar: con azar se veía un punteado alrededor del logo.
 * Devuelve null si el navegador no puede; entonces se queda el haz de CSS.
 */
const PLANO = `precision highp float;
uniform vec2 R, L;            // tamaño y centro de la luz de detrás de la figura
uniform float t, on, abre, pulso;
uniform vec3 A, B;            // los dos colores de los focos
uniform sampler2D rayos, sombra; // la luz de detrás de la figura y lo que tapa la figura

float azar(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float ruido(vec2 p) {
  vec2 i = floor(p), f = fract(p); f = f * f * (3. - 2. * f);
  return mix(mix(azar(i), azar(i + vec2(1, 0)), f.x), mix(azar(i + vec2(0, 1)), azar(i + vec2(1, 1)), f.x), f.y);
}
float nube(vec2 p) { float a = .5, s = 0.; for (int i = 0; i < 5; i++) { s += a * ruido(p); p = p * 2.03 + vec2(1.7, 9.2); a *= .5; } return s; }

void main() {
  vec2 u = gl_FragCoord.xy / R; float asp = R.x / R.y;
  vec2 p = vec2((u.x - .5) * asp, u.y);
  vec2 w = vec2(nube(p * 1.7 + vec2(t * .05, -t * .03)), nube(p * 1.7 + vec2(4. - t * .04, t * .02)));
  float humo = smoothstep(.22, .85, nube(p * 2.3 + w * 1.5 + vec2(-t * .07, -t * .035)));
  vec3 c = vec3(0.); float ancho = min(asp, 2.1);

  // Ocho focos desde arriba, que barren el escenario por parejas.
  for (int i = 0; i < 8; i++) {
    float f = float(i), k = (f + .5) / 8. * 2. - 1.; vec2 o = vec2(k * ancho * .56, 1.05);
    float a = -k * .42 * sin(t * .23 + .6) + sin(t * .42 + f * 1.9) * .26 + (mod(f, 2.) * 2. - 1.) * .16;
    vec2 d = vec2(sin(a), -cos(a)), q = p - o;
    float l = dot(q, d), s = abs(dot(q, vec2(-d.y, d.x))), an = .007 + max(l, 0.) * .052;
    float e = exp(-s * s / (an * an) * 1.5) * smoothstep(-.01, .03, l) / (1. + l * 1.25);
    vec3 g = mod(f, 3.) < .5 ? mix(A, vec3(1.), .72) : (mod(f, 2.) < .5 ? A : B);
    c += g * e * (.16 + .95 * humo) * abre * (.72 + .5 * pulso * step(.5, mod(f + floor(t * .23), 2.)));
    c += g * .004 / (dot(q, q) + .0016) * abre * .5;
  }
  // Cuatro desde el suelo.
  for (int i = 0; i < 4; i++) {
    float f = float(i), k = (f + .5) / 4. * 2. - 1.; vec2 o = vec2(k * ancho * .6, -.04);
    float a = k * .55 + sin(t * .36 + f * 2.3) * .3;
    vec2 d = vec2(sin(a), cos(a)), q = p - o;
    float l = dot(q, d), s = abs(dot(q, vec2(d.y, -d.x))), an = .006 + max(l, 0.) * .034;
    c += mix(A, B, mod(f, 2.)) * exp(-s * s / (an * an) * 1.5) * smoothstep(0., .05, l) / (1. + l * 2.4) * (.1 + .8 * humo) * abre * .6;
  }
  // Rayos que salen por los huecos de la figura.
  float rayo = texture2D(rayos, u).r * 1.54;
  vec2 dl = (u - L) * vec2(asp, 1.); float dist = length(dl); vec3 calida = vec3(1., .93, .82);
  c += mix(calida, mix(A, B, smoothstep(-.35, .35, dl.x)), smoothstep(.05, .62, dist)) * rayo * (.42 + .8 * humo) * on * (1.35 + .5 * pulso);
  c += calida * exp(-dist * 4.6) * (.10 + .42 * humo) * on * .42;
  // Niebla baja, donde está el público.
  float niebla = smoothstep(.46, .0, u.y);
  c += mix(A, B, smoothstep(-.5, .5, p.x / asp)) * niebla * (.05 + humo * .62) * (.45 + .55 * abre) * (.85 + .3 * pulso);
  c *= 1. - .8 * texture2D(sombra, u).r * on;

  c = 1. - exp(-c * 1.5); c = mix(c, c * c * (3. - 2. * c), .35); c += (azar(gl_FragCoord.xy) - .5) / 255.; // fijo y de un solo nivel: evita franjas, no se ve
  gl_FragColor = vec4(c, 1.);
}`;

// Difuminado normal, en una dirección.
const BORRON = `precision highp float;
uniform vec2 R, d; uniform sampler2D S;
void main() {
  vec2 u = gl_FragCoord.xy / R; float s = 0., n = 0.;
  for (int i = -4; i <= 4; i++) { float f = float(i), w = exp(-f * f / 8.); s += texture2D(S, u + d * f).r * w; n += w; }
  gl_FragColor = vec4(vec3(s / n), 1.);
}`;

// Difuminado hacia el punto de luz: dos pasadas de 8 pasos valen por 64 y no dejan ni puntos ni bandas.
const RAYOS = `precision highp float;
uniform vec2 R, L; uniform float paso; uniform sampler2D S;
void main() {
  vec2 u = gl_FragCoord.xy / R; float s = 0., n = 0.;
  for (int i = 0; i < 8; i++) { float f = float(i) * paso, w = exp(-1.7 * f); s += texture2D(S, u - (u - L) * f).r * w; n += w; }
  gl_FragColor = vec4(vec3(s / n), 1.);
}`;

const rgb = (hex) => [1, 3, 5].map((i) => Math.pow(parseInt(hex.slice(i, i + 2), 16) / 255, 1.6));

export function luces(lienzo) {
  const g = lienzo.getContext('webgl', { alpha: false, antialias: false, powerPreference: 'high-performance' });
  if (!g) return null;

  /** Compila un programa y devuelve quien lo pone en marcha, con su buscador de variables. */
  const programa = (fuente) => {
    const p = g.createProgram(), sitios = {};
    for (const [tipo, codigo] of [[g.VERTEX_SHADER, 'attribute vec2 a; void main() { gl_Position = vec4(a, 0, 1); }'], [g.FRAGMENT_SHADER, fuente]]) {
      const s = g.createShader(tipo);
      g.shaderSource(s, codigo); g.compileShader(s); g.attachShader(p, s);
    }
    g.bindAttribLocation(p, 0, 'a');
    g.linkProgram(p);
    if (!g.getProgramParameter(p, g.LINK_STATUS)) throw new Error('El navegador no puede pintar las luces.');
    return { usa: () => g.useProgram(p), u: (k) => (sitios[k] ??= g.getUniformLocation(p, k)) };
  };
  const plano = programa(PLANO), borron = programa(BORRON), rayos = programa(RAYOS);

  g.bindBuffer(g.ARRAY_BUFFER, g.createBuffer());
  g.bufferData(g.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), g.STATIC_DRAW);
  g.enableVertexAttribArray(0);
  g.vertexAttribPointer(0, 2, g.FLOAT, false, 0, 0);
  g.pixelStorei(g.UNPACK_FLIP_Y_WEBGL, true);

  /** Imagen de trabajo, pequeña; al ampliarla queda suave. */
  const capa = () => {
    const c = { textura: g.createTexture(), marco: g.createFramebuffer(), ancho: 0, alto: 0 };
    g.bindTexture(g.TEXTURE_2D, c.textura);
    for (const [k, v] of [[g.TEXTURE_WRAP_S, g.CLAMP_TO_EDGE], [g.TEXTURE_WRAP_T, g.CLAMP_TO_EDGE], [g.TEXTURE_MIN_FILTER, g.LINEAR], [g.TEXTURE_MAG_FILTER, g.LINEAR]]) g.texParameteri(g.TEXTURE_2D, k, v);
    return c;
  };
  const talla = (c, ancho, alto) => {
    if (c.ancho === ancho && c.alto === alto) return;
    c.ancho = ancho; c.alto = alto;
    g.bindTexture(g.TEXTURE_2D, c.textura);
    g.texImage2D(g.TEXTURE_2D, 0, g.RGBA, ancho, alto, 0, g.RGBA, g.UNSIGNED_BYTE, null);
    g.bindFramebuffer(g.FRAMEBUFFER, c.marco);
    g.framebufferTexture2D(g.FRAMEBUFFER, g.COLOR_ATTACHMENT0, g.TEXTURE_2D, c.textura, 0);
  };
  const enCapa = (p, de, a) => {
    g.bindFramebuffer(g.FRAMEBUFFER, a.marco);
    g.viewport(0, 0, a.ancho, a.alto);
    g.activeTexture(g.TEXTURE0); g.bindTexture(g.TEXTURE_2D, de.textura);
    g.uniform1i(p.u('S'), 0);
    g.uniform2f(p.u('R'), a.ancho, a.alto);
    g.drawArrays(g.TRIANGLES, 0, 3);
  };
  const difumina = (de, media, a, radio) => {
    borron.usa();
    g.uniform2f(borron.u('d'), radio / a.ancho, 0); enCapa(borron, de, media);
    g.uniform2f(borron.u('d'), 0, radio / a.alto); enCapa(borron, media, a);
  };

  const figura = document.createElement('canvas');
  const original = capa(), luz = capa(), rayo1 = capa(), rayo2 = capa(), sombraMedia = capa(), sombra = capa();
  let A = [0, 0, 0], B = [0, 0, 0], destinoA = A, destinoB = B;

  return {
    centro: [.5, .6],
    /** Cambia los colores de los focos; poco a poco, salvo que se pida de golpe. */
    color(a, b, yaMismo = false) {
      destinoA = rgb(a); destinoB = rgb(b);
      if (yaMismo) { A = [...destinoA]; B = [...destinoB]; }
    },
    medida(ancho, alto, escala) {
      lienzo.width = Math.max(2, Math.round(ancho * escala));
      lienzo.height = Math.max(2, Math.round(alto * escala));
    },
    /** Lo que tapa la luz: dibuja(contexto), en las medidas de la escena. */
    figura(ancho, alto, dibuja) {
      const f = Math.sqrt(ancho / alto), W = Math.round(362 * f), H = Math.round(362 / f);
      figura.width = W; figura.height = H;
      const x = figura.getContext('2d');
      x.imageSmoothingQuality = 'high';
      x.fillStyle = '#000'; x.fillRect(0, 0, W, H);
      x.setTransform(W / ancho, 0, 0, H / alto, 0, 0);
      dibuja(x);
      g.activeTexture(g.TEXTURE0); g.bindTexture(g.TEXTURE_2D, original.textura);
      g.texImage2D(g.TEXTURE_2D, 0, g.RGBA, g.RGBA, g.UNSIGNED_BYTE, figura);
      [luz, rayo1, rayo2].forEach((c) => talla(c, W, H));
      [sombraMedia, sombra].forEach((c) => talla(c, W >> 2, H >> 2));
      difumina(original, rayo1, luz, 1.4);
      difumina(luz, sombraMedia, sombra, 1.1);
    },
    pinta(t, dt, { on, abre, pulso }) {
      const k = 1 - Math.pow(.03, dt);
      A = A.map((v, i) => v + (destinoA[i] - v) * k);
      B = B.map((v, i) => v + (destinoB[i] - v) * k);

      rayos.usa();
      g.uniform2f(rayos.u('L'), this.centro[0], this.centro[1]);
      g.uniform1f(rayos.u('paso'), .92 / 64); enCapa(rayos, luz, rayo1);
      g.uniform1f(rayos.u('paso'), .92 / 8); enCapa(rayos, rayo1, rayo2);

      plano.usa();
      g.bindFramebuffer(g.FRAMEBUFFER, null);
      g.viewport(0, 0, lienzo.width, lienzo.height);
      g.activeTexture(g.TEXTURE0); g.bindTexture(g.TEXTURE_2D, rayo2.textura); g.uniform1i(plano.u('rayos'), 0);
      g.activeTexture(g.TEXTURE1); g.bindTexture(g.TEXTURE_2D, sombra.textura); g.uniform1i(plano.u('sombra'), 1);
      g.uniform2f(plano.u('R'), lienzo.width, lienzo.height);
      g.uniform2f(plano.u('L'), this.centro[0], this.centro[1]);
      Object.entries({ t: t % 4000, on, abre, pulso }).forEach(([k, v]) => g.uniform1f(plano.u(k), v));
      g.uniform3fv(plano.u('A'), A); g.uniform3fv(plano.u('B'), B);
      g.drawArrays(g.TRIANGLES, 0, 3);
    },
  };
}
