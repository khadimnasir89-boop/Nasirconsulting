// La galerie : une sphère de projets réels, vue de l'intérieur. On tourne sur 360°, puis DECOM SAS vient vers nous.
import * as THREE from 'three';
import { clamp, mix, settle } from '../../kit/motion';
import { anisotropie, type Monde } from '../main/moteur';
import { images } from '../main/polices';
import { CX, H, T, W } from './temps';

export const PROJETS = Array.from({ length: 11 }, (_, i) => `projets/${String(i).padStart(2, '0')}.jpg`);
const R = 10;
const TL = 4.12;
const TH = (TL * 882) / 1050;
const D = Math.PI / 180;
/** Les rangées : hauteur (degrés), nombre de tuiles, sens, décalage. L'équateur reste libre pour le titre. */
const RANGS = [
  { e: 47, v: -0.12, a0: 8, l: [10, 7, 4, 0, 8, 2, 5, 3, 9, 1] },
  { e: 23.2, v: 0.1, a0: 3, l: [0, 4, 1, 8, 5, 9, 6, 3, 10, 7, 2, 8, 5] },
  { e: -23.2, v: -0.1, a0: 0, l: [6, 2, 9, 0, 10, 4, 1, 8, 7, 3, 5, 9, 1] },
  { e: -47, v: 0.12, a0: 15, l: [3, 9, 7, 5, 1, 10, 0, 6, 8, 4] },
];
export const HORIZON = 872;
/** La carte DECOM SAS quand elle est devant nous, à l'écran. */
export const CARTE = { x: CX, y: 850, l: 800, h: (800 * 882) / 1050 };
const fovDe = (f: number) => 84 + 36 * (1 - settle(f, T.plonge - 1, 8.5));
/** Un tour rapide, puis les rangées continuent de glisser : d'autres projets passent pendant que l'on lit. */
const tourne = (f: number) => {
  const p = clamp((f - (T.galerie - 8)) / 108);
  return 340 * (1 - settle(f, T.plonge - 4, 10.5)) + 66 * (1 - p * p * (3 - 2 * p));
};

export const galerie = (): Monde => {
  const scene = new THREE.Scene();
  const cam = new THREE.PerspectiveCamera(84, W / H, 0.1, 60);
  const g = new THREE.PlaneGeometry(TL, TH);
  const tex = PROJETS.map((p) => {
    const t = new THREE.Texture(images.get(p));
    t.colorSpace = THREE.SRGBColorSpace;
    t.anisotropy = anisotropie();
    t.minFilter = THREE.LinearMipmapLinearFilter;
    t.needsUpdate = true;
    return t;
  });
  const tuiles = RANGS.flatMap((r, j) =>
    r.l.map((k, i) => {
      const m = new THREE.Mesh(g, new THREE.MeshBasicMaterial({ map: tex[k], toneMapped: false }));
      scene.add(m);
      return { m, r, a: (i * 360) / r.l.length + r.a0, bise: j === 2 && i === 0 };
    }),
  );
  const c0 = new THREE.Color();
  const q0 = new THREE.Quaternion();
  const face = new THREE.Quaternion();
  const but = new THREE.Vector3();
  return {
    scene, cam,
    pose: (f) => {
      const fov = fovDe(f);
      cam.fov = fov;
      cam.userData = { ox: 0, oy: H / 2 - HORIZON };
      cam.quaternion.setFromEuler(new THREE.Euler(0.02 * Math.sin(f / 31), 0, 0.012 * Math.sin(f / 37) + 0.09 * (1 - settle(f, T.plonge + 4, 12))));
      cam.updateMatrixWorld();
      const y = tourne(f);
      const vient = settle(f, T.tuile, 5.2);
      const px = H / 2 / Math.tan((84 * D) / 2);
      const d = (TL * px) / CARTE.l;
      but.set(((CARTE.x - W / 2) / px) * d, ((HORIZON - CARTE.y) / px) * d, -d);
      for (const t of tuiles) {
        const a = (t.a + y * (t.r.e > 0 ? 1 : 0.86) + t.r.v * (f - T.tuile) + 9) * D;
        const e = t.r.e * D;
        const r = R * (1 + (t.bise ? 0 : 0.16 * vient));
        t.m.position.set(r * Math.cos(e) * Math.sin(a), r * Math.sin(e), -r * Math.cos(e) * Math.cos(a));
        t.m.up.set(0, 1, 0);
        t.m.lookAt(0, 0, 0);
        let clair = mix(0.55, 1, Math.max(0, Math.cos(a)) ** 0.6) * (t.bise ? 1 : 1 - 0.62 * vient);
        if (t.bise) {
          q0.copy(t.m.quaternion);
          t.m.position.lerp(but, vient);
          t.m.position.y += 0.35 * Math.sin(Math.PI * vient);
          t.m.quaternion.slerpQuaternions(q0, face, vient);
          clair = mix(vient, clair, 1);
        }
        t.m.visible = !(t.bise && f > T.cas - 0.5);
        t.m.renderOrder = t.bise ? 2 : 1;
        (t.m.material as THREE.MeshBasicMaterial).color.copy(c0.setScalar(clair ** 2.2));
      }
    },
  };
};
export const instantsGalerie = (f: number) => (f < T.galerie + 8 ? 24 : f < T.galerie + 24 ? 16 : f < T.tuile + 20 ? 10 : 6);
