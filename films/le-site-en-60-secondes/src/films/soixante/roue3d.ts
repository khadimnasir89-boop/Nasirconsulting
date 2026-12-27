// La roue du site en objet : six quartiers de céramique à deux faces (une question, un service) et un disque.
// Les ombres sont calculées (contour exact de chaque quartier, pénombre qui grandit avec la hauteur) : ni grain ni marche.
import * as THREE from 'three';
import { toCreasedNormals } from 'three/examples/jsm/utils/BufferGeometryUtils.js';
import { ARC, images, MAN } from '../main/polices';
import { cadre, toile, type Camera, type Monde } from '../main/moteur';

export const RC = 2.37; // rayon du milieu d'un quartier
const EP = 0.3; // épaisseur
export const RD = 1.5; // rayon du disque
export const C = { rouge: '#CF3129', marine: '#2D3A8C', bleu: '#4353AD', ciel: '#C9D1F4', brume: '#EDF0FA', nuit: '#10183F', encre: '#1B2247', blanc: '#FFFFFF' };
export const QUARTIERS = [
  { nom: 'Réalisations', q: ['Des', 'exemples ?'], fond: C.marine, encre: C.blanc },
  { nom: 'Films', q: ['Et en', 'vidéo ?'], fond: C.ciel, encre: C.encre },
  { nom: 'Solutions', q: ['Des', 'logiciels ?'], fond: C.blanc, encre: C.encre },
  { nom: 'L’agence', q: ['Qui', 'êtes-vous ?'], fond: C.nuit, encre: C.blanc },
  { nom: 'Tarifs', q: ['Quels', 'tarifs ?'], fond: C.bleu, encre: C.blanc },
  { nom: 'Services', q: ['Que', 'faites-vous ?'], fond: C.rouge, encre: C.blanc },
].map((x, i) => ({ ...x, angle: 30 + i * 60 }));

const geo = (forme: THREE.Shape, seg: number) => {
  const b = 0.035;
  const g = new THREE.ExtrudeGeometry(forme, { depth: EP - 2 * b, bevelEnabled: true, bevelThickness: b, bevelSize: b, bevelOffset: -b, bevelSegments: 5, curveSegments: seg });
  g.translate(0, 0, -(EP - 2 * b) / 2);
  const [caps, cotes] = g.groups;
  const extrait = (s: number, n: number) => {
    const o = new THREE.BufferGeometry();
    o.setAttribute('position', new THREE.BufferAttribute((g.attributes.position.array as Float32Array).slice(s * 3, (s + n) * 3), 3));
    return o;
  };
  const dessous = extrait(caps.start, caps.count / 2);
  const dessus = extrait(caps.start + caps.count / 2, caps.count / 2);
  const bord = toCreasedNormals(extrait(cotes.start, cotes.count), 0.9);
  const tout: { p: number[]; n: number[]; f: number[] } = { p: [], n: [], f: [] };
  [dessus, dessous, bord].forEach((x, k) => {
    const p = x.attributes.position;
    for (let i = 0; i < p.count; i++) {
      tout.p.push(p.getX(i), p.getY(i), p.getZ(i));
      if (k === 2) tout.n.push(x.attributes.normal.getX(i), x.attributes.normal.getY(i), x.attributes.normal.getZ(i));
      else tout.n.push(0, 0, k ? -1 : 1);
      tout.f.push(k);
    }
  });
  const o = new THREE.BufferGeometry();
  o.setAttribute('position', new THREE.Float32BufferAttribute(tout.p, 3));
  o.setAttribute('normal', new THREE.Float32BufferAttribute(tout.n, 3));
  o.setAttribute('aFace', new THREE.Float32BufferAttribute(tout.f, 1));
  return o;
};
const quartier = () => {
  const s = new THREE.Shape();
  const a = (x: number, y: number) => Math.atan2(y, x);
  s.moveTo(-1.512, 2.729);
  s.absarc(0, 0, 3.12, a(-1.512, 2.729), a(1.512, 2.729), true);
  s.lineTo(0.762, 1.43);
  s.absarc(0, 0, 1.62, a(0.762, 1.43), a(-0.762, 1.43), false);
  s.closePath();
  return geo(s, 40).translate(0, -RC, 0);
};

