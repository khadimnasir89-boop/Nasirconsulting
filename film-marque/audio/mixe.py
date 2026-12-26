"""Mélange la musique et la voix : la musique s'efface sous chaque phrase. Usage : python audio/mixe.py <musique.wav> <sortie.wav>"""
import sys, subprocess, numpy as np, soundfile as sf, pyloudnorm as pyln
db = lambda x: 10 ** (x / 20)
m, sr = sf.read(sys.argv[1]); v, _ = sf.read('out/voix.wav'); n = min(len(m), len(v)); m, v = m[:n], v[:n]
L = pyln.Meter(sr)
v = v * db(-15.5 - L.integrated_loudness(v)); m = m * db(-17.5 - L.integrated_loudness(m))
e = np.abs(v).max(1); w = int(.01 * sr); e = e[: n // w * w].reshape(-1, w).max(1) > .015
g = np.zeros(len(e)); x = 0.                                   # 0 : musique pleine, 1 : effacée
for i in range(len(e)):
    on = e[i:i + 9].any()                                      # la baisse commence juste avant le mot
    x += (1 - x) * .16 if on else -x * .032; g[i] = x
g = np.interp(np.arange(n), np.arange(len(g)) * w, g); mix = m * db(-9.5 * g)[:, None] + v
mix *= db(-14.5 - L.integrated_loudness(mix)); sf.write(sys.argv[2] + '.t.wav', mix, sr, subtype='FLOAT')
subprocess.run(['ffmpeg', '-nostdin', '-v', 'error', '-y', '-i', sys.argv[2] + '.t.wav', '-af', 'aresample=192000,alimiter=limit=0.74:attack=2:release=60:level=false,aresample=48000', '-c:a', 'pcm_s24le', sys.argv[2]], check=True)
subprocess.run(['rm', sys.argv[2] + '.t.wav'])
on = np.interp(np.arange(n), np.arange(len(e)) * w, e) > .5; r = lambda a: 20 * np.log10(np.sqrt((a ** 2).mean()) + 1e-9)
print('pendant la voix : voix', round(r(v[on]), 1), 'dB, musique', round(r((m * db(-9.5 * g)[:, None])[on]), 1), 'dB ; part parlée', round(on.mean() * 100), '%')
