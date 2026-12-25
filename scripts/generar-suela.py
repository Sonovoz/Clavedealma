#!/usr/bin/env python3
"""Genera los materiales de «Clava tu nombre» (ADR 0041): la suela, la pizarra y la cabeza de un clavo.

Todo se calcula aquí, sin fotos ni bancos de imágenes. La luz violeta es la de las fotos de los
zapatos y las púas. Uso: python3 scripts/generar-suela.py  (necesita numpy y Pillow)
"""
from pathlib import Path

import numpy as np
from PIL import Image

OUT = Path(__file__).resolve().parent.parent / 'resources/designs/matriz'
W, H = 1080, 1920
VIOLET = np.array([0.42, 0.13, 0.86])
rng = np.random.default_rng(1971)
yy, xx = np.mgrid[0:H, 0:W].astype(np.float32)


def noise(beta: float, sx: float = 1.0, sy: float = 1.0) -> np.ndarray:
    """Ruido natural (1/f^beta), estirado si se quiere; media 0 y desviación 1."""
    fy, fx = np.fft.fftfreq(H)[:, None] * sy, np.fft.rfftfreq(W)[None, :] * sx
    f = np.sqrt(fx * fx + fy * fy)
    f[0, 0] = 1
    n = np.fft.irfft2(np.fft.rfft2(rng.standard_normal((H, W))) / f ** beta, s=(H, W))
    return ((n - n.mean()) / n.std()).astype(np.float32)


def light(height: np.ndarray, strength: float, direction: tuple) -> np.ndarray:
    """Cuánta luz recibe cada punto de una superficie con ese relieve."""
    gy, gx = np.gradient(height * strength)
    n = np.stack([-gx, -gy, np.ones_like(gx)], -1)
    n /= np.linalg.norm(n, axis=-1, keepdims=True)
    d = np.array(direction, dtype=np.float32)
    return np.clip(n @ (d / np.linalg.norm(d)), 0, 1)


def step(a: float, b: float, v: np.ndarray) -> np.ndarray:
    t = np.clip((v - a) / (b - a), 0, 1)
    return t * t * (3 - 2 * t)


def save(img: np.ndarray, name: str, quality: int = 82) -> None:
    rgb = np.clip(img, 0, 1) ** (1 / 2.2)
    rgb += rng.uniform(-0.5, 0.5, rgb.shape) / 255  # sin bandas en los degradados
    Image.fromarray((np.clip(rgb, 0, 1) * 255 + 0.5).astype(np.uint8)).save(OUT / name, quality=quality, method=6)


# ── Pizarra: capas finas de piedra, con la luz violeta entrando por arriba a la derecha
ridges = -np.abs(noise(1.9, 0.55, 1.5)) * 5 - np.abs(noise(1.7, 0.8, 1.9)) * 2.2 + noise(1.1) * 0.35
white = light(ridges, 1.5, (-0.5, -0.7, 0.62))
side = light(ridges, 1.3, (0.95, -0.35, 0.4))
corner = np.exp(-(((xx - W * 1.05) / 620) ** 2 + ((yy - 120) / 900) ** 2))
slate = (0.002 + 0.026 * white ** 3)[..., None] * np.array([1.0, 0.95, 1.05]) + (side ** 1.6 * corner * 0.34)[..., None] * VIOLET
save(slate * (1 - 0.90 * step(1050, 1300, yy) * step(1880, 1560, yy))[..., None], 'pizarra.webp', 74)

# ── Contorno de la suela, con la puntera arriba
y0, yc = 128.0, 760.0


def half(y: np.ndarray, arch: float) -> np.ndarray:
    t = np.clip((y - y0) / (yc - y0), 0, 1)
    return 446 * (1 - (1 - t) ** 2.3) ** (1 / 2.0) - arch * step(yc, 1720, y)


ys = np.concatenate([y0 + (yc - y0) * np.linspace(0, 1, 260) ** 2, np.linspace(yc, H + 160, 160)])
left = np.stack([540 - half(ys, 110), ys], 1)
right = np.stack([540 + half(ys, 235), ys], 1)
edge = np.concatenate([left[::-1], right]).astype(np.float32)
q = 4
gx, gy = xx[::q, ::q], yy[::q, ::q]
dist = np.full(gx.shape, 1e9, np.float32)
for p, e in zip(edge[:-1], edge[1:]):  # distancia al contorno, a un cuarto de tamaño
    v = e - p
    t = np.clip(((gx - p[0]) * v[0] + (gy - p[1]) * v[1]) / max(float(v @ v), 1e-6), 0, 1)
    dist = np.minimum(dist, np.hypot(gx - p[0] - t * v[0], gy - p[1] - t * v[1]))
