"""Étalonnage : LUT 3D par clip (noirs café, hautes lumières crème, bleus retenus)."""
import numpy as np, colorsys, os
from common import WORK
OUT = f"{WORK}/luts"; os.makedirs(OUT, exist_ok=True)
#            exposition, contraste, saturation
CLIPS = {"9015": (.56, 1.28, 1.02), "9016": (.68, 1.24, 1.0), "9017": (.64, 1.26, 1.0), "9018": (.64, 1.26, 1.0), "9019": (.52, 1.30, 1.04),
         "9020": (.58, 1.28, 1.04), "9021": (.50, 1.32, 1.06), "9022": (.48, 1.34, 1.08), "9023": (.62, 1.26, .97)}
def sm(a, b, x): t = np.clip((x - a) / (b - a), 0, 1); return t * t * (3 - 2 * t)
def grade(rgb, ex, co, sa):
    x = np.clip(rgb, 0, 1) ** 2.2 * ex * np.array([1.045, 1.0, .915])
    y = np.clip(x, 0, None) ** (1 / 2.2); p = .46
    y = p + (y - p) * co; y = np.where(y < .12, .12 * np.exp((y - .12) / .12), y)            # pied doux
    y = np.where(y > .78, .78 + .215 * (1 - np.exp(-(y - .78) / .215)), y)                    # épaule
    L = (y * [.2126, .7152, .0722]).sum(-1, keepdims=True)
    mx, mn = y.max(-1, keepdims=True), y.min(-1, keepdims=True); c = (mx - mn) / np.maximum(mx, 1e-4)
    r, g, b = y[..., :1], y[..., 1:2], y[..., 2:]
    blue = sm(.02, .20, np.minimum(b - r, .35)) * sm(-.10, .06, b - g + .06)                  # bleus / cyans
    s = sa * (1 - .38 * blue); y = L + (y - L) * s; y *= 1 - .10 * blue
    L = np.clip((y * [.2126, .7152, .0722]).sum(-1, keepdims=True), 0, 1)
    sh, hi = (1 - sm(.0, .55, L)), sm(.45, 1., L)
    y = y * (1 + sh * np.array([.07, -.015, -.12])) + sh * np.array([.012, .006, .003]) * .9
    y = y * (1 + hi * np.array([.012, -.012, -.085]))
    return np.clip(y, 0, 1)
def lut(clip, n=33):
    a = np.linspace(0, 1, n); B, G, R = np.meshgrid(a, a, a, indexing="ij")
    y = grade(np.stack([R, G, B], -1), *CLIPS[clip]).reshape(-1, 3)
    with open(f"{OUT}/{clip}.cube", "w") as f: f.write(f"LUT_3D_SIZE {n}\n"); np.savetxt(f, y, "%.6f")
if __name__ == "__main__":
    for c in CLIPS: lut(c)
