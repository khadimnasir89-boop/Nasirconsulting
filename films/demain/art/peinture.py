"""Les peintures du car : fonds, motifs, lettres. Dessin vectoriel, trois couches (fond, final, ordre d'apparition)."""
import math, random, pathlib, subprocess, json
H = pathlib.Path(__file__).parent; K = 611.
J, B, W, R, V, N, C = '#F7AE0A', '#1540A8', '#FFF6E6', '#E63A2E', '#0E8F4C', '#0E1330', '#56B4E6'
def pt(r, a): return f'{r*math.cos(a):.1f},{r*math.sin(a):.1f}'
def petale(r0, r1, w, a): c, s = math.cos(a), math.sin(a); p = lambda x, y: f'{x*c-y*s:.1f} {x*s+y*c:.1f}'; m = (r0 + r1) / 2; return f'M{p(r0,0)} C{p(m-(r1-r0)*.1,-w)} {p(r1-(r1-r0)*.12,-w*.9)} {p(r1,0)} C{p(r1-(r1-r0)*.12,w*.9)} {p(m-(r1-r0)*.1,w)} {p(r0,0)}Z'
class A:
    def __init__(s): s.c, s.o = [], []
    def col(s, x): s.c.append(x)
    def ordre(s, x, y, r, a=.25, b=.75): i = len(s.o); s.o.append(f'<radialGradient id="g{i}"><stop offset="0" stop-color="rgb({int(a*255)},0,0)"/><stop offset="1" stop-color="rgb({int(b*255)},0,0)"/></radialGradient><circle cx="{x:.0f}" cy="{y:.0f}" r="{r*1.15:.0f}" fill="url(#g{i})"/>')
    def rosace(s, x, y, r, n=12, c=(W, R, J, B, V), t0=0., o=(.2, .6)):
        g = f'<g transform="translate({x:.1f} {y:.1f})"><circle r="{r*1.0:.1f}" fill="{N}"/><circle r="{r*.96:.1f}" fill="{c[0]}"/>'
        g += ''.join(f'<path d="{petale(r*.34,r*.93,r*.17*12/n,t0+2*math.pi*k/n)}" fill="{c[1] if k%2 else c[3]}" stroke="{N}" stroke-width="{r*.02:.1f}"/>' for k in range(n))
        g += f'<circle r="{r*.45:.1f}" fill="{N}"/><circle r="{r*.42:.1f}" fill="{c[2]}"/>' + ''.join(f'<path d="{petale(r*.10,r*.39,r*.085,t0+2*math.pi*(k+.5)/8)}" fill="{c[4]}"/>' for k in range(8)) + f'<circle r="{r*.13:.1f}" fill="{c[1]}" stroke="{c[0]}" stroke-width="{r*.035:.1f}"/>'
        g += ''.join(f'<circle cx="{pt(r*.86,t0+2*math.pi*(k+.5)/n).split(",")[0]}" cy="{pt(r*.86,t0+2*math.pi*(k+.5)/n).split(",")[1]}" r="{r*.035:.1f}" fill="{c[4]}"/>' for k in range(n)) + '</g>'; s.col(g); s.ordre(x, y, r, *o)
    def liane(s, x0, x1, y, amp, ond, c=W, f=(R, J, C), ep=7, sg=1):
        n = max(1, round((x1 - x0) / ond)); L = (x1 - x0) / n; d = f'M{x0:.1f} {y:.1f}'
        for k in range(n): a = amp * (1 if k % 2 else -1) * sg; d += f' C{x0+L*(k+.35):.1f} {y+a*1.3:.1f} {x0+L*(k+.65):.1f} {y+a*1.3:.1f} {x0+L*(k+1):.1f} {y:.1f}'
        s.col(f'<path d="{d}" fill="none" stroke="{N}" stroke-width="{ep*1.7}" stroke-linecap="round"/><path d="{d}" fill="none" stroke="{c}" stroke-width="{ep}" stroke-linecap="round"/>')
        for k in range(n):
            a = amp * (1 if k % 2 else -1) * sg; xm = x0 + L * (k + .5)
            for q, w in ((.28, -.7), (.72, .7)): s.col(f'<path transform="translate({x0+L*(k+q):.1f} {y+a*.72:.1f}) scale({amp/60:.2f})" d="{petale(4,52,15,math.atan2(-a,L*.25*(1 if w>0 else -1)))}" fill="{V}" stroke="{W}" stroke-width="2.5"/>')
            r = amp * .30; s.col(f'<g transform="translate({xm:.1f} {y-a*.12:.1f})">' + ''.join(f'<circle cx="{r*.8*math.cos(t*math.pi/3):.1f}" cy="{r*.8*math.sin(t*math.pi/3):.1f}" r="{r*.46:.1f}" fill="{f[k%len(f)]}" stroke="{N}" stroke-width="1.5"/>' for t in range(6)) + f'<circle r="{r*.42:.1f}" fill="{W}"/></g>')
    def frise(s, x0, x1, y, h, c=(R, W), n=None):
        n = n or max(1, round((x1 - x0) / (h * 1.1))); L = (x1 - x0) / n; s.col(''.join(f'<path d="M{x0+L*k:.1f} {y+h:.1f}L{x0+L*(k+.5):.1f} {y:.1f}L{x0+L*(k+1):.1f} {y+h:.1f}Z" fill="{c[k%len(c)]}"/>' for k in range(n)))
    def losanges(s, x0, x1, y, h, c=(R, B, V)):
        n = max(1, round((x1 - x0) / (h * 1.35))); L = (x1 - x0) / n
        for k in range(n): x = x0 + L * (k + .5); s.col(f'<path d="M{x-L*.46:.1f} {y:.1f}L{x:.1f} {y-h/2:.1f}L{x+L*.46:.1f} {y:.1f}L{x:.1f} {y+h/2:.1f}Z" fill="{c[k%len(c)]}"/><circle cx="{x:.1f}" cy="{y:.1f}" r="{h*.11:.1f}" fill="{W}"/>')
    def points(s, x0, x1, y, r, pas, c=W): n = max(1, round((x1 - x0) / pas)); s.col(''.join(f'<circle cx="{x0+(x1-x0)*(k+.5)/n:.1f}" cy="{y:.1f}" r="{r}" fill="{c}"/>' for k in range(n)))
    def etoile(s, x, y, r, c=J, n=5): p = ' '.join(pt(r if k % 2 == 0 else r * .42, -math.pi / 2 + k * math.pi / n) for k in range(2 * n)); s.col(f'<polygon transform="translate({x:.1f} {y:.1f})" points="{p}" fill="{c}" stroke="{N}" stroke-width="{r*.07:.1f}" stroke-linejoin="round"/>')
    def oeil(s, x, y, r, m=1):
        s.col(f'<g transform="translate({x:.1f} {y:.1f}) scale({m} 1)"><path d="M{-r*1.5} {r*.1}C{-r*.6} {-r*.95} {r*.6} {-r*.95} {r*1.5} {r*.05}C{r*.6} {r*.85} {-r*.6} {r*.85} {-r*1.5} {r*.1}Z" fill="{W}" stroke="{N}" stroke-width="{r*.11}"/><circle r="{r*.58}" fill="{B}" stroke="{N}" stroke-width="{r*.06}"/><circle r="{r*.30}" fill="{N}"/><circle cx="{-r*.2}" cy="{-r*.2}" r="{r*.13}" fill="#fff"/><path d="M{-r*1.6} {-r*.28}C{-r*.6} {-r*1.45} {r*.6} {-r*1.45} {r*1.6} {-r*.35}" fill="none" stroke="{N}" stroke-width="{r*.17}" stroke-linecap="round"/></g>'); s.ordre(x, y, r * 1.6, .35, .7)
    def cadre(s, x, y, w, h, r, c, e): s.col(f'<rect x="{x-w:.1f}" y="{y-h:.1f}" width="{2*w:.1f}" height="{2*h:.1f}" rx="{r:.1f}" fill="none" stroke="{c}" stroke-width="{e}"/>')
    def lettres(s, x, y, t, h, l=None, c=W, o=R, f='Shrikhand', a=.72, b=.98):
        L = f' textLength="{l:.0f}" lengthAdjust="spacingAndGlyphs"' if l else ''; k = f'x="{x:.1f}" text-anchor="middle" font-family="{f}" font-size="{h:.0f}"{L}'
        s.col(f'<text {k} y="{y+h*.055:.1f}" dx="{h*.05:.1f}" fill="{N}" stroke="{N}" stroke-width="{h*.10:.1f}" stroke-linejoin="round">{t}</text><text {k} y="{y+h*.035:.1f}" dx="{h*.03:.1f}" fill="{o}" stroke="{o}" stroke-width="{h*.06:.1f}" stroke-linejoin="round">{t}</text><text {k} y="{y:.1f}" fill="{c}" stroke="{N}" stroke-width="{h*.018:.1f}">{t}</text>')
        w = l or h * len(t) * .6; s.o.append(f'<linearGradient id="t{len(s.o)}"><stop offset="0" stop-color="rgb({int(a*255)},0,0)"/><stop offset="1" stop-color="rgb({int(b*255)},0,0)"/></linearGradient><rect x="{x-w/2-20:.0f}" y="{y-h*.95:.0f}" width="{w+40:.0f}" height="{h*1.25:.0f}" fill="url(#t{len(s.o)})"/>')