const OMBRE = `
uniform mat4 uInv[7]; uniform vec3 uL; uniform float uOmbre;
float forme(int i, vec2 p){
  if(i==6) return length(p)-${RD.toFixed(3)};
  p.y+=${RC}; p.x=abs(p.x);
  vec2 d=vec2(abs(length(p)-${RC})-.75, dot(p-vec2(.762,1.43),vec2(.866025,-.5))); return length(max(d,0.))+min(max(d.x,d.y),0.);
}
float ombre(vec3 P,int moi){
  float S=0., A=0.;
  for(int i=0;i<7;i++){
    if(i==moi) continue;
    mat3 R=mat3(uInv[i]); vec3 p=(uInv[i]*vec4(P,1.)).xyz;
    if(dot(p,p)>64.) continue;
    vec3 l=R*uL, n=R[2]; float s=0., a=0.;
    float lz=abs(l.z)<.05?(l.z<0.?-.05:.05):l.z, nz=abs(n.z)<.05?(n.z<0.?-.05:.05):n.z;
    for(int j=0;j<4;j++){ // l'épaisseur de la pièce, en quatre tranches
      float z=${(EP / 2).toFixed(3)}*(float(j)/1.5-1.);
      float t=(z-p.z)/lz; if(t>-.01){ t=max(t,0.); float w=.03+.3*t; s=max(s,1.-smoothstep(-w,w,forme(i,p.xy+t*l.xy))); }
      if(j==1||j==2) continue;
      float h=(z-p.z)/nz; if(h>-.01){ h=max(h,0.); float w=.16+.8*h; a=max(a,(1.-smoothstep(-w,w,forme(i,p.xy+h*n.xy)))*exp(-h*.55)); }
    }
    S+=s; A+=a;
  }
  return (1.-(1.-.46*min(S,1.))*(1.-.34*min(A,1.)))*uOmbre;
}`;
const matiere = () =>
  new THREE.ShaderMaterial({
    uniforms: {
      uInv: { value: Array.from({ length: 7 }, () => new THREE.Matrix4()) }, uL: { value: new THREE.Vector3(-0.42, 0.62, 1).normalize() }, uOmbre: { value: 1 },
      uA: { value: null }, uB: { value: null }, uCA: { value: new THREE.Color() }, uCB: { value: new THREE.Color() }, uMoi: { value: 0 }, uPlat: { value: 0 }, uRet: { value: 0 }, uT: { value: new THREE.Vector2(1, 1) },
    },
    vertexShader: `attribute float aFace; varying vec3 vP,vW,vN; varying float vF;
      void main(){ vP=position; vF=aFace; vN=mat3(modelMatrix)*normal; vec4 w=modelMatrix*vec4(position,1.); vW=w.xyz; gl_Position=projectionMatrix*viewMatrix*w; }`,
    fragmentShader: `uniform sampler2D uA,uB; uniform vec3 uCA,uCB; uniform int uMoi; uniform float uPlat,uRet; uniform vec2 uT; varying vec3 vP,vW,vN; varying float vF;
      ${OMBRE}
      float boite(vec3 R,vec3 d,vec2 t,float s){ vec3 u=normalize(cross(vec3(0.,1.,0.),d)), v=cross(d,u); float z=dot(R,d); vec2 p=vec2(dot(R,u),dot(R,v))/max(z,.001); vec2 m=smoothstep(t+s,t-s,abs(p)); return step(0.,z)*m.x*m.y; }
      void main(){
        vec2 a=vP.xy/uT+.5, b=vec2(-vP.x,vP.y)/uT+.5;
        vec3 ca=texture2D(uA,a).rgb, cb=texture2D(uB,b).rgb;
        vec3 base=vF<.5?ca:(vF<1.5?cb:mix(uCB,mix(uCA,uCB,uRet),smoothstep(-.004,.004,vP.z)));
        vec3 N=normalize(vN), V=normalize(cameraPosition-vW);
        float dif=.6+.4*max(dot(N,uL),0.)/uL.z; dif=min(dif,1.08)*mix(.66,1.,smoothstep(-1.,.3,N.z));
        float o=ombre(vW+N*.012,uMoi);
        vec3 c=base*dif*mix(vec3(1.),vec3(.34,.38,.62),o);
        vec3 R=reflect(-V,N); float F=.04+.96*pow(1.-max(dot(N,V),0.),5.);
        float reflet=boite(R,normalize(vec3(-.8,.62,.75)),vec2(.42,.5),.34)*1.25+boite(R,normalize(vec3(1.,-.2,.45)),vec2(.14,.7),.12)*1.2+boite(R,normalize(vec3(-.1,1.,.2)),vec2(1.2,.14),.12)*1.3;
        c+=F*reflet*(1.-.6*o);
        gl_FragColor=vec4(mix(c,base,uPlat),1.);
      }`,
  });

