import moderngl, numpy as np, pathlib, re
D = pathlib.Path(__file__).parent
def lire(n): return (D / n).read_text().replace('//INCLUDE commun', (D / 'commun.glsl').read_text())
def persp(fy, asp, n=.3, f=9000., jx=0., jy=0.):
    t = 1 / np.tan(fy / 2); return np.array([[t / asp, 0, jx, 0], [0, t, jy, 0], [0, 0, (f + n) / (n - f), 2 * f * n / (n - f)], [0, 0, -1, 0]], 'f8')
def vue(e, c, roll=0., up=(0, 1, 0)):
    e, c = np.asarray(e, float), np.asarray(c, float); f = c - e; f /= np.linalg.norm(f); r = np.cross(f, up); r /= np.linalg.norm(r); u = np.cross(r, f); r, u = r * np.cos(roll) + u * np.sin(roll), u * np.cos(roll) - r * np.sin(roll)
    M = np.eye(4); M[0, :3], M[1, :3], M[2, :3] = r, u, -f; M[:3, 3] = -M[:3, :3] @ e; return M, r, u, f
halton = lambda i, b: sum(((i // b ** k) % b) / b ** (k + 1) for k in range(12))
def mat34(pos, yaw=0., s=1., pitch=0., roll=0.):
    cy, sy, cp, sp, cr, sr = np.cos(yaw), np.sin(yaw), np.cos(pitch), np.sin(pitch), np.cos(roll), np.sin(roll)
    Y = np.array([[cy, 0, sy], [0, 1, 0], [-sy, 0, cy]]); X = np.array([[1, 0, 0], [0, cp, -sp], [0, sp, cp]]); Z = np.array([[cr, -sr, 0], [sr, cr, 0], [0, 0, 1]]); M = np.zeros((3, 4)); M[:, :3] = Y @ X @ Z @ np.diag(np.broadcast_to(s, 3).astype(float)); M[:, 3] = pos; return M
class Geo:
    def __init__(s, E, v, i, prog, ombre=False):
        s.E, s.prog = E, prog; s.tousp = tuple(prog) + (('ombre',) if ombre else ()); s.vb = E.ctx.buffer(np.ascontiguousarray(v, 'f4').tobytes()); s.ib = E.ctx.buffer(np.ascontiguousarray(i, 'i4').tobytes()); s.lots = s.decoupe(v, i, prog); s.cap = 0; s.n = 0; s.vao = None; s.R = float(np.linalg.norm(v[:, :3], axis=1).max())
    def decoupe(s, v, i, prog):
        """triangles ranges par matiere, chacun avec sa variante de programme"""
        L = {}; mt = np.round(np.asarray(v)[np.asarray(i)[:, 0], 8]).astype(int) if len(i) else np.zeros(0, int)
        for p in prog:
            if p in ('ville', 'objet', 'car'): L[p] = [(s.E.variante(p, q), s.E.ctx.buffer(np.ascontiguousarray(np.asarray(i)[mt == q], 'i4').tobytes())) for q in np.unique(mt)]
        return L
    def inst(s, A):
        A = np.ascontiguousarray(A, 'f4').reshape(-1, 20); s.n = len(A)
        if s.n == 0: return
        if s.n > s.cap:
            s.cap = max(16, int(s.n * 1.3)); s.nb = s.E.ctx.buffer(reserve=s.cap * 80, dynamic=True); s.vao = {}
            for p in s.tousp: s.vao[p] = [s.E.ctx.vertex_array(s.E.P[q], [(s.vb, '3f4 3f4 2f4 2f4', 'in_pos', 'in_nrm', 'in_uv', 'in_mat'), (s.nb, '4f4 4f4 4f4 4f4 4f4/i', 'i0', 'i1', 'i2', 'ip', 'ic')], b, skip_errors=True) for q, b in s.lots.get(p, [(p, s.ib)])]
        s.nb.write(A.tobytes())
    def draw(s, p): 
        if s.n and p in s.vao:
            for a in s.vao[p]: a.render(instances=s.n)
def I(M, p=(0, 0, 0, 0), c=(1, 1, 1, 0)): return np.concatenate([np.asarray(M).reshape(-1), p, c])
class Moteur:
    def __init__(E, W=1080, H=1920):
        E.ctx = moderngl.create_standalone_context(backend='egl'); E.W, E.H = W, H; c = E.ctx; E.P = {}; E.src = {}; E.var = {}; E.mem = {}; E.memT = {}; c.enable(moderngl.DEPTH_TEST)
        E.quad = c.buffer(np.array([-1, -1, 3, -1, -1, 3], 'f4').tobytes()); E.coin = c.buffer(np.array([-1, -1, 1, -1, -1, 1, 1, 1], 'f4').tobytes())
        for n, v, f in (('ville', 'inst.vert', 'ville.frag'), ('ciel', 'plein.vert', 'ciel.frag'), ('fond', 'plein.vert', 'fond.frag'), ('lutin', 'lutin.vert', 'lutin.frag'), ('bas', 'plein.vert', 'bas.frag'), ('haut', 'plein.vert', 'haut.frag'), ('final', 'plein.vert', 'final.frag'), ('car', 'car.vert', 'car.frag'), ('objet', 'inst.vert', 'objet.frag'), ('trait', 'trait.vert', 'trait.frag'), ('faisceau', 'plein.vert', 'faisceau.frag')): E.prog(n, v, f)
        E.prog('ombre', None, None, vs='''#version 450
in vec3 in_pos; in vec4 i0; in vec4 i1; in vec4 i2; uniform mat4 VP; void main(){vec4 p=vec4(in_pos,1);gl_Position=VP*vec4(dot(i0,p),dot(i1,p),dot(i2,p),1);}''', fs='#version 450\nvoid main(){}')
        E.prog('halo', None, 'halo.frag', '#version 450\nin vec2 p; out vec2 u; void main(){u=p*.5+.5;gl_Position=vec4(p,1,1);}'); E.vh = c.vertex_array(E.P['halo'], [(E.quad, '2f4', 'p')])
        E.prog('terre', 'inst.vert', 'terre.frag'); E.prog('panneau', 'panneau.vert', 'panneau.frag')
        E.prog('eau', None, 'eau.frag', '''#version 450
in vec2 p; uniform mat4 VP; uniform vec3 cam; out vec3 wp; void main(){wp=vec3(p.x*6000.+cam.x,0.,p.y*6000.+cam.z);gl_Position=VP*vec4(wp,1);}''')
        T = lambda w, h, k=4, d='f2': c.texture((w, h), k, dtype=d); E.T = T
        E.hdr = T(W, H); E.prof = c.depth_texture((W, H)); E.f = c.framebuffer([E.hdr], E.prof); E.fnu = c.framebuffer([E.hdr]); E.faisc = []; E.traits = []; E.mode_fond = 'ciel'; E.nl = 0; E.omb = None; E.om = []; q = 1536
        for k in (11, 12): d = c.depth_texture((q, q)); d.compare_func = '<='; d.filter = (moderngl.LINEAR, moderngl.LINEAR); d.repeat_x = d.repeat_y = False; E.om.append((d, c.framebuffer(depth_attachment=d))); d.use(k)
        E.pxmin = 1.2; E.acc = T(W, H, 4, 'f4'); E.fa = c.framebuffer([E.acc])
        E.rf = T(W // 2, H // 2); E.frf = c.framebuffer([E.rf], c.depth_renderbuffer((W // 2, H // 2))); E.rf.repeat_x = E.rf.repeat_y = False
        E.ldr = c.texture((W, H), 3); E.fl = c.framebuffer([E.ldr]); E.txt = c.texture((W, H), 4); E.sky = T(2048, 1024); E.fs = c.framebuffer([E.sky]); E.sky.repeat_y = False
        E.mips = []; w, h = W, H
        for _ in range(7): w, h = max(w // 2, 2), max(h // 2, 2); a, b = T(w, h), T(w, h); [setattr(t, r, False) for t in (a, b) for r in ('repeat_x', 'repeat_y')]; E.mips.append((a, c.framebuffer([a]), b, c.framebuffer([b])))
        E.hdr.repeat_x = E.hdr.repeat_y = E.acc.repeat_x = E.acc.repeat_y = False; E.lb = None; E.U = {}
        E.prog('copie', 'plein.vert', None, fs='#version 450\nin vec2 u; out vec4 o; uniform sampler2D s; uniform float k; void main(){vec4 c=texture(s,u);if(any(isnan(c))||any(isinf(c)))c=vec4(0);o=min(c,vec4(90.))*k;}')
    def prog(E, n, v, f, vs=None, fs=None):
        a, b = vs or lire(v), fs or lire(f); E.src[n] = (a, b); E.P[n] = E.ctx.program(vertex_shader=a, fragment_shader=b); E.set(n, omS=11, omC=12, omK=0.)
    def plein(E, n):
        k = 'q_' + n
        if not hasattr(E, k): setattr(E, k, E.ctx.vertex_array(E.P[n], [(E.quad, '2f4', 'p')]))
        getattr(E, k).render()
    def variante(E, n, q):
        c = f'{n}#{q}'
        if c not in E.P:
            v, f = E.src[n]; E.P[c] = E.ctx.program(vertex_shader=v, fragment_shader=f.replace('flat in float mat;', f'const float mat={q}.;')); E.var.setdefault(n, []).append(c); E.pose_(c, dict(E.memT, **E.mem.get(n, {})))
        return c
    def set(E, n, **u):
        E.mem.setdefault(n, {}).update(u); E.pose_(n, u)
        for c in E.var.get(n, ()): E.pose_(c, u)
    def pose_(E, n, u):
        p = E.P[n]
        for k, v in u.items():
            if k not in p: continue
            m = p[k]
            if isinstance(v, np.ndarray): m.write(np.ascontiguousarray(v.T if v.ndim == 2 and v.shape == (4, 4) else v, 'f4').tobytes())
            else: m.value = v
    def tous(E, **u):
        E.memT.update(u)
        for d in E.mem.values():
            for k in u: d.pop(k, None)
        for n in E.P: E.pose_(n, u)
    def ciel(E, **u):
        E.ctx.disable(moderngl.DEPTH_TEST); E.set('ciel', **u); E.fnu.use(); E.fs.use(); E.plein('ciel'); E.sky.build_mipmaps(); E.sky.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); E.ctx.enable(moderngl.DEPTH_TEST)
    def lutins(E, A):
        A = np.ascontiguousarray(A, 'f4').reshape(-1, 8); E.nl = len(A)
        if not E.nl: return
        if E.lb is None or E.lb.size < A.nbytes: E.lb = E.ctx.buffer(reserve=max(A.nbytes * 2, 4096), dynamic=True); E.vl = E.ctx.vertex_array(E.P['lutin'], [(E.coin, '2f4', 'q'), (E.lb, '4f4 4f4/i', 'a', 'b')])
        E.lb.write(A.tobytes())
    def lumieres(E, L):
        """L : liste (pos, rayon source, couleur, portee)"""
        p = np.zeros((24, 4), 'f4'); c = np.zeros((24, 4), 'f4')
        for k, (a, r, q, d) in enumerate(L[:24]): p[k] = (*a, r); c[k] = (*q, d)
        E.tous(Lp=p.reshape(-1), Lc=c.reshape(-1), nL=min(len(L), 24))
    def passe(E, geos, fb, V, e, r, u, foc, W, H, miroir, eau=True, extra=None):
        c = E.ctx; fb.use(); c.viewport = (0, 0, W, H); fb.clear(0, 0, 0, 0, depth=1.); E.iVP = np.linalg.inv(V); E.e = e; E.sky.use(0)
        E.tous(VP=V, iVP=E.iVP, cam=tuple(e), clipY=1. if miroir else 0., camR=tuple(r), camU=tuple(u), pxm=E.pxmin * 2 * np.tan(E.fy / 2) / H)
        if miroir: c.enable_direct(0x3000)
        else: c.disable_direct(0x3000)
        for g in geos: 
            for p in g.prog: g.draw(p)
        if eau and not miroir: E.rf.use(1); E.set('eau', refl=1, res=(float(W), float(H)), foc=foc); E.sky.use(0); (setattr(E, 'veau', c.vertex_array(E.P['eau'], [(E.coin, '2f4', 'p')])) if not hasattr(E, 'veau') else None); E.veau.render(moderngl.TRIANGLE_STRIP)
        c.depth_func = '<='; E.fond_z(); c.depth_func = '<'
        c.enable(moderngl.BLEND); c.blend_func = moderngl.ONE, moderngl.ONE; fb.depth_mask = False
        if extra: extra(miroir)
        if E.nl: E.vl.render(moderngl.TRIANGLE_STRIP, instances=E.nl)
        E.dessine_traits()
        fb.depth_mask = True; c.disable_direct(0x3000)
        if E.faisc and not miroir and fb is E.f:
            c.disable(moderngl.DEPTH_TEST); E.fnu.use(); c.viewport = (0, 0, W, H); E.prof.compare_func = ''; E.prof.use(3); E.sky.use(0); E.set('faisceau', prof=3, iVP=E.iVP, cam=tuple(e)); E.plein('faisceau'); c.enable(moderngl.DEPTH_TEST)
        c.disable(moderngl.BLEND)
    def dessine_traits(E):
        for q in E.traits:
            if q['n']: E.set('trait', cT=q['c'], tete=q['tete'], queue=q['queue'], coeur=q['coeur']); q['vao'].render(moderngl.TRIANGLE_STRIP, vertices=q['n'])
    def trait(E, cle, P, r, c=(1., .11, .06), tete=1e9, queue=-1e9, coeur=7., force=1.):
        """ruban de lumiere le long de P (n x 3) ; tete et queue en metres le long du trait"""
        P = np.asarray(P, 'f4'); n = len(P); T = np.gradient(P, axis=0); s = np.concatenate([[0], np.cumsum(np.linalg.norm(np.diff(P, axis=0), axis=1))]); r = np.broadcast_to(np.asarray(r, 'f4'), (n,)); f = np.broadcast_to(np.asarray(force, 'f4'), (n,)); A = np.zeros((2 * n, 10), 'f4')
        for k, g in ((0, -1), (1, 1)): A[k::2, :3] = P; A[k::2, 3:6] = T; A[k::2, 6] = g; A[k::2, 7] = s; A[k::2, 8] = r; A[k::2, 9] = f
        if not hasattr(E, 'bt'): E.bt = {}
        b = E.bt.get(cle)
        if b is None or b[0].size < A.nbytes: vb = E.ctx.buffer(reserve=max(A.nbytes, 8192), dynamic=True); b = E.bt[cle] = (vb, E.ctx.vertex_array(E.P['trait'], [(vb, '3f4 3f4 4f4', 'in_p', 'in_t', 'in_k')]))
        b[0].write(A.tobytes()); q = dict(vao=b[1], n=2 * n, c=tuple(c), tete=float(tete), queue=float(queue), coeur=coeur); E.traits = [x for x in E.traits if x.get('cle') != cle] + [dict(q, cle=cle)]; return s[-1]
    def faisceaux(E, L):
        """L : (origine, rayon, direction, tangente du demi-angle, couleur, portee)"""
        a, d, k = np.zeros((6, 4), 'f4'), np.zeros((6, 4), 'f4'), np.zeros((6, 4), 'f4')
        for i, (o, r, v, t, c, p) in enumerate(L[:6]): v = np.asarray(v, float); a[i] = (*o, r); d[i] = (*(v / np.linalg.norm(v)), t); k[i] = (*c, p)
        E.faisc = L; E.set('faisceau', Ba=a.reshape(-1), Bd=d.reshape(-1), Bc=k.reshape(-1), nB=min(6, len(L)))
    def fond_z(E):
        if E.mode_fond == 'rien': return
        if E.mode_fond == 'halo': E.set('halo', iVP=E.iVP, cam=tuple(E.e)); E.vh.render(); return
        if not hasattr(E, 'vf'): E.prog('fondz', None, 'fond.frag', '#version 450\nin vec2 p; out vec2 u; void main(){u=p*.5+.5;gl_Position=vec4(p,1,1);}'); E.vf = E.ctx.vertex_array(E.P['fondz'], [(E.quad, '2f4', 'p')]); E.tous(**E.U)
        E.set('fondz', iVP=E.iVP, cam=tuple(E.e)); E.vf.render()

    def image(E, cam, geos, N=16, obt=.5, maj=None, avant=None, extra=None, eau=True, expo=1., post=None, texte=None, t=0., dt=1 / 24, demi=1, sortie=True):
        """cam(t) -> (oeil, cible, fov vertical en degres, roulis) ; maj(t) met a jour les objets a l'instant t (en secondes)."""
        c = E.ctx; W, H = E.W, E.H; E.fa.use(); E.fa.clear(); E.skyb = E.sky
        for k in range(N):
            tk = t + ((k + .5) / N - .5) * obt * dt if N > 1 else t
            e, cb, fy, ro, *up = cam(tk); E.fy = np.radians(fy); foc = .5 / np.tan(E.fy / 2); M, r, u, f = vue(e, cb, ro, *up); jx, jy = (halton(k + 1, 2) - .5) * 2.2 / W, (halton(k + 1, 3) - .5) * 2.2 / H
            if N == 1: jx = jy = 0
            Pm = persp(E.fy, W / H, jx=jx, jy=jy); V = Pm @ M; E.tous(T=float(tk), skyT=0); E.cadre = (V, np.asarray(e, float), f)
            if maj: maj(tk)
            if avant and k == 0: avant(tk)
            if E.omb: E.fait_ombres(k, N, t, M)
            if eau and k % 2 == 0:
                R = np.diag([1., -1., 1., 1.]); E.passe(geos, E.frf, V @ R, np.array([e[0], -e[1], e[2]]), r * [1, -1, 1], u * [1, -1, 1], foc, W // 2, H // 2, True, extra=extra)
            E.passe(geos, E.f, V, np.asarray(e, float), r, u, foc, W, H, False, eau=eau, extra=extra)
            c.disable(moderngl.DEPTH_TEST); c.enable(moderngl.BLEND); c.blend_func = moderngl.ONE, moderngl.ONE; E.fa.use(); c.viewport = (0, 0, W, H); E.hdr.use(0); E.set('copie', s=0, k=1. / N); E.plein('copie'); c.disable(moderngl.BLEND); c.enable(moderngl.DEPTH_TEST)
        return E.finir(expo, post or {}, texte) if sortie else None
    def finir(E, expo, post, texte):
        c = E.ctx; c.disable(moderngl.DEPTH_TEST); src = E.acc; q = dict(bloom=.075, sat=1.28, contr=1.32, vign=.55, grain=.035, aberr=.006, blanc=0., omb=(.96, .99, 1.04), lum_=(1.02, 1., .97), img=0.); q.update(post)
        for k, (a, fa, b, fb) in enumerate(E.mips): fa.use(); src.use(0); E.set('bas', s=0, px=(1 / src.width, 1 / src.height), prem=1. if k == 0 else 0.); E.plein('bas'); src = a
        prev = E.mips[-1][0]
        for k in range(len(E.mips) - 2, -1, -1): a, fa, b, fb = E.mips[k]; fb.use(); prev.use(0); a.use(1); E.set('haut', s=0, t=1, px=(1 / prev.width, 1 / prev.height), k=1.); E.plein('haut'); prev = b
        E.fl.use(); E.acc.use(0); prev.use(1)
        if texte is not None: E.txt.write(np.ascontiguousarray(texte, 'u1').tobytes()); E.txt.use(2)
        E.set('final', s=0, b=1, tx=2, texte=1 if texte is not None else 0, expo=expo, res=(float(E.W), float(E.H)), **{**q, 'bloom': q['bloom']}); E.plein('final'); c.enable(moderngl.DEPTH_TEST)
        return np.frombuffer(E.fl.read(components=3, alignment=1), 'u1').reshape(E.H, E.W, 3)[::-1]

    def sonde(E, pos, geos, extra=None, n=128):
        """reflets : la ville vue depuis le car, sur six faces, puis mise a plat"""
        c = E.ctx
        if not hasattr(E, 'atl'):
            E.atl = E.T(3 * n, 2 * n); E.fatl = c.framebuffer([E.atl], c.depth_renderbuffer((3 * n, 2 * n))); E.env = E.T(256, 128); E.fenv = c.framebuffer([E.env]); E.env.repeat_y = False
            E.prog('plat', 'plein.vert', None, fs="""#version 450
in vec2 u; out vec4 o; uniform sampler2D s; void main(){float th=(u.x-.5)*6.2831853,ph=(u.y-.5)*3.14159265;vec3 d=vec3(sin(th)*cos(ph),sin(ph),-cos(th)*cos(ph));vec3 a=abs(d);vec2 q;float k;
 if(a.x>=a.y&&a.x>=a.z){k=d.x>0.?0.:1.;q=vec2(d.x>0.?d.z:-d.z,d.y)/a.x;}else if(a.y>=a.z){k=d.y>0.?2.:3.;q=vec2(d.x,d.y>0.?d.z:-d.z)/a.y;}else{k=d.z>0.?4.:5.;q=vec2(d.z>0.?-d.x:d.x,d.y)/a.z;}
 q=clamp(q*.5+.5,.5/%d.,1.-.5/%d.);o=texture(s,(vec2(mod(k,3.),floor(k/3.))+q)/vec2(3,2));if(any(isnan(o))||any(isinf(o)))o=vec4(0);o=min(o,vec4(40.));}""" % (n, n))
        P = persp(np.pi / 2, 1., n=2.); pos = np.asarray(pos, float); F = [((1, 0, 0), (0, 1, 0)), ((-1, 0, 0), (0, 1, 0)), ((0, 1, 0), (0, 0, 1)), ((0, -1, 0), (0, 0, -1)), ((0, 0, 1), (0, 1, 0)), ((0, 0, -1), (0, 1, 0))]
        E.fatl.use(); c.viewport = (0, 0, 3 * n, 2 * n); E.fatl.clear(depth=1.); E.sky.use(0)
        for k, (f, up) in enumerate(F):
            f, up = np.array(f, float), np.array(up, float); r = np.cross(f, up); M = np.eye(4); M[0, :3], M[1, :3], M[2, :3] = r, up, -f; M[:3, 3] = -M[:3, :3] @ pos; V = P @ M; c.viewport = (k % 3 * n, k // 3 * n, n, n); E.iVP = np.linalg.inv(V); E.e = pos
            E.tous(VP=V, iVP=E.iVP, cam=tuple(pos), clipY=0., camR=tuple(r), camU=tuple(up), pxm=.004)
            for g in geos:
                for p in g.prog: g.draw(p)
            c.depth_func = '<='; E.fond_z(); c.depth_func = '<'; c.enable(moderngl.BLEND); c.blend_func = moderngl.ONE, moderngl.ONE; E.fatl.depth_mask = False
            if extra: extra(False)
            if E.nl: E.vl.render(moderngl.TRIANGLE_STRIP, instances=E.nl)
            E.fatl.depth_mask = True; c.disable(moderngl.BLEND)
        c.disable(moderngl.DEPTH_TEST); E.fenv.use(); c.viewport = (0, 0, 256, 128); E.atl.use(0); E.set('plat', s=0); E.plein('plat'); c.enable(moderngl.DEPTH_TEST); E.env.build_mipmaps(); E.env.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); E.env.use(4); E.tous(envT=4, envK=1.)

    def fait_ombres(E, k, N, t, M):
        """deux cartes par sous-image : soleil legerement decale, et une direction du ciel differente a chaque fois"""
        o = E.omb; geos, C, Rr = o['geos'], np.asarray(o['centre'](t) if callable(o['centre']) else o['centre'], float), o['rayon']; s = np.array(E.U['sunDir'], float); a = (k + .5) / N; ph = k * 2.399963; t1 = np.cross(s, [0, 1, 0]); t1 /= np.linalg.norm(t1); t2 = np.cross(s, t1); s = s + (t1 * np.cos(ph) + t2 * np.sin(ph)) * np.sqrt(a) * .035; s /= np.linalg.norm(s)
        z = .22 + .76 * ((k * .618034 + .35) % 1.); h = np.sqrt(1 - z * z); w = np.array([h * np.cos(ph * 1.7), z, h * np.sin(ph * 1.7)]); c = E.ctx
        for (d, fb), dirn, u in zip(E.om, (s, w), ('OS', 'OC')):
            f = -dirn; up = np.array([0, 1., 0]) if abs(f[1]) < .95 else np.array([1., 0, 0]); r = np.cross(f, up); r /= np.linalg.norm(r); up = np.cross(r, f); V = np.eye(4); V[0, :3], V[1, :3], V[2, :3] = r, up, -f; V[:3, 3] = -V[:3, :3] @ (C + dirn * Rr * 2); P = np.diag([1 / Rr, 1 / Rr, -2 / (4 * Rr), 1.]); P[2, 3] = -1.; W = P @ V
            fb.use(); c.viewport = (0, 0, d.width, d.height); fb.clear(depth=1.); E.set('ombre', VP=W); E.tous(**{u: W})
            for g in geos: g.draw('ombre')
        E.tous(ciD=tuple(w), omK=o.get('force', 1.)); E.om[0][0].use(11); E.om[1][0].use(12)

class Panneau:
    prog = ('panneau',)
    def __init__(s, E, page, nue, dim, rayon):
        s.E, s.dim, s.r = E, dim, rayon; s.v = E.ctx.vertex_array(E.P['panneau'], [(E.coin, '2f4', 'q')]); s.T = []; s.n = 1; s.u = {}
        for im in (page, nue): t = E.ctx.texture(im.size, 3, im.tobytes(), alignment=1); t.build_mipmaps(); t.filter = (moderngl.LINEAR_MIPMAP_LINEAR, moderngl.LINEAR); t.repeat_x = t.repeat_y = False; s.T.append(t)
    def regle(s, M, **u): s.M = np.vstack([M, [0, 0, 0, 1]]); s.u = u
    def draw(s, p):
        if p != 'panneau' or not s.u: return
        s.T[0].use(13); s.T[1].use(14); s.E.set('panneau', pg=13, pn=14, Mo=s.M, dim=tuple(map(float, s.dim)), rayon=float(s.r), cT=(.95, .115, .065), **s.u); s.v.render(moderngl.TRIANGLE_STRIP)