def cote(sens):
    """sens=1 : avant a droite (flanc droit) ; -1 : avant a gauche (flanc gauche)"""
    Wd, Hd = 4096, 1430; a = A(); X = (lambda z: Wd / 2 - z * K) if sens > 0 else (lambda z: Wd / 2 + z * K); Y = lambda y: Hd - (y + .02) * K; x0, x1 = 0, Wd
    f = f'<rect width="{Wd}" height="{Hd}" fill="{J}"/><rect y="{Y(1.165):.0f}" width="{Wd}" height="{(1.165-.44)*K:.0f}" fill="{B}"/><rect y="{Y(2.33):.0f}" width="{Wd}" height="{(2.33-2.045)*K:.0f}" fill="{W}"/>'
    for y, h, c in ((1.165, .040, R), (.44, .034, R), (2.045, .030, B)): a.col(f'<rect y="{Y(y)-h*K/2:.1f}" width="{Wd}" height="{h*K:.1f}" fill="{c}"/>')
    for y, c in ((1.128, W), (.478, W)): a.col(f'<rect y="{Y(y)-5:.1f}" width="{Wd}" height="10" fill="{c}"/>')
    a.points(0, Wd, Y(1.088), 7, 34, J); a.points(0, Wd, Y(.518), 7, 34, J); a.frise(0, Wd, Y(.415), .085 * K, (R, B, V)); a.points(0, Wd, Y(.285), 6, 40, B); a.losanges(0, Wd, Y(2.15), .135 * K); a.frise(0, Wd, Y(2.025), .055 * K, (B, J))
    # panneau bleu : rosaces, lianes, lettres
    for z, r in ((-2.72, .20), (-1.10, .0), (2.72, .235)):
        if r: a.rosace(X(z), Y(.80), r * K, 14 if r > .21 else 12)
    a.lettres(X(-.02), Y(.665), 'VOTRE MARQUE', .40 * K, 2.42 * K)
    for z0, z1 in ((-1.42, -1.30), ): pass
    a.etoile(X(-1.36), Y(.80), .085 * K, J); a.etoile(X(1.32), Y(.80), .085 * K, J)
    for z in (-1.98, 1.90):                                          # au-dessus des anneaux : rayons
        for k in range(13): t = math.pi * (k + .5) / 13; r0, r1 = .555 * K, (.70 if k % 2 else .64) * K; cx, cy = X(z), Y(.06); a.col(f'<path d="M{cx+r0*math.cos(t-.05):.1f} {cy-r0*math.sin(t-.05):.1f}L{cx+r1*math.cos(t):.1f} {cy-r1*math.sin(t):.1f}L{cx+r0*math.cos(t+.05):.1f} {cy-r0*math.sin(t+.05):.1f}Z" fill="{J if k%2 else W}"/>')
        a.col(f'<circle cx="{X(z):.1f}" cy="{Y(.06):.1f}" r="{.525*K:.1f}" fill="none" stroke="{R}" stroke-width="16"/><circle cx="{X(z):.1f}" cy="{Y(.06):.1f}" r="{.546*K:.1f}" fill="none" stroke="{W}" stroke-width="7"/>')
    # zone des vitres : cadres et fleurs entre les vitres
    for z, w in ((-.98, .33), (-.20, .33), (.62, .33), (1.42, .33), (2.22, .33)): a.cadre(X(z), Y(1.62), (w + .030) * K, .345 * K, 66, B, 15); a.cadre(X(z), Y(1.62), (w + .052) * K, .367 * K, 78, W, 7)
    for z in (-.59, .21, 1.02, 1.82):
        for y, c in ((1.62, R), (1.43, V), (1.81, V)): a.col(f'<path d="M{X(z)-13:.1f} {Y(y):.1f}L{X(z):.1f} {Y(y)-40:.1f}L{X(z)+13:.1f} {Y(y):.1f}L{X(z):.1f} {Y(y)+40:.1f}Z" fill="{c}"/>')
    a.oeil(X(-2.62), Y(1.33), .085 * K, sens); a.rosace(X(2.80), Y(1.62), .15 * K, 10); a.liane(X(-1.52), X(-2.20), Y(1.235), 14, 95, V, ep=4) if sens < 0 else a.liane(X(-2.20), X(-1.52), Y(1.235), 14, 95, V, ep=4)
    a.points(0, Wd, Y(1.215), 5, 30, B); a.points(0, Wd, Y(.12), 6, 46, R); return Wd, Hd, f, a
