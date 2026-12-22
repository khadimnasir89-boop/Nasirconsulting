# Mixe musique et bruitages : la musique s'efface légèrement sous les sons importants, puis limiteur.
import numpy as np, soundfile as sf, sys, subprocess, re
from scipy.signal import butter, sosfilt
F = sys.argv[1]; SR = 48000; N = int(1396/30*SR)
m, _ = sf.read(F+'/audio/musique.wav'); s, _ = sf.read(F+'/audio/sons.wav'); fit = lambda x: np.vstack([x[:N], np.zeros((max(0, N-len(x)), 2))])
m, s = fit(m), fit(s)
lp = lambda x, f: sosfilt(butter(1, f/(SR/2), output='sos'), x)
e = np.sqrt(np.maximum(lp((s**2).mean(1), 12), 0)); duck = 10**(-np.clip((20*np.log10(e+1e-6)+30)/18, 0, 1)*2.6/20)
t = np.arange(N)/SR; fin = np.clip((N/SR-.02-t)/.9, 0, 1)**1.5
GM, GS = float(sys.argv[2]) if len(sys.argv) > 2 else 0, float(sys.argv[3]) if len(sys.argv) > 3 else 0
x = (m*10**(GM/20)*duck[:, None]+s*10**(GS/20))*fin[:, None]
sf.write(F+'/audio/brut.wav', x.astype(np.float32), SR, subtype='FLOAT')
def mesure(p):
    o = subprocess.run(['ffmpeg', '-hide_banner', '-nostats', '-i', p, '-af', 'ebur128=peak=true', '-f', 'null', '-'], capture_output=True, text=True).stderr; o = o[o.rindex('Summary'):]
    return float(re.search(r'I:\s+(-?[\d.]+)', o)[1]), float(re.search(r'Peak:\s+(-?[\d.]+)', o)[1]), float(re.search(r'LRA:\s+(-?[\d.]+)', o)[1])
I, P, L = mesure(F+'/audio/brut.wav'); g = -14.3-I
for _ in range(3):
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', F+'/audio/brut.wav', '-af', f'volume={g}dB,aresample=192000,alimiter=limit=0.82:attack=3:release=80:level=false,aresample=48000', '-c:a', 'pcm_s24le', F+'/audio/master.wav'], check=True); A = mesure(F+'/audio/master.wav'); g += -14.3-A[0]
print('brut', I, P, L, '| master', *A)
for a, b in ((0, 4.6), (4.6, 9.2), (9.23, 11), (11, 16), (16, 20), (19, 21), (23.6, 28.3), (28.3, 32.3), (32.3, 37), (37, 41.5), (41.5, 46.5)):
    r = lambda y: 20*np.log10(np.sqrt((y[int(a*SR):int(b*SR)]**2).mean())+1e-9); print(f'{a:5.1f}-{b:4.1f}  musique {r(m)+GM:6.1f}  sons {r(s)+GS:6.1f}')
