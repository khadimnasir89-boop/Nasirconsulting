# Chaque bruitage passe-t-il au-dessus de la musique dans au moins une bande ? (dB, meilleure bande)
import numpy as np, soundfile as sf, sys
F, GS = sys.argv[1], float(sys.argv[2]); SR = 48000
m, _ = sf.read(F+'/audio/musique.wav'); s, _ = sf.read(F+'/audio/sons.wav'); m, s = m.mean(1), s.mean(1)
B = [40, 90, 180, 350, 700, 1400, 2800, 5600, 11000]
def spec(x, t, d=.09):
    i = int(t*SR); w = x[i:i+int(d*SR)]; w = w*np.hanning(len(w)); P = np.abs(np.fft.rfft(w, 8192))**2; f = np.fft.rfftfreq(8192, 1/SR); return np.array([10*np.log10(P[(f >= a) & (f < b)].sum()+1e-9) for a, b in zip(B, B[1:])])
for n, f in (('lampe', 10), ('téléphone', 170), ('lecture', 225), ('éclat', 277), ('titre sort', 326), ('plus 1', 346), ('plus 2', 363), ('plus 3', 398), ('voir', 415), ('envoyer', 450), ('envol', 455), ('reçue', 461), ('ticket', 503), ('cuisine', 561), ('grésil', 590), ('prête', 631), ('clochette', 649), ('servie', 700), ('assiette', 731), ('wave', 916), ('payé', 936), ('montée', 1010), ('carrés', 1118), ('interrupteur', 1176), ('prix', 1200), ('mur', 1217), ('final', 1246), ('code', 1262)):
    d = spec(s, f/30-.005)+GS-spec(m, f/30-.005); k = int(d.argmax()); print(f'{n:13s} {d[k]:6.1f} dB vers {B[k]}-{B[k+1]} Hz')