def avant():
    Wd, Hd = 1344, 1528; a = A(); X = lambda x: Wd / 2 + x * K; Y = lambda y: Hd - y * K; f = f'<rect width="{Wd}" height="{Hd}" fill="{J}"/><rect y="{Y(1.10):.0f}" width="{Wd}" height="{.70*K:.0f}" fill="{B}"/><rect y="{Y(2.5):.0f}" width="{Wd}" height="{.37*K:.0f}" fill="{W}"/>'
    for y, h, c in ((1.105, .04, R), (.40, .034, R)): a.col(f'<rect y="{Y(y)-h*K/2:.1f}" width="{Wd}" height="{h*K:.1f}" fill="{c}"/>')
    a.points(0, Wd, Y(1.055), 7, 34, J); a.points(0, Wd, Y(.45), 7, 34, J); a.frise(0, Wd, Y(.38), .085 * K, (R, B, V)); a.losanges(0, Wd, Y(2.17), .11 * K)
    a.liane(X(-.42), X(.42), Y(.975), 17, 110, W, ep=5)
    for s in (-1, 1):
        a.col(f'<circle cx="{X(.665*s):.1f}" cy="{Y(.70):.1f}" r="{.235*K:.1f}" fill="{R}"/><circle cx="{X(.665*s):.1f}" cy="{Y(.70):.1f}" r="{.222*K:.1f}" fill="{W}"/>'); [a.col(f'<path transform="translate({X(.665*s):.1f} {Y(.70):.1f})" d="{petale(.17*K,.219*K,9,2*math.pi*k/20)}" fill="{B if k%2 else R}"/>') for k in range(20)]
        a.etoile(X(.93 * s), Y(1.22), .045 * K, R); a.etoile(X(0), Y(1.21), .045 * K, V)
        a.cadre(X(.455 * s), Y(1.60), .43 * K, .37 * K, 60, B, 14)
    a.points(0, Wd, Y(1.165), 5, 30, B); a.col(f'<rect x="{X(-.42):.0f}" y="{Y(.875):.0f}" width="{.84*K:.0f}" height="{.35*K:.0f}" rx="34" fill="none" stroke="{J}" stroke-width="12"/>'); return Wd, Hd, f, a
