import json, sys, numpy as np, soundfile as sf; from scipy.signal import resample_poly; from faster_whisper import WhisperModel
m = WhisperModel(sys.argv[2] if len(sys.argv) > 2 else 'small', device='cpu', compute_type='int8', download_root='out/modele')
x, sr = sf.read(sys.argv[1], always_2d=True); x = resample_poly(x.mean(1), 1, sr // 16000).astype('f4'); x /= max(1e-6, np.abs(x).max()); s, i = m.transcribe(x, language='fr', word_timestamps=True, beam_size=5, condition_on_previous_text=False, vad_filter=False)
O = [dict(a=round(w.start, 2), b=round(w.end, 2), m=w.word.strip(), p=round(w.probability, 2)) for q in s for w in q.words]
json.dump(O, open('out/voix_mots.json', 'w'), ensure_ascii=False); print(' '.join(f"{w['m']}[{w['a']}]" for w in O)); print('peu surs :', [(w['m'], w['p']) for w in O if w['p'] < .5])
