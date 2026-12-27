// Les films : la rangée de la page, un film qui prend tout l'écran, trois bandes, puis la terrasse et son QR code.
import React from 'react';
import { AbsoluteFill } from 'remotion';
import { approach, clamp, mix, settle } from '../../kit/motion';
import { Enseigne, Site } from '../main/page';
import { Clip } from './accueil';
import { SUITE, yCas } from './cas';
import { M } from './mesures';
import { T } from './temps';

const Badge: React.FC<{ t: string; k?: number; x?: number }> = ({ t, k = 1, x = 24 }) => (
  <div style={{ position: 'absolute', left: x, bottom: 24, display: 'flex', alignItems: 'center', gap: 16, padding: '14px 24px 14px 20px', background: '#fff', font: '700 37px/1.2 Manrope', color: '#1b2247', transformOrigin: '0 100%', transform: `scale(${k})` }}>
    <svg width="24" height="28" viewBox="0 0 24 28"><path d="M0 0L24 14L0 28Z" fill="#cf3129" /></svg>{t}
  </div>
);
const RAIL = [{ c: 'bou', d: '45 s' }, { c: 'veste3', d: '28 s' }, { c: 'agr', d: '37 s' }, { c: 'ter', d: '53 s' }];
/** Le nombre d'images de chaque extrait (ralentis fluides). */
const N = { veste3: 112, poisson3: 44, pirogue3: 63, casque3: 61 };
const L = 404; const H = 718; const PAS = L + 28;
const rail = (f: number) => 1100 * (1 - approach(f, T.films + 6, 7)) - 96 - 1.1 * (f - T.films - 6);
const iVeste = (f: number) => f - T.films - 8;

export const Films: React.FC<{ f: number }> = ({ f }) => {
  const y = SUITE.films + yCas(f);
  const p = settle(f, T.plein - 2, 4.6);
  const vx = rail(f) + PAS;
  const r = { x: mix(p, vx, 0), y: mix(p, 700 + y, 0), l: mix(p, L, 1080), h: mix(p, H, 1920) };
  const b = (k: number) => approach(f, T.bandes + k * 5, 3.6);
  const sort = settle(f, T.terrasse, 4.2);
  const BANDES = [
    { c: 'poisson3', d: '50 s', dx: -1 },
    { c: 'pirogue3', d: '39 s', dx: 1 },
    { c: 'casque3', d: '33 s', dx: -1 },
  ];
  const terr = f >= T.terrasse - 2;
  return (
    <AbsoluteFill style={{ overflow: 'hidden' }}>
      {f < T.bandes + 24 && (
        <>
          <div style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 3000, transform: `translateY(${y}px)`, background: '#C9D1F4' }} />
          <Site y={y + 232}>
            <div style={{ position: 'absolute', left: 70, top: 0, width: 350, color: '#2d3a8c' }}><Enseigne html={M.ens.films} f={f} at={T.films + 5} /></div>
          </Site>
          {RAIL.map((t, i) => {
            if (t.c === 'veste3') return null;
            const x = rail(f) + i * PAS + (i > 1 ? 700 : -700) * p;
            return (
              <div key={t.c} style={{ position: 'absolute', left: 0, top: 0, width: L, height: H, overflow: 'hidden', transform: `translate(${x}px, ${y + 700}px)` }}>
                <Clip nom={t.c} n={90} i={f - T.films + 6} style={{ width: L, height: H, objectFit: 'cover' }} /><Badge t={t.d} />
              </div>
            );
          })}
        </>
      )}
      {f < T.bandes + 24 && (
        <div style={{ position: 'absolute', left: 0, top: 0, width: r.l, height: r.h, overflow: 'hidden', transform: `translate(${r.x}px, ${r.y}px)` }}>
          <Clip nom="veste3" n={N.veste3} i={iVeste(f)} style={{ width: '100%', height: '100%', objectFit: 'cover', transform: `scale(${1.03 + 0.0009 * (f - T.films)})` }} />
          <Badge t="28 s" k={1 - p} />
        </div>
      )}
      {terr && f < T.qr && (
        <AbsoluteFill style={{ background: '#0b0a14' }}>
          <Clip nom="resto" n={63} i={Math.min(62, clamp((f - T.terrasse + 2) / (T.qr - T.terrasse)) ** 0.86 * 62)} style={{ width: 1080, height: 1920, transform: `scale(${mix(settle(f, T.terrasse, 6), 1.16, 1)})` }} />
        </AbsoluteFill>
      )}
      {f >= T.bandes && f < T.terrasse + 24 && BANDES.map((t, k) => {
        const q = b(k);
        const dx = t.dx * 1120 * (1 - q) + (k === 1 ? 1500 * sort : 0);
        const dy = (k === 0 ? -680 : k === 2 ? 680 : 0) * sort;
        // la bande est plus large que l'image, du côté où elle avance : le bord arrive vite, puis elle finit de glisser
        const av = t.dx > 0 ? 180 : 0;
        return (
          <div key={t.c} style={{ position: 'absolute', left: -av, top: k * 640, width: 1260, height: 640.5, overflow: 'hidden', transform: `translate(${dx}px, ${dy}px)` }}>
            <Clip nom={t.c} n={N[t.c as keyof typeof N]} i={f - T.bandes} style={{ position: 'absolute', left: 0, top: 0, width: 1260, height: 640, objectFit: 'cover', objectPosition: k === 1 ? '50% 0' : '50% 40%', transformOrigin: k === 1 ? '50% 0' : k === 2 ? '88% 42%' : '60% 40%', transform: `scale(${(k === 1 ? 1.14 : k === 2 ? 1.72 : 1.04) + 0.0012 * (f - T.bandes)})` }} />
            <Badge t={t.d} x={av + 80} />
          </div>
        );
      })}
    </AbsoluteFill>
  );
};
