// Le moteur 3D : un seul WebGL pour tout le film. Chaque image est la moyenne de plusieurs instants (flou de
// mouvement et bords lisses), calculée en lumière linéaire, puis rendue avec sa transparence au-dessus de la page.
import React, { useLayoutEffect, useRef } from 'react';
import * as THREE from 'three';
import { H, W } from './temps';

export type Monde = { scene: THREE.Scene; cam: THREE.PerspectiveCamera; pose: (f: number) => void };
export type Camera = { sx: number; sy: number; u: number; pitch?: number; yaw?: number; roll?: number; tx?: number; ty?: number; tz?: number; fov?: number };

const mondes = new Map<string, Monde>();
let r: THREE.WebGLRenderer | null = null;
let rt: THREE.WebGLRenderTarget;
let acc: THREE.WebGLRenderTarget;
const plein = new THREE.Mesh(new THREE.PlaneGeometry(2, 2));
const vue = new THREE.OrthographicCamera(-1, 1, 1, -1, 0, 1);
const VS = 'varying vec2 v; void main(){ v=uv; gl_Position=vec4(position.xy,0.,1.); }';
const ajoute = new THREE.ShaderMaterial({
  uniforms: { t: { value: null }, k: { value: 1 } }, vertexShader: VS,
  fragmentShader: 'uniform sampler2D t; uniform float k; varying vec2 v; void main(){ gl_FragColor=texture2D(t,v)*k; }',
  blending: THREE.CustomBlending, blendSrc: THREE.OneFactor, blendDst: THREE.OneFactor, blendSrcAlpha: THREE.OneFactor, blendDstAlpha: THREE.OneFactor,
  depthTest: false, depthWrite: false, toneMapped: false,
});
const sort = new THREE.ShaderMaterial({
  uniforms: { t: { value: null } }, vertexShader: VS,
  fragmentShader: `uniform sampler2D t; varying vec2 v;
    float bruit(vec2 p){ return fract(52.9829189*fract(dot(p,vec2(.06711056,.00583715)))); }
    void main(){ vec4 c=texture2D(t,v); float a=clamp(c.a,0.,1.); vec3 l=max(c.rgb/max(a,1e-4),0.);
    vec3 s=mix(l*12.92,1.055*pow(l,vec3(1./2.4))-.055,step(.0031308,l));
    s=clamp(s+(bruit(gl_FragCoord.xy)-.5)/255.,0.,1.); gl_FragColor=vec4(s*a,a); }`,
  blending: THREE.NoBlending, depthTest: false, depthWrite: false, toneMapped: false,
});

const moteur = () => {
  if (r) return r;
  r = new THREE.WebGLRenderer({ antialias: false, alpha: true, preserveDrawingBuffer: true });
  r.setClearColor(0x000000, 0);
  r.toneMapping = THREE.NoToneMapping;
  r.autoClear = false;
  const o = { type: THREE.HalfFloatType, format: THREE.RGBAFormat, minFilter: THREE.LinearFilter, magFilter: THREE.LinearFilter };
  rt = new THREE.WebGLRenderTarget(4, 4, { ...o, samples: 4 });
  acc = new THREE.WebGLRenderTarget(4, 4, { ...o, depthBuffer: false });
  return r;
};
export const anisotropie = () => moteur().capabilities.getMaxAnisotropy();