const espace = (g: CanvasRenderingContext2D, v: number) => Object.assign(g, { letterSpacing: `${v}px` });
/** Le dessin d'une question, ajusté à la largeur du quartier. */
const question = (i: number) => (g: CanvasRenderingContext2D) => {
  const x = QUARTIERS[i];
  g.fillStyle = x.fond;
  g.fillRect(-300, -300, 600, 600);
  g.fillStyle = x.encre;
  g.textAlign = 'center';
  const n = x.q.length;
  const y = (k: number) => (n === 1 ? -2 : k ? 20 : -27); // vers le bas
  const large = (k: number) => 2 * (76.2 + (100 * RC - y(k) - 12 - 143) * 0.577) - 36;
  let t = n === 1 ? 50 : 44;
  x.q.forEach((q, k) => {
    g.font = `600 100px ${MAN}`;
    t = Math.min(t, (100 * large(k)) / (g.measureText(q).width * 0.975));
  });
  g.font = `600 ${t}px ${MAN}`;
  espace(g, -0.02 * t);
  x.q.forEach((q, k) => g.fillText(q, 0, y(k) + 0.345 * t));
};
const coche = (g: CanvasRenderingContext2D) => {
  g.strokeStyle = C.blanc;
  g.lineWidth = 5;
  g.beginPath();
  g.moveTo(-13, -33);
  g.lineTo(-4, -24);
  g.lineTo(13, -42);
  g.stroke();
};
/** Le dessin d'un service, droit quand la roue est droite, ou tourné vers l'extérieur (`rayon`). */
const service = (i: number, choisi: boolean, rayon = false) => (g: CanvasRenderingContext2D) => {
  g.fillStyle = choisi ? C.rouge : C.bleu;
  g.fillRect(-300, -300, 600, 600);
  if (!rayon) g.rotate((-QUARTIERS[i].angle * Math.PI) / 180);
  g.fillStyle = C.blanc;
  g.textAlign = 'center';
  g.font = `700 ${rayon ? 36 : 29}px ${MAN}`;
  g.fillText(QUARTIERS[i].nom, 0, rayon ? 12 : 9.8);
  if (choisi && !rayon) coche(g);
};
const disque = (quoi: 'marque' | 'degres' | 'logo' | 'vide') => (g: CanvasRenderingContext2D) => {
  g.fillStyle = C.blanc;
  g.fillRect(-200, -200, 400, 400);
  g.textAlign = 'center';
  if (quoi === 'marque') {
    g.fillStyle = C.encre;
    g.font = `600 43px ${MAN}`;
    espace(g, -0.95);
    g.fillText('Choisir', 0, -8);
    g.fillText('une agence', 0, 42);
  }
  if (quoi === 'degres') {
    // le centre de la roue du site : mêmes tailles, mêmes places (mesurées dans la page)
    // les chiffres larges du titre de l'accueil : 195 de large, centrés sur leur encre
    g.fillStyle = C.marine;
    Object.assign(g, { fontStretch: 'expanded' });
    g.font = `800 100px ${ARC}`;
    g.textAlign = 'left';
    const b = g.measureText('360°');
    const k = 195 / (b.actualBoundingBoxRight + b.actualBoundingBoxLeft);
    g.scale(k, k);
    g.fillText('360°', -(b.actualBoundingBoxRight - b.actualBoundingBoxLeft) / 2, (b.actualBoundingBoxAscent - b.actualBoundingBoxDescent) / 2);
  }
  if (quoi === 'logo') {
    const l = 202;
    g.drawImage(images.get('logo.png') as HTMLImageElement, -l / 2, (-l * 1127) / 2021 / 2 - 3, l, (l * 1127) / 2021);
  }
};