def arriere():
    Wd, Hd = 1344, 1528; a = A(); X = lambda x: Wd / 2 + x * K; Y = lambda y: Hd - y * K; f = f'<rect width="{Wd}" height="{Hd}" fill="{J}"/><rect y="{Y(1.165):.0f}" width="{Wd}" height="{.725*K:.0f}" fill="{B}"/><rect y="{Y(2.5):.0f}" width="{Wd}" height="{.455*K:.0f}" fill="{W}"/>'
    for y, h, c in ((1.165, .04, R), (.44, .034, R), (2.045, .03, B)): a.col(f'<rect y="{Y(y)-h*K/2:.1f}" width="{Wd}" height="{h*K:.1f}" fill="{c}"/>')
    a.points(0, Wd, Y(1.12), 7, 34, J); a.points(0, Wd, Y(.49), 7, 34, J); a.frise(0, Wd, Y(.415), .085 * K, (R, B, V)); a.losanges(0, Wd, Y(2.15), .135 * K); a.rosace(X(-.45), Y(.80), .24 * K, 14); a.rosace(X(.45), Y(.80), .24 * K, 14)
    for s in (-1, 1): a.cadre(X(.44 * s), Y(1.58), .36 * K, .36 * K, 60, B, 14); a.etoile(X(.93 * s), Y(1.58), .05 * K, R)
    return Wd, Hd, f, a