/** Place la caméra : le point visé tombe en (sx, sy) à l'écran, à `u` pixels par unité. 0° de pitch : vue du dessus. */
export const cadre = (cam: THREE.PerspectiveCamera, c: Camera) => {
  const fov = c.fov ?? 24;
  const d = H / c.u / (2 * Math.tan((fov * Math.PI) / 360));
  const p = ((c.pitch ?? 0) * Math.PI) / 180;
  const y = ((c.yaw ?? 0) * Math.PI) / 180;
  const q = new THREE.Quaternion().setFromEuler(new THREE.Euler(p, 0, y, 'ZXY'));
  const roll = new THREE.Quaternion().setFromAxisAngle(new THREE.Vector3(0, 0, 1), ((c.roll ?? 0) * Math.PI) / 180);
  cam.quaternion.copy(q).multiply(roll);
  cam.position.set(0, 0, d).applyQuaternion(cam.quaternion).add(new THREE.Vector3(c.tx ?? 0, c.ty ?? 0, c.tz ?? 0));
  cam.fov = fov;
  cam.aspect = W / H;
  cam.near = Math.max(0.05, d * 0.02);
  cam.far = d + 60;
  cam.userData = { ox: W / 2 - c.sx, oy: H / 2 - c.sy };
  cam.updateMatrixWorld();
};

const halton = (i: number, b: number) => {
  let f = 1;
  let x = 0;
  for (let k = i; k > 0; k = Math.floor(k / b)) {
    f /= b;
    x += f * (k % b);
  }
  return x;
};

/** `n` instants par image, étalés sur `flou` image (0,5 : obturateur de cinéma). */
export const Vue3D: React.FC<{ id: string; monde: () => Monde; f: number; n?: number; flou?: number; style?: React.CSSProperties }> = ({ id, monde, f, n = 4, flou = 0.5, style }) => {
  const ref = useRef<HTMLCanvasElement>(null);
  useLayoutEffect(() => {
    const g3 = moteur();
    if (!mondes.has(id)) mondes.set(id, monde());
    const m = mondes.get(id) as Monde;
    const k = (window.devicePixelRatio || 1) * 1;
    const w = Math.round(W * k);
    const h = Math.round(H * k);
    const c = ref.current as HTMLCanvasElement;
    if (c.width !== w || c.height !== h) Object.assign(c, { width: w, height: h });
    if (rt.width !== w || rt.height !== h) {
      g3.setPixelRatio(1);
      g3.setSize(w, h, false);
      rt.setSize(w, h);
      acc.setSize(w, h);
    }
    g3.setRenderTarget(acc);
    g3.clear();
    for (let i = 0; i < n; i++) {
      m.pose(f + ((i + 0.5) / n - 0.5) * flou);
      const { ox, oy } = m.cam.userData as { ox: number; oy: number };
      m.cam.setViewOffset(w, h, ox * k + halton(i + 1, 2) - 0.5, oy * k + halton(i + 1, 3) - 0.5, w, h);
      g3.setRenderTarget(rt);
      g3.clear();
      g3.render(m.scene, m.cam);
      plein.material = ajoute;
      ajoute.uniforms.t.value = rt.texture;
      ajoute.uniforms.k.value = 1 / n;
      g3.setRenderTarget(acc);
      g3.render(plein, vue);
    }
    plein.material = sort;
    sort.uniforms.t.value = acc.texture;
    g3.setRenderTarget(null);
    g3.clear();
    g3.render(plein, vue);
    const g = c.getContext('2d') as CanvasRenderingContext2D;
    g.clearRect(0, 0, w, h);
    g.drawImage(g3.domElement, 0, 0);
  }, [id, monde, f, n, flou]);
  return <canvas ref={ref} style={{ position: 'absolute', left: 0, top: 0, width: W, height: H, ...style }} />;
};

/** Une texture nette, dessinée en centièmes d'unité du monde (les unités de la roue du site). */
export const toile = (larg: number, haut: number, px: number, dessin: (g: CanvasRenderingContext2D) => void) => {
  const c = document.createElement('canvas');
  c.width = Math.round(larg * px);
  c.height = Math.round(haut * px);
  const g = c.getContext('2d') as CanvasRenderingContext2D;
  g.translate(c.width / 2, c.height / 2);
  g.scale(px / 100, px / 100);
  dessin(g);
  const t = new THREE.CanvasTexture(c);
  t.colorSpace = THREE.SRGBColorSpace;
  t.anisotropy = anisotropie();
  t.generateMipmaps = true;
  t.minFilter = THREE.LinearMipmapLinearFilter;
  return t;
};
