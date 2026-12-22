"""Bande-son : musique originale montée sur l'image + bruitages synthétisés, calés à l'image près."""
import numpy as np, soundfile as sf, subprocess, json, re, sys
from scipy.signal import butter, sosfilt, sosfiltfilt
from common import WORK, FPS
SR = 48000; N = 34 * SR; rng = np.random.default_rng(5)
m, _ = sf.read(f"{WORK}/audio/score.wav"); mus = np.zeros((N, 2)); X = int(.012 * SR)
def lay(t0, src, d):      # pose un segment de musique, fondu très court à la coupe (sur le premier temps)
    a, s, n = int(t0 * SR), int(src * SR), int(d * SR); pre = X if a else 0; seg = m[s - pre:s + n].copy(); w = np.ones(len(seg)); w[:2 * X] = np.sin(np.linspace(0, np.pi / 2, 2 * X)) if a else np.linspace(0, 1, 2 * X)
    if a: mus[a - pre:a + X] *= np.cos(np.linspace(0, np.pi / 2, 2 * X))[:, None]; mus[a + X:] = 0
    e = min(N, a - pre + len(seg)); mus[a - pre:e] += (seg * w[:, None])[:e - a + pre]
lay(0, 12, 26); lay(26, 54, 8)          # montée 12-16 s, drop à 4 s, pause à 20 s, reprise à 22 s, coup final à 30 s
fx = np.zeros((N, 2)); cues = []
t_ = lambda d: np.arange(int(d * SR)) / SR
def bp(x, a, b, o=2): return sosfilt(butter(o, [a, min(b, 22000)], "band", fs=SR, output="sos"), x)
def add(f, s, db, pan=0., name=""):      # f : image du contact ; s commence au contact
    a = int(round(f / FPS * SR)); s = s / (np.abs(s).max() + 1e-9) * 10 ** (db / 20); p = np.broadcast_to(np.asarray(pan, float), s.shape)
    if a < 0: s, p, a = s[-a:], p[-a:], 0
    e = min(N, a + len(s)); th = (p + 1) * np.pi / 4; fx[a:e, 0] += (s * np.cos(th) * 1.3)[:e - a]; fx[a:e, 1] += (s * np.sin(th) * 1.3)[:e - a]; cues.append((round(f / FPS, 3), name, db))
def whoosh(d, peak=.6, lo=250, hi=5200):  # souffle : la fréquence monte jusqu'au pic puis retombe
    t = t_(d) / d; x = rng.standard_normal(len(t)); y = np.zeros(len(t)); ee = np.where(t < peak, (t / peak) ** 2.6, ((1 - t) / (1 - peak)) ** 1.8)
    for k in range(8): c = lo * (hi / lo) ** (k / 7); y += bp(x, c * .75, c * 1.35, 1) * np.exp(-((k / 7 - ee) / .24) ** 2) * (1 - .35 * k / 7)
    return y * ee
def boom(d=1.6, f0=92, f1=36): t = t_(d); return np.sin(2 * np.pi * np.cumsum(f1 + (f0 - f1) * np.exp(-t * 16)) / SR) * np.exp(-t * 3.4) * np.minimum(t * 900, 1) + .10 * bp(rng.standard_normal(len(t)), 60, 900) * np.exp(-t * 26)
def clack(f=900, d=.16): t = t_(d); return (np.sin(2 * np.pi * f * t) * np.exp(-t * 75) + .6 * np.sin(2 * np.pi * f * 2.37 * t) * np.exp(-t * 120) + .35 * np.sin(2 * np.pi * f * .46 * t) * np.exp(-t * 46) + .45 * rng.standard_normal(len(t)) * np.exp(-t * 420)) * np.minimum(t * 4000, 1)
def beans_(d=1.5, n=85):
    y = np.zeros(int((d + .2) * SR))
    for u in np.sort(rng.beta(1.1, 2.8, n)) * d: s = clack(rng.uniform(1500, 3900), .05) * rng.uniform(.15, 1) * (1 - .6 * u / d); a = int(u * SR); y[a:a + len(s)] += s
    return y
def pour(d=1.25):
    t = t_(d); y = bp(rng.standard_normal(len(t)), 500, 2600) * .22 * (1 + .4 * np.sin(2 * np.pi * 7.3 * t))
    for u in rng.uniform(0, d - .08, 95): k = t_(.055); f = rng.uniform(420, 1250) * (1 + .35 * u / d); a = int(u * SR); y[a:a + len(k)] += np.sin(2 * np.pi * np.cumsum(f * (1 + 9 * k)) / SR) * np.sin(np.pi * k / .055) ** 2 * rng.uniform(.1, .55)
    return y * np.sin(np.pi * np.clip(t / d, 0, 1)) ** .6
