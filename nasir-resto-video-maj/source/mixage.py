# Mixage : la musique s'efface un peu sous les sons importants, puis -14 LUFS et crête sous -1 dBTP
import numpy as np, soundfile as sf, sys, subprocess, re
from scipy.signal import butter, sosfilt
A = '/root/v/a'; SR = 48000; N = int(1470/30*SR); m = sf.read(A+'/musique.wav')[0]; s = sf.read(A+'/sons.wav')[0]
fit = lambda x: np.vstack([x[:N], np.zeros((max(0, N-len(x)), 2))]); m, s = fit(m), fit(s); lp = lambda x, f: sosfilt(butter(1, f/(SR/2), output='sos'), x)
GM, GS = float(sys.argv[1]), float(sys.argv[2]); m = m*10**(GM/20); s = s*10**(GS/20); e = np.sqrt(np.maximum(lp((s**2).mean(1), 10), 0)); duck = 10**(-np.clip((20*np.log10(e+1e-6)+32)/16, 0, 1)*3.2/20)
t = np.arange(N)/SR; fin = np.clip((N/SR-.02-t)/1.1, 0, 1)**1.4; x = (m*duck[:, None]+s)*fin[:, None]; sf.write(A+'/brut.wav', x.astype(np.float32), SR, subtype='FLOAT')
def mesure(p):
    o = subprocess.run(['ffmpeg', '-hide_banner', '-nostats', '-i', p, '-af', 'ebur128=peak=true', '-f', 'null', '-'], capture_output=True, text=True).stderr; o = o[o.rindex('Summary'):]; return [float(re.search(k+r':\s+(-?[\d.]+)', o)[1]) for k in ('I', 'Peak', 'LRA')]
g = -14.2-mesure(A+'/brut.wav')[0]
for _ in range(4):
    subprocess.run(['ffmpeg', '-v', 'error', '-y', '-i', A+'/brut.wav', '-af', f'volume={g}dB,aresample=192000,alimiter=limit=0.80:attack=3:release=90:level=false,aresample=48000', '-c:a', 'pcm_s24le', A+'/master.wav'], check=True); M = mesure(A+'/master.wav'); g += -14.2-M[0]
print('master (LUFS, crête, LRA)', M, 'gain', round(g, 1))
r = lambda y, a, b: 20*np.log10(np.sqrt((y[int(a/30*SR):int(b/30*SR)]**2).mean())+1e-9)
for a, b in ((0, 60), (60, 180), (180, 300), (300, 480), (480, 570), (570, 660), (660, 750), (750, 840), (840, 885), (885, 960), (960, 1035), (1035, 1200), (1200, 1260), (1260, 1320), (1320, 1470)): print(f'{a:5d}-{b:<5d} musique {r(m, a, b):6.1f}  sons {r(s, a, b):6.1f}')