inside = (gy > y0) & (gx > 540 - half(gy, 110)) & (gx < 540 + half(gy, 235))
d = np.asarray(Image.fromarray(np.where(inside, dist, -dist).astype(np.float32)).resize((W, H), Image.BICUBIC))

# ── Cuero: poro fino, vetas y el canto bruñido
grain = noise(0.7)
pores = -np.clip(noise(0.45) - 1.7, 0, None)
relief = grain * 0.22 + pores * 1.5 + noise(1.5, 1.0, 0.45) * 0.9 - 9 * np.exp(-((d - 20) / 3.2) ** 2)
lit = light(relief, 0.62, (-0.45, -0.65, 0.85))
tone = noise(2.0, 1.2, 0.5) * 0.10 + noise(1.3) * 0.045
leather = np.array([0.33, 0.135, 0.048]) * (1 + tone + pores * 0.16)[..., None] * (0.34 + 0.86 * lit ** 1.5)[..., None]
leather *= (0.30 + 0.70 * step(2, 40, d))[..., None]
beam = np.exp(-(((xx - 470) / 560) ** 2 + ((yy - 660) / 560) ** 2))
leather *= (0.22 + 1.12 * beam)[..., None]
leather += (light(relief, 0.9, (0.95, -0.2, 0.35)) ** 2 * step(700, 1010, xx) * step(1500, 500, yy) * 0.10)[..., None] * VIOLET

# ── El cerco de cuero negro y el ante del zapato alrededor
out = -d
welt = np.exp(-((out - 13) / 11) ** 2)
suede_h = np.sqrt(np.clip(1 - ((out - 66) / 66) ** 2, 0, 1)) * 40 + noise(0.8) * 0.5
suede = (0.001 + 0.013 * light(suede_h, 1.0, (-0.5, -0.7, 0.5)) ** 1.6)[..., None] * np.array([1.0, 0.93, 1.08])
rim = light(suede_h, 1.0, (0.9, -0.35, 0.25)) ** 2.2 * step(540, 960, xx) * step(1700, 700, yy)
suede += (rim * 0.42)[..., None] * VIOLET
suede += (welt * (0.012 + 0.20 * step(620, 1000, xx) * step(1600, 600, yy)))[..., None] * (0.35 + 0.65 * VIOLET)

shade = 1 - 0.85 * np.exp(-np.clip(out - 118, 0, None) / 60)
img = slate * shade[..., None]
img = img * (1 - step(-126, -122, d))[..., None] + suede * step(-126, -122, d)[..., None]
a = step(-1.2, 1.2, d)[..., None]
img = img * (1 - a) + leather * a


# ── La cabeza del clavo: una cúpula de acero, su sombra y la marca que deja en el cuero
def nail(size: int = 192) -> Image.Image:
    ss = 3
    n = size * ss
    y, x = (np.mgrid[0:n, 0:n] + 0.5) / n * 2 - 1
    r0 = 0.60
    r = np.hypot(x, y)
    z = np.sqrt(np.clip(1 - (r / r0) ** 2, 0, 1)) * 0.82 + 0.18
    nx, ny = x / r0, y / r0
    refl = 2 * z * ny  # qué parte de la sala refleja: arriba, el foco; en medio, el horizonte oscuro
    v = 0.16 + 0.95 * step(0.0, 1.0, -refl) + 0.42 * step(0.25, 1.0, refl)
    v *= 1 - 0.5 * np.exp(-((refl - 0.10) / 0.17) ** 2)
    v += 1.5 * np.exp(-(((nx + 0.30) / 0.17) ** 2 + ((ny + 0.38) / 0.13) ** 2))
    v *= 1 - 0.75 * step(0.86, 1.0, r / r0)
    rgb = v[..., None] * np.array([1.0, 0.97, 0.94])
    rgb += (step(0.45, 0.95, nx) * step(1.0, 0.80, r / r0) * 0.45)[..., None] * (0.25 + 0.75 * VIOLET)
    cover = step(r0 + 0.012, r0 - 0.012, r)
    shadow = 0.92 * np.exp(-(np.clip(np.hypot(x - 0.08, y - 0.12) - r0 * 0.97, 0, None) / 0.15) ** 2)
    alpha = cover + (1 - cover) * shadow * step(1.0, 0.86, r)
    rgb = np.clip(rgb * cover[..., None], 0, 1) ** (1 / 2.2)
    rgb = rgb / np.maximum(alpha, 1e-4)[..., None] * 1.0
    data = np.dstack([np.clip(rgb, 0, 1), alpha])
    return Image.fromarray((data * 255 + 0.5).astype(np.uint8), 'RGBA').resize((size, size), Image.LANCZOS)


