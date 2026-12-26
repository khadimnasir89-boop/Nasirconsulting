"""Place la voix off (Aissatou, ElevenLabs) sur l'image, phrase par phrase, puis écrit :
  out/voix.wav            la piste voix traitée
  src/films/main/voix.json  les sous-titres mot à mot et l'ouverture de la bouche, image par image
Usage : python audio/voix.py"""
import json, re, subprocess, numpy as np, soundfile as sf
from pedalboard import Pedalboard, HighpassFilter, Compressor, PeakFilter, HighShelfFilter, Reverb
SR = 48000; FIN = 1404; FPS = 30
def load(p):
    subprocess.run(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-i', p, '-ac', '1', '-ar', str(SR), p + '.wav'], check=True); a, _ = sf.read(p + '.wav'); return a
A = {1: load('audio/voix/1.mp3'), 2: load('audio/voix/2.mp3')}
# (prise, début, fin dans la prise, place dans le film en secondes, mots [texte, début dans la prise])
S = [
 (1, 1.02, 1.80, .20, [('Combien', 1.08)]),
 (1, 2.88, 3.95, 1.52, [("C'est", 2.944), ('du', 3.08), ('bissap.', 3.2)]),
 (1, 3.98, 5.75, 3.10, [('Ah.', 4.06), ('Comme', 4.84), ('partout.', 5.04)]),
 (1, 5.75, 6.99, 4.75, []), (1, 7.02, 9.56, 5.88, []), (1, 9.56, 11.05, 8.32, []), (1, 11.05, 11.88, 9.86, []), (1, 11.88, 12.93, 11.46, []), (1, 12.93, 13.71, 13.2, []),
 (2, 0.0, 1.15, 14.9, []),
 (2, 1.22, 2.08, 16.2, [('Combien', 1.32)]),
 (2, 2.13, 3.9, 17.5, [("C'est", 2.16), ('la', 2.28), ('recette', 2.4), ('de', 2.76), ('ma', 2.84), ('grand-mère.', 2.96)]),
 (2, 3.9, 4.6, 19.82, [('Ah', 3.968), ('oui', 4.12)]),
 (2, 4.6, 5.58, 20.86, [('Le', 4.68), ('dimanche,', 4.88)]),
 (2, 5.58, 7.6, 21.72, [('toute', 5.6), ('la', 5.8), ('maison', 5.92), ('sentait', 6.24), ("l'hibiscus.", 6.6)]),
 (2, 7.6, 8.77, 23.88, [('Chez', 7.68), ('nous', 7.84), ('aussi…', 8.0)]),
 (2, 8.77, 11.1, 25.45, [('On', 8.787), ('se', 8.88), ('battait', 9.2), ('pour', 9.68), ('le', 9.8), ('dernier', 10.0), ('verre.', 10.4)]),
 (2, 11.1, 12.05, 27.42, [("J'en", 11.12), ('prends', 11.36), ('une.', 11.52)]),
 (2, 12.05, 13.16, 28.40, [('Non.', 12.08), ('Trois.', 12.56)]),
 (2, 13.16, 14.34, 29.48, [('Toute', 13.187), ('la', 13.4), ('caisse', 13.52)]),
 (2, 14.35, 15.48, 30.82, [('Et', 14.377), ('pour', 14.48), ('le', 14.64), ('prix…', 14.8)]),
 (2, 15.48, 16.53, 32.12, [('Peu', 15.507), ('importe', 15.68)]),
 (2, 16.53, 17.96, 33.47, [('Je', 16.549), ('vous', 16.64), ('les', 16.76), ('emballe.', 16.88)]),
 (2, 17.97, 19.42, 34.98, [("C'est", 18.0), ('le', 18.16), ('même', 18.44), ('bissap.', 18.6)]),
 (2, 19.42, 21.01, 36.34, [('Il', 19.44), ('a', 19.6), ('juste', 19.8), ('une', 20.0), ('histoire.', 20.36)]),
 (2, 21.01, 22.35, 38.40, []), (2, 22.35, 24.22, 39.95, []), (2, 24.22, 25.58, 41.72, []), (2, 25.58, 27.58, 43.2, []), (2, 27.58, 28.4, 45.05, []),
]
def creux(a, t, w=.07):                       # le point le plus silencieux autour d'une coupe
    if t <= 0: return 0
    if t >= len(a) / SR - .02: return len(a)
    i0, i1 = int((t - w) * SR), int((t + w) * SR); e = np.convolve(a[i0 - 480:i1 + 480] ** 2, np.ones(480) / 480, 'same')[480:-480]; return i0 + int(e.argmin())
n = int(FIN / FPS * SR); v = np.zeros(n + SR); mots = []; prev = 0
for k, t0, t1, place, ws in S:
    a = A[k]; i, j = creux(a, t0), creux(a, t1); s = a[i:j].copy(); m = min(300, len(s) // 4); s[:m] *= np.linspace(0, 1, m); s[-m:] *= np.linspace(1, 0, m)
    on = np.where(np.convolve(np.abs(s), np.ones(480) / 480, 'same') > .02)[0]; lead = on[0] if len(on) else 0; tail = on[-1] if len(on) else len(s)
    p = int(place * SR); q = p - lead                              # l'attaque du premier mot tombe pile à sa place
    lo = max(0, -q); v[q + lo:q + len(s)] += s[lo:]
    deb, fin = p / SR, (q + tail) / SR
    print(f"{deb:6.2f} > {fin:6.2f}  blanc avant {deb - prev:5.2f}  coupe {20*np.log10(np.abs(a[max(0,i-200):i+200]).max()+1e-6):5.0f} / {20*np.log10(np.abs(a[max(0,j-200):j+200]).max()+1e-6):5.0f} dB  {' '.join(w for w, _ in ws)}"); prev = fin
    off = ws[0][1] if ws else 0
    for w, t in ws: mots.append((w, deb + (t - off), fin))
v = v[:n]
v = Pedalboard([HighpassFilter(95), PeakFilter(260, -2, .9), PeakFilter(3200, 2.2, .8), HighShelfFilter(9000, 1.5), Compressor(-22, 3, 4, 90)])(v.astype(np.float32), SR)
room = Pedalboard([HighpassFilter(300), Reverb(room_size=.18, damping=.7, wet_level=1, dry_level=0)])(np.stack([v, v]), SR)
out = np.stack([v, v]) + room * .07; sf.write('out/voix.wav', out.T, SR, subtype='FLOAT')
# bouche : le volume de la voix, 60 fois par seconde
e = np.sqrt(np.convolve(v ** 2, np.ones(960) / 960, 'same')); g = e[::SR // 60]; g = np.clip(g / np.percentile(g[g > g.max() * .1], 88), 0, 1) ** .8
# sous-titres : les mêmes mots, à l'heure exacte où ils sont dits
CAPS = [(38, 'Combien ?', 'client'), (88, "C'est du bissap.", 'vendeuse'), (136, 'Ah. Comme partout.', 'client'), (518, 'Combien ?', 'client'), (None, "C'est la recette", 'vendeuse'), (588, 'de ma grand-mère.', 'vendeuse'),
 (618, 'Ah oui ?', 'client'), (None, 'Le dimanche,', 'vendeuse'), (None, 'toute la maison', 'vendeuse'), (709, "sentait l'hibiscus.", 'vendeuse'), (758, 'Chez nous aussi…', 'client'), (None, 'On se battait', 'vendeuse'), (819, 'pour le dernier verre.', 'vendeuse'),
 (849, "J'en prends une.", 'client'), (879, 'Non. Trois.', 'client'), (919, 'Toute la caisse !', 'client'), (959, 'Et pour le prix…', 'vendeuse'), (999, 'Peu importe !', 'client'), (1039, 'Je vous les emballe.', 'vendeuse'),
 (None, "C'est le même bissap.", 'off'), (1129, 'Il a juste une histoire.', 'off')]
caps = []; i = 0
for b, t, who in CAPS:
    w = []; fin = 0
    for x in t.split(' '):
        if re.fullmatch(r'[?!]', x): w.append(round(w[-1] + 3, 1)); continue
        assert mots[i][0] == x, (mots[i], x); w.append(round(mots[i][1] * FPS, 1)); fin = mots[i][2] * FPS; i += 1
    caps.append(dict(a=int(w[0]) - 1, b=b, t=t, who=who, w=w, fin=round(fin, 1)))
for k, c in enumerate(caps):
    if c['b'] is None: c['b'] = caps[k + 1]['a'] + 1
assert i == len(mots)
json.dump(dict(caps=caps, bouche=[round(float(x), 2) for x in g]), open('src/films/main/voix.json', 'w'), ensure_ascii=False)
for c in caps: print(c['a'], c['b'], round((c['b'] - c['a']) / 30, 2), 's', c['t'])
