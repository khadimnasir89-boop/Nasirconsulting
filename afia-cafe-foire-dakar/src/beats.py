"""Tempo, phase et énergie par temps de la musique."""
import sys, numpy as np, soundfile as sf
from scipy.signal import butter, sosfiltfilt
x, sr = sf.read(sys.argv[1]); m = x.mean(1)
hop = 240
def env(sig):
    n = len(sig) // hop; e = np.sqrt((sig[:n*hop].reshape(n, hop)**2).mean(1)); return e
low = env(sosfiltfilt(butter(4, [35, 130], 'band', fs=sr, output='sos'), m))
hi = env(sosfiltfilt(butter(4, 3000, 'high', fs=sr, output='sos'), m))
flux = lambda e: np.maximum(np.diff(np.log(e + 1e-4), prepend=np.log(e[0] + 1e-4)), 0)
on = flux(low); on2 = flux(hi)
t = np.arange(len(on)) * hop / sr
best = max(((np.abs(np.sum((on+.5*on2) * np.exp(-2j*np.pi*t*b/60))), b) for b in np.arange(90, 150, .05)))
b = best[1]; ph = -np.angle(np.sum(on * np.exp(-2j*np.pi*t*b/60))) / (2*np.pi) * 60 / b % (60/b)
print("bpm %.2f phase %.3f dur %.2f" % (b, ph, len(m)/sr))
per = 60/b
for k in range(int((len(m)/sr - ph)/per/4) + 1):
    a = ph + k*4*per; row = []
    for j in range(4):
        i0, i1 = int((a+j*per)*sr/hop), int((a+(j+1)*per)*sr/hop)
        row.append("%4.0f/%4.0f" % (20*np.log10(low[i0:i1].mean()+1e-6) if i1 <= len(low) and i1>i0 else -99, 20*np.log10(hi[i0:i1].mean()+1e-6) if i1<=len(hi) and i1>i0 else -99))
    print("bar %2d  %6.2fs " % (k, a), "  ".join(row))