# ── El tacón, abajo: asoma más allá del logo, donde las redes ponen sus botones
hx, hy = xx - 512, yy - 1800
bx, by = 214, 158
rad = np.where(hy > 0, 150, 22)
qx, qy = np.abs(hx) - bx + rad, np.abs(hy) - by + rad
heel = -(np.minimum(np.maximum(qx, qy), 0) + np.hypot(np.maximum(qx, 0), np.maximum(qy, 0)) - rad)
wall_h = np.sqrt(np.clip(1 - ((-heel - 30) / 34) ** 2, 0, 1)) * 26 + noise(0.8) * 0.4
wall = (0.001 + 0.014 * light(wall_h, 1.0, (-0.5, -0.7, 0.5)) ** 1.6)[..., None] * np.array([1.0, 0.93, 1.08])
wall += (light(wall_h, 1.0, (0.9, -0.35, 0.25)) ** 2.2 * step(520, 760, xx) * 0.40)[..., None] * VIOLET
cap = np.array([0.27, 0.115, 0.045]) * (1 + tone + pores * 0.16)[..., None] * (0.34 + 0.86 * light(grain * 0.22 + pores * 1.5, 0.62, (-0.45, -0.65, 0.85)) ** 1.5)[..., None]
cap *= ((0.30 + 0.70 * step(2, 34, heel)) * (0.35 + 0.75 * np.exp(-(((xx - 460) / 230) ** 2 + ((yy - 1782) / 190) ** 2))))[..., None]
img = img * (1 - 0.975 * step(1010, 1290, yy))[..., None]
img = img * (1 - 0.8 * np.exp(-np.clip(-heel - 62, 0, None) / 46))[..., None]
a = step(-65, -62, heel)[..., None]
img = img * (1 - a) + wall * a
a = step(-1.2, 1.2, heel)[..., None]
img = img * (1 - a) + cap * a

head = nail()
head.save(OUT / 'clavo.webp', lossless=True, method=6)
rgb = np.clip(img, 0, 1) ** (1 / 2.2) + rng.uniform(-0.5, 0.5, img.shape) / 255
sole = Image.fromarray((np.clip(rgb, 0, 1) * 255 + 0.5).astype(np.uint8)).convert('RGBA')

# ── Los clavos de la puntera, en dos filas que siguen el canto, como en el zapato
for inset, gap, reach in ((58, 74, 500), (128, 84, 270)):
    k = 1 - inset / 446
    path = np.stack([540 + (edge[:, 0] - 540) * k, y0 + inset + (edge[:, 1] - y0) * (yc - y0 - inset) / (yc - y0)], 1)
    top = int(np.argmin(path[:, 1]))
    for sign in (-1, 1):
        i, run = top, 0.0
        while 0 < i < len(path) - 1 and run < reach:
            seg = np.hypot(*(path[i + sign] - path[i]))
            if int((run + seg) // gap) > int(run // gap) or (i == top and sign == 1):
                s = head.resize((62, 62), Image.LANCZOS)
                sole.alpha_composite(s, (int(path[i][0]) - 31, int(path[i][1]) - 31))
            run += seg
            i += sign
for x, y in ((372, 1692), (466, 1684), (560, 1684), (654, 1692), (404, 1826), (512, 1866), (620, 1826)):
    sole.alpha_composite(head.resize((62, 62), Image.LANCZOS), (x - 31, y - 31))
sole.convert('RGB').save(OUT / 'suela.webp', quality=80, method=6)
print('Listo:', {p.name: f'{p.stat().st_size // 1024} KB' for p in (OUT / 'suela.webp', OUT / 'pizarra.webp', OUT / 'clavo.webp')})
