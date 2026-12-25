/*
 * Luces de concierto (ADR 0039): humo, focos que se mueven y rayos que nacen detrás de una
 * figura (el logo). Es un solo plano pintado por la tarjeta gráfica, sin modelos 3D.
 * La figura solo tapa la luz: el logo de verdad va encima, tal cual es, como imagen.
 * Devuelve null si el navegador no puede; entonces se queda el haz de CSS.
 */
const PLANO = `precision highp float;
uniform vec2 R, L;            // tamaño y centro de la luz de detrás de la figura
uniform float t, on, abre, pulso;
uniform vec3 A, B;            // los dos colores de los focos
uniform sampler2D M;          // la figura, en blanco sobre negro

float azar(vec2 p) { p = fract(p * vec2(123.34, 456.21)); p += dot(p, p + 45.32); return fract(p.x * p.y); }
float ruido(vec2 p) {
  vec2 i = floor(p), f = fract(p); f = f * f * (3. - 2. * f);
  return mix(mix(azar(i), azar(i + vec2(1, 0)), f.x), mix(azar(i + vec2(0, 1)), azar(i + vec2(1, 1)), f.x), f.y);
}
float nube(vec2 p) { float a = .5, s = 0.; for (int i = 0; i < 5; i++) { s += a * ruido(p); p = p * 2.03 + vec2(1.7, 9.2); a *= .5; } return s; }

void main() {
  vec2 u = gl_FragCoord.xy / R; float asp = R.x / R.y;
  vec2 p = vec2((u.x - .5) * asp, u.y);
  float grano = azar(gl_FragCoord.xy + fract(t) * 61.);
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
  vec2 q = u, paso = (u - L) * .92 / 34.; float peso = 1., rayo = 0.;
  q -= paso * (.35 + grano * .3);
  for (int i = 0; i < 34; i++) { rayo += texture2D(M, q, 3.8).r * peso; q -= paso; peso *= .952; }
  rayo /= 11.;
  vec2 dl = (u - L) * vec2(asp, 1.); float dist = length(dl); vec3 calida = vec3(1., .93, .82);
  c += mix(calida, mix(A, B, smoothstep(-.35, .35, dl.x)), smoothstep(.05, .62, dist)) * rayo * (.42 + .8 * humo) * on * (1.35 + .5 * pulso);
  c += calida * exp(-dist * 4.6) * (.10 + .42 * humo) * on * .42;
  // Niebla baja, donde está el público.
  float niebla = smoothstep(.46, .0, u.y);
  c += mix(A, B, smoothstep(-.5, .5, p.x / asp)) * niebla * (.05 + humo * .62) * (.45 + .55 * abre) * (.85 + .3 * pulso);
  c *= 1. - .8 * texture2D(M, u, 4.6).r * on;

  c = 1. - exp(-c * 1.5); c = mix(c, c * c * (3. - 2. * c), .35); c += (grano - .5) / 150.;
  gl_FragColor = vec4(c, 1.);
}`;

const rgb = (hex) => [1, 3, 5].map((i) => Math.pow(parseInt(hex.slice(i, i + 2), 16) / 255, 1.6));

export function luces(lienzo) {
  const g = lienzo.getContext('webgl', { alpha: false, antialias: false, powerPreference: 'high-performance' });
  if (!g) return null;

  const programa = g.createProgram();
  for (const [tipo, fuente] of [[g.VERTEX_SHADER, 'attribute vec2 a; void main() { gl_Position = vec4(a, 0, 1); }'], [g.FRAGMENT_SHADER, PLANO]]) {
    const s = g.createShader(tipo);
    g.shaderSource(s, fuente); g.compileShader(s); g.attachShader(programa, s);
  }
  g.bindAttribLocation(programa, 0, 'a');
  g.linkProgram(programa);
  if (!g.getProgramParameter(programa, g.LINK_STATUS)) return null;
  g.useProgram(programa);

  g.bindBuffer(g.ARRAY_BUFFER, g.createBuffer());
  g.bufferData(g.ARRAY_BUFFER, new Float32Array([-1, -1, 3, -1, -1, 3]), g.STATIC_DRAW);
  g.enableVertexAttribArray(0);
  g.vertexAttribPointer(0, 2, g.FLOAT, false, 0, 0);

  const U = Object.fromEntries(['R', 'L', 't', 'on', 'abre', 'pulso', 'A', 'B'].map((k) => [k, g.getUniformLocation(programa, k)]));
  const figura = document.createElement('canvas');
  figura.width = 1024; figura.height = 512; // potencias de dos: hace falta para suavizar la figura
  g.bindTexture(g.TEXTURE_2D, g.createTexture());
  g.pixelStorei(g.UNPACK_FLIP_Y_WEBGL, true);
  g.texParameteri(g.TEXTURE_2D, g.TEXTURE_WRAP_S, g.CLAMP_TO_EDGE);
  g.texParameteri(g.TEXTURE_2D, g.TEXTURE_WRAP_T, g.CLAMP_TO_EDGE);
  g.texParameteri(g.TEXTURE_2D, g.TEXTURE_MIN_FILTER, g.LINEAR_MIPMAP_LINEAR);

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
      g.viewport(0, 0, lienzo.width, lienzo.height);
    },
    /** Lo que tapa la luz: dibuja(contexto), en las medidas de la escena. */
    figura(ancho, alto, dibuja) {
      const x = figura.getContext('2d');
      x.setTransform(1, 0, 0, 1, 0, 0);
      x.fillStyle = '#000'; x.fillRect(0, 0, figura.width, figura.height);
      x.setTransform(figura.width / ancho, 0, 0, figura.height / alto, 0, 0);
      dibuja(x);
      g.texImage2D(g.TEXTURE_2D, 0, g.RGBA, g.RGBA, g.UNSIGNED_BYTE, figura);
      g.generateMipmap(g.TEXTURE_2D);
    },
    pinta(t, dt, { on, abre, pulso }) {
      const k = 1 - Math.pow(.03, dt);
      A = A.map((v, i) => v + (destinoA[i] - v) * k);
      B = B.map((v, i) => v + (destinoB[i] - v) * k);
      g.uniform2f(U.R, lienzo.width, lienzo.height);
      g.uniform2f(U.L, this.centro[0], this.centro[1]);
      g.uniform1f(U.t, t % 4000); g.uniform1f(U.on, on); g.uniform1f(U.abre, abre); g.uniform1f(U.pulso, pulso);
      g.uniform3fv(U.A, A); g.uniform3fv(U.B, B);
      g.drawArrays(g.TRIANGLES, 0, 3);
    },
  };
}
