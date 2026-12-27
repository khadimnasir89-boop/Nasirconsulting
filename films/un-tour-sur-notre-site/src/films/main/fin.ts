// La fin : on ressort de la page par le centre de la roue, elle se retourne sur le logo, puis elle devient l'horizon.
import { mix, settle } from '../../kit/motion';
import { mat, QUARTIERS, RC, RD, type Pose } from './roue3d';
import { ROUE, T } from './temps';

const CHOISIS = ['Branding', 'Site web', 'Réseaux'];
export const PERSPECTIVE = 1920 / (2 * Math.tan((12 * Math.PI) / 180));
/** L'échelle de la roue (pixels par unité) et son centre à l'écran. */
export const uFin = (f: number) => Math.exp(mix(settle(f, T.recul - 1, 8), Math.log(806), Math.log(146)) + (Math.log(276) - Math.log(146)) * settle(f, T.lockup, 7));
export const cFin = (f: number) => ({ x: ROUE.x + 20 * settle(f, T.lockup, 7), y: 880 + 960 * settle(f, T.lockup, 7) });
/** L'image où le logo passe du disque 3D à la page, juste avant que la roue ne descende. */
export const RELAIS = T.lockup - 2;
export const retourne = (f: number) => settle(f, T.recul + 9, 5);
export const rayonDisque = (f: number) => (RD - 0.034) * uFin(f);
export const poseFin = (f: number): Pose => {
  const tour = -230 * (1 - settle(f, T.recul - 6, 15)) + 0.42 * (f - T.lockup);
  const bas = settle(f, T.lockup, 7.5);
  const z = 0.45;
  return {
    q: QUARTIERS.map((x) => {
      const a = ((x.angle + tour - 12) * Math.PI) / 180;
      return { m: mat(RC * Math.sin(a), RC * Math.cos(a), z, (-a * 180) / Math.PI, 0, 180), ret: 1, choisi: CHOISIS.includes(x.nom), rayon: true };
    }),
    d: { m: mat(0, 0, z, 0, 0, 180 * retourne(f)), face: 'vide', dos: f < RELAIS - 0.5 ? 'logo' : 'vide', ret: 1 },
    ombre: 1, plat: 0,
    cam: { sx: cFin(f).x, sy: cFin(f).y, u: uFin(f), pitch: 34 * bas, yaw: 0, tz: z + 0.15 },
  };
};
export const instantsFin = (f: number) => (f < T.recul + 26 ? 20 : f < T.recul + 34 ? 12 : f < T.lockup + 16 ? 8 : 5);