def brush(d): t = t_(d); return bp(rng.standard_normal(len(t)), 2600, 9500) * np.sin(np.pi * t / d) ** 1.2 * (.6 + .4 * np.sin(2 * np.pi * 5 * t))
def swell(d): t = t_(d) / d; return (whoosh(d, .985, 180, 7000)) * t
W_ = lambda f, d, pk, db, pan=0., nm="", **k: add(f - d * pk * FPS, whoosh(d, pk, **k), db, pan if np.isscalar(pan) else np.linspace(*pan, len(t_(d))), nm)
add(0, boom(1.8, 70, 34), -15, 0, "ouverture"); add(30, clack(620), -24, .1, "coupe"); add(60, clack(700), -23, -.1, "coupe")
add(118 - 1.6 * 30, swell(1.6), -17, 0, "montée"); add(104, clack(480, .2), -17, 0, "le grain craque"); add(120, boom(), -9, 0, "drop"); add(121, beans_(), -17, 0, "gerbe de grains"); W_(123, .6, .35, -16, 0, "ouverture de la fente"); add(125, pour(), -17, -.1, "café versé")
W_(238, .8, .8, -15, (.3, -.1), "zoom vers le bac"); add(246, clack(820), -18, -.05, "1"); add(285, clack(880), -17, -.05, "2"); add(315, clack(940), -17, -.05, "3")
W_(345, .5, .5, -15, (-.6, .6), "filé"); add(348, clack(1000), -17, -.05, "4"); W_(373, .8, .5, -15, (-.5, .6), "panoramique"); add(378, clack(1080), -16, -.05, "5")
for q, p in ((417, .6), (420, -.6), (424, .4)): W_(q, .34, .45, -18, (p, -p), "rayon")
add(427, brush(.62), -25, np.linspace(-.5, .5, len(t_(.62))), "écriture"); add(466, brush(.52), -25, np.linspace(-.4, .4, len(t_(.52))), "écriture")
for q, f in ((510, 640), (525, 720), (540, 800), (555, 900)): add(q, clack(f), -18, .15 * (-1) ** q, "coupe")
W_(573, .5, .3, -20, 0, "sachet"); add(659 - 2 * 30, swell(2.0), -14, 0, "montée"); add(660, boom(2.0, 100, 34), -8, 0, "reprise"); add(661, beans_(1.6, 100), -16, 0, "gerbe de grains"); W_(696, 1.3, .5, -25, (-.6, .6), "reflet")
W_(764, .9, .8, -15, 0, "la fente se referme"); add(769, clack(430, .22), -13, 0, "clac"); add(769, boom(.8, 80, 40), -14, 0, "clac grave"); W_(787, .8, .45, -17, 0, "recul"); add(796, brush(.4), -26, 0, "écriture"); add(840, boom(1.4, 84, 36), -18, 0, "téléphone"); W_(895, .7, .6, -15, (.2, -.2), "volet"); add(900, boom(2.2, 84, 32), -12, 0, "final, signature"); add(921, clack(1180), -24, .15, "arc corail")
fx = sosfiltfilt(butter(2, 28, "high", fs=SR, output="sos"), fx, axis=0)
g = np.ones(N)                           # la musique s'efface légèrement sous les gros contacts
for f in (120, 660): a = int(f / FPS * SR); k = t_(.5); g[a:a + len(k)] *= 1 - .22 * np.exp(-k * 9)
mix = mus * g[:, None] + fx; fo = int(.45 * SR); mix[-fo:] *= np.cos(np.linspace(0, np.pi / 2, fo))[:, None]
sf.write(f"{WORK}/audio/pre.wav", mix * .5, SR, subtype="FLOAT"); sf.write(f"{WORK}/audio/fx.wav", fx, SR, subtype="FLOAT")
ff = lambda af, *o: subprocess.run(["ffmpeg", "-hide_banner", "-y", "-i", f"{WORK}/audio/pre.wav", "-af", af, *o], capture_output=True, text=True).stderr
j = json.loads(re.search(r"\{[^{}]*\}\s*$", ff("loudnorm=I=-14:TP=-1.5:LRA=11:print_format=json", "-f", "null", "-")).group())
gain = -14 - float(j["input_i"]); ff(f"volume={gain}dB,alimiter=limit=0.80:attack=2:release=60:level=0,aresample=48000", "-c:a", "pcm_s24le", f"{WORK}/audio/mix.wav")
print("LUFS avant", j["input_i"], "gain %.1f dB" % gain, "crête avant", j["input_tp"])
print(subprocess.run(f"ffmpeg -hide_banner -nostats -i {WORK}/audio/mix.wav -af ebur128=peak=true -f null - 2>&1 | tail -14", shell=True, capture_output=True, text=True).stdout)
for c in cues: print(*c, sep="\t", file=open(f"{WORK}/audio/cues.tsv", "a" if c != cues[0] else "w"))
