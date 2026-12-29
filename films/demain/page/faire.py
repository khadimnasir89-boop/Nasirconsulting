"""La page « Votre marque » : une version complete, une version nue (photo seule) pour y entrer."""
import json, pathlib; H = pathlib.Path(__file__).parent; F = H.parent / 'fonts'
css = f"""@font-face{{font-family:Archivo;src:url('file://{F}/archivo.ttf');font-stretch:62% 125%}}@font-face{{font-family:Manrope;src:url('file://{F}/manrope.ttf');font-weight:400 800}}@font-face{{font-family:Shrik;src:url('file://{F}/Shrikhand-Regular.ttf')}}
*{{box-sizing:border-box;margin:0}}body{{width:900px;height:1640px;background:#FFF9EE;font-family:Manrope;color:#1b2247;overflow:hidden;position:relative}}
header{{position:absolute;inset:0 0 auto 0;height:132px;background:#FFF9EE;display:flex;align-items:center;justify-content:space-between;padding:0 48px;z-index:3}}
.lg{{font:54px Shrik;color:#1540A8}}.mn{{width:58px;height:40px;display:flex;flex-direction:column;justify-content:space-between}}.mn i{{height:7px;border-radius:4px;background:#1b2247}}
.ph{{position:absolute;left:0;top:132px;width:900px;height:1180px;background:url('file://{H.parent}/out/photo.png') center/900px 1180px}}
.v{{position:absolute;left:0;top:132px;width:900px;height:1180px;background:linear-gradient(180deg,rgba(16,24,63,.0) 45%,rgba(16,24,63,.78))}}
h1{{position:absolute;left:48px;top:985px;font:800 86px/1.0 Archivo;font-stretch:108%;color:#fff;letter-spacing:-1px}}
.b{{position:absolute;left:48px;top:1186px;width:372px;height:94px;border-radius:47px;background:#E8453C;color:#fff;font:800 38px Manrope;display:flex;align-items:center;justify-content:center}}
.g{{position:absolute;left:48px;top:1352px;width:804px;display:flex;gap:24px}}.g div{{flex:1;height:176px;border-radius:26px;overflow:hidden;position:relative;color:#fff;font:800 32px Manrope;padding:24px}}
.g .x{{position:absolute;right:-46px;bottom:-46px;width:156px;height:156px}}
.p{{position:absolute;left:48px;top:1562px;font:700 34px Manrope;color:#1b2247;display:flex;align-items:center;gap:16px}}.p i{{width:22px;height:22px;border-radius:50%;background:#1FA463;box-shadow:0 0 0 8px rgba(31,164,99,.22)}}"""
fleur = lambda a, b: '<svg class="x" viewBox="-50 -50 100 100"><circle r="50" fill="%s"/>%s<circle r="13" fill="%s"/></svg>' % (a, ''.join(f'<ellipse rx="8" ry="19" cy="-28" transform="rotate({k*30})" fill="{b}"/>' for k in range(12)), b)
page = f"""<header><span class=lg>Votre marque</span><span class=mn><i></i><i></i><i></i></span></header><div class=ph></div><div class=v></div><h1>Partout,<br>à toute heure.</h1><div class=b>Réserver</div>
<div class=g><div style="background:#1540A8">Trajets{fleur('#F7AE0A','#E63A2E')}</div><div style="background:#0E8F4C">Services{fleur('#FFF6E6','#1540A8')}</div><div style="background:#F7AE0A;color:#1b2247">Contact{fleur('#E63A2E','#FFF6E6')}</div></div><div class=p><i></i>En ligne, jour et nuit</div>"""
for n, c in (('page', page), ('page_nue', '<div class=ph></div>')): (H / f'{n}.html').write_text(f'<!doctype html><meta charset=utf8><style>{css}</style>{c}')
(H / 'liste.json').write_text(json.dumps([['page', 900, 1640], ['page_nue', 900, 1640]])); O = H.parent / 'out'
json.dump([(48 + 186) / 900, (1186 + 47) / 1640, 186 / 900, 47 / 1640], open(O / 'bouton.json', 'w')); json.dump([.5, (132 + 590) / 1640, 1180 / 1640], open(O / 'photo.json', 'w'))
