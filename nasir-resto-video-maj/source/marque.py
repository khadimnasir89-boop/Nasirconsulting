# Découpe le logo en deux calques (forme, nom) ; le rond est dessiné par le film. marque.py dossier_svg : à relancer si le logo change.
import re, sys, json, subprocess
D = sys.argv[1]; O = '/root/v/marque/'; J = []
for s in ('couleur', 'fond-sombre'):
    t = open(f'{D}/terangascan-logo-horizontal-{s}.svg').read(); t = re.sub(r'<metadata>.*?</metadata>', '', t, flags=re.S); vb = re.search(r'viewBox="([^"]+)"', t)[1]
    p = re.findall(r'<path[^>]*>', t); c = re.search(r'<circle[^>]*>', t)[0]; p = [x if x.endswith('/>') else x[:-1]+'/>' for x in p]; assert len(p) == 2
    for n, q in (('forme', p[0]), ('nom', p[1])): J.append([f'{O}{s}-{n}.png', f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}" width="2400" style="display:block">{q}</svg>', vb])
    open(f'{O}{s}.svg', 'w').write(f'<svg xmlns="http://www.w3.org/2000/svg" viewBox="{vb}">{p[0]}{c if c.endswith("/>") else c[:-1]+"/>"}{p[1]}</svg>')
g = lambda k: re.search(k+r'="([^"]+)"', c)[1]; json.dump(dict(vb=[float(x) for x in vb.split()], cx=float(g('cx')), cy=float(g('cy')), r=float(g(' r')), col=g('fill')), open(O+'marque.json', 'w'))
js = "const {chromium}=require('playwright');(async()=>{const b=await chromium.launch();for(const [o,s,v] of "+json.dumps(J)+"){const h=Math.ceil(2400*v.split(' ')[3]/v.split(' ')[2]);const p=await b.newPage({viewport:{width:2400,height:h}});await p.setContent('<body style=margin:0>'+s);await p.screenshot({path:o,omitBackground:true});await p.close()}await b.close()})()"
subprocess.run(['node', '-e', js], check=True)