export type Pose = {
  cam: Camera; plat: number; ombre: number;
  q: { m: THREE.Matrix4; ret?: number; choisi?: boolean; rayon?: boolean }[]; d: { m: THREE.Matrix4; ret?: number; face: 'marque' | 'vide'; dos: 'degres' | 'logo' | 'vide' };
};
/** Un monde : les sept pièces, le sol invisible qui reçoit l'ombre, et la pose de chaque instant. */
export const mondeRoue = (pose: (f: number) => Pose, table = true) => (): Monde => {
  const scene = new THREE.Scene();
  scene.matrixWorldAutoUpdate = true;
  const cam = new THREE.PerspectiveCamera();
  const g = quartier();
  const TX: [number, number] = [3.2, 1.9];
  const px = 560;
  const texQ = QUARTIERS.map((_, i) => toile(...TX, px, question(i)));
  const texS = QUARTIERS.map((_, i) => [false, true].map((c) => [false, true].map((ray) => toile(...TX, px, service(i, c, ray)))));
  const texD = { marque: toile(3.1, 3.1, 560, disque('marque')), degres: toile(3.1, 3.1, 560, disque('degres')), logo: toile(3.1, 3.1, 660, disque('logo')), vide: toile(3.1, 3.1, 64, disque('vide')) };
  const pieces = [...QUARTIERS.map((x, i) => {
    const m = new THREE.Mesh(g, matiere());
    const u = m.material.uniforms;
    u.uA.value = texQ[i]; u.uCA.value.set(x.fond); u.uMoi.value = i; u.uT.value.set(...TX);
    return m;
  }), (() => {
    const s = new THREE.Shape();
    s.absarc(0, 0, RD, 0, Math.PI * 2, false);
    const m = new THREE.Mesh(geo(s, 96), matiere());
    const u = m.material.uniforms;
    u.uB.value = texD.degres; u.uCA.value.set(C.blanc); u.uCB.value.set(C.marine); u.uMoi.value = 6; u.uT.value.set(3.1, 3.1);
    return m;
  })()];
  const inv = Array.from({ length: 7 }, () => new THREE.Matrix4());
  const sol = new THREE.Mesh(
    new THREE.PlaneGeometry(60, 60),
    new THREE.ShaderMaterial({
      uniforms: { uInv: { value: inv }, uL: pieces[0].material.uniforms.uL, uOmbre: { value: 1 }, uEncre: { value: new THREE.Color('#0d1440') } },
      vertexShader: 'varying vec3 vW; void main(){ vec4 w=modelMatrix*vec4(position,1.); vW=w.xyz; gl_Position=projectionMatrix*viewMatrix*w; }',
      fragmentShader: `uniform vec3 uEncre; varying vec3 vW; ${OMBRE} void main(){ float a=.62*ombre(vW,-1); gl_FragColor=vec4(uEncre*a,a); }`,
      blending: THREE.NoBlending, depthWrite: table,
    }),
  );
  sol.renderOrder = -1;
  for (const m of pieces) {
    m.matrixAutoUpdate = false;
    m.frustumCulled = false;
    m.material.uniforms.uInv.value = inv;
  }
  scene.add(sol, ...pieces);
  return {
    scene, cam,
    pose: (f) => {
      const p = pose(f);
      cadre(cam, p.cam);
      p.q.forEach((x, i) => {
        const c = x.choisi ? 1 : 0;
        const u = pieces[i].material.uniforms;
        u.uB.value = texS[i][c][x.rayon ? 1 : 0];
        u.uCB.value.set(c ? C.rouge : C.bleu);
        u.uRet.value = x.ret ?? 0;
        pieces[i].matrix.copy(x.m);
      });
      pieces[6].matrix.copy(p.d.m);
      pieces[6].material.uniforms.uA.value = texD[p.d.face];
      pieces[6].material.uniforms.uB.value = texD[p.d.dos];
      pieces[6].material.uniforms.uCB.value.set(p.d.dos === 'degres' ? C.blanc : C.blanc);
      pieces[6].material.uniforms.uRet.value = p.d.ret ?? 0;
      pieces.forEach((m, i) => {
        m.matrixWorldNeedsUpdate = true;
        inv[i].copy(m.matrix).invert();
        m.material.uniforms.uPlat.value = p.plat;
        m.material.uniforms.uOmbre.value = p.ombre;
      });
      sol.material.uniforms.uOmbre.value = p.ombre * (1 - p.plat);
    },
  };
};
export const mat = (x: number, y: number, z: number, rz: number, rx = 0, ry = 0) => {
  const d = Math.PI / 180;
  return new THREE.Matrix4().makeTranslation(x, y, z).multiply(new THREE.Matrix4().makeRotationZ(rz * d)).multiply(new THREE.Matrix4().makeRotationX(rx * d)).multiply(new THREE.Matrix4().makeRotationY(ry * d));
};