def toit():
    Wd, Hd = 4096, 1344; a = A(); f = f'<rect width="{Wd}" height="{Hd}" fill="{W}"/>'
    for y in (.09, .91): a.losanges(0, Wd, Hd * y, 80); 
    a.col(f'<rect x="0" y="{Hd*.16:.0f}" width="{Wd}" height="{Hd*.68:.0f}" fill="{B}"/>'); [a.rosace(400 + k * 660, Hd / 2, 250, 14) for k in range(6)]; a.points(0, Wd, Hd * .19, 9, 44, J); a.points(0, Wd, Hd * .81, 9, 44, J); return Wd, Hd, f, a
def ecrire():
    T = [cote(1), cote(-1), avant(), arriere(), toit()]; noms = ['droite', 'gauche', 'avant', 'arriere', 'toit']; css = ''.join(f"@font-face{{font-family:'{n}';src:url('file://{H.parent}/fonts/{f}')}}" for n, f in (('Shrikhand', 'Shrikhand-Regular.ttf'), ('Lilita', 'LilitaOne-Regular.ttf')))
    for n, (w, h, f, a) in zip(noms, T):
        o0 = '<rect width="100%" height="100%" fill="rgb(90,0,0)"/>'
        for c, s in (('fond', f), ('final', f + ''.join(a.c)), ('ordre', o0 + ''.join(a.o))): (H / f'{n}_{c}.html').write_text(f'<!doctype html><meta charset=utf8><style>{css}body{{margin:0}}svg{{display:block}}</style><svg xmlns="http://www.w3.org/2000/svg" width="{w}" height="{h}" viewBox="0 0 {w} {h}">{s}</svg>')
    (H / 'liste.json').write_text(json.dumps([[f'{n}_{c}', w, h] for n, (w, h, _, _) in zip(noms, T) for c in ('fond', 'final', 'ordre')]))
if __name__ == '__main__': ecrire()
