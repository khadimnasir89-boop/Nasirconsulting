import React, { useEffect, useState } from 'react';
import { AbsoluteFill, continueRender, delayRender, Easing, Img, staticFile, useCurrentFrame } from 'remotion';
import { approach, clamp, logScale, mix, settle } from '../../kit/motion';
import { RiseLine } from '../../kit/library/type/RiseLine';
import { Vue3D } from '../main/moteur';
import { Enseigne, Site } from '../main/page';
import { ARC, MAN, pret } from '../main/polices';
import { css, ecrans } from '../main/site/code';
import { Accueil } from './accueil';
import { Agence, Menu } from './agence';
import { Cas } from './cas';
import { Contact } from './contact';
import { Films } from './films';
import { cFin, instantsFin, PERSPECTIVE, poseFin, rayonDisque, RELAIS, retourne, uFin } from './fin';
import { galerie, HORIZON, instantsGalerie, PROJETS } from './galerie';
import { Madia } from './madia';
import { instants, poseOuverture } from './ouverture';
import { Resto } from './resto';
import { C, mondeRoue } from './roue3d';
import { Tour, zoomTour } from './services';
import { Tarifs } from './tarifs';
import { CX, H, HAUT, ROUE, T, W } from './temps';

export const JOINS: ({ at: number; len: number } | number)[] = [
  { at: 116, len: 18 }, { at: T.part, len: 34 }, { at: T.ecrans, len: 20 }, { at: T.rentre, len: 20 }, { at: T.plonge, len: 24 }, { at: T.cas, len: 20 }, { at: T.films, len: 24 }, { at: T.plein - 2, len: 20 },
  { at: T.bandes, len: 20 }, { at: T.terrasse, len: 18 }, { at: T.qr - 4, len: 36 }, { at: T.madia, len: 20 }, { at: T.agence, len: 20 }, { at: T.menu, len: 20 }, { at: T.tarifs, len: 20 }, { at: T.contact, len: 24 }, { at: T.recul, len: 26 }, { at: T.lockup, len: 20 },
];
const ouverture = mondeRoue(poseOuverture);
const fin = mondeRoue(poseFin, false);
const courbePlongee = Easing.bezier(0.42, 0, 0.72, 0.4);
const plongee = (f: number) => {
  const p = courbePlongee(clamp((f - T.plonge) / (T.galerie - T.plonge)));
  const s = logScale(1, 6.1, p);
  return { s, r: 200 * s * clamp(1.02 * approach(f, T.plonge - 1, 2.6)) };
};
/** La page de contact, imprimée à la fin sur le disque de la roue. */
const PageFin: React.FC<{ f: number }> = ({ f }) => {
  if (f < T.recul) return <Contact f={f} />;
  const a = 180 * retourne(f);
  if (a > 90) return null;
  const c = cFin(f);
  return (
    <AbsoluteFill style={{ perspective: PERSPECTIVE, perspectiveOrigin: `${c.x}px ${c.y}px` }}>
      <AbsoluteFill style={{ transformOrigin: `${ROUE.x}px ${ROUE.y}px`, transform: `translate(${c.x - ROUE.x}px, ${c.y - ROUE.y}px) rotateY(${a}deg) scale(${uFin(f) / uFin(T.recul - 1)})`, clipPath: `circle(${(rayonDisque(f) * uFin(T.recul - 1)) / uFin(f)}px at ${ROUE.x}px ${ROUE.y}px)` }}>
        <Contact f={f} />
      </AbsoluteFill>
    </AbsoluteFill>
  );
};
const Adresse: React.FC<{ f: number }> = ({ f }) => {
  const t = 'nasirconsulting.com';
  const n = clamp(Math.floor((f - T.adresse) / 1.35 + 0.3 * Math.sin(f * 1.9)), 0, t.length);
  const k = f > T.adresse + t.length * 1.35 + 1 ? t.length : n;
  if (f < T.adresse - 4) return null;
  const curseur = k < t.length || Math.floor((f - T.adresse) / 11) % 2 === 0;
  return (
    <div style={{ position: 'absolute', left: 0, top: 906 - 40, width: 2 * CX, textAlign: 'center', font: `650 60px/80px ${MAN}`, letterSpacing: '-0.015em', color: C.rouge, whiteSpace: 'pre' }}>
      {t.slice(0, k)}
      <span style={{ position: 'relative' }}>{curseur && <span style={{ position: 'absolute', left: 3, top: 12, width: 5, height: 58, background: C.encre }} />}</span>
      <span style={{ visibility: 'hidden' }}>{t.slice(k)}</span>
    </div>
  );
};
const Signature: React.FC<{ f: number }> = ({ f }) => {
  const p = settle(f, T.lockup + 1, 6.5);
  const l = logScale(2.02 * uFin(RELAIS), 680, p) * (1 + 0.016 * settle(f, T.lockup + 14, 70));
  const y = mix(p, 880 - 0.03 * uFin(RELAIS), 476);
  return (
    <>
      <Img src={staticFile('logo.png')} style={{ position: 'absolute', left: CX - 350, top: -195.2, width: 700, height: 390.4, transform: `translateY(${y}px) rotate(0.01deg) scale(${l / 700})` }} />
      <RiseLine text="Découvrez notre site" at={T.claim} size={82} weight={550} font={MAN} color={C.encre} x={CX} y={800} />
      <Adresse f={f} />
    </>
  );
};

const Scenes: React.FC = () => {
  const f = useCurrentFrame();
  const dive = plongee(f);
  return (
    <AbsoluteFill style={{ background: '#fff', overflow: 'hidden', width: W, height: H }}>
      {f < T.hero + 14 && <Vue3D id="o60" monde={ouverture} f={f} n={instants(f)} flou={0.6} />}
      {f < T.part + 14 && <RiseLine text="Faites un tour sur notre site" at={T.invite} leaveAt={T.part - 3} maxWidth={660} size={92} weight={550} font={MAN} color={C.encre} x={CX} y={314} />}
      {f >= T.hero && f < T.touches[0] - 1 && <Accueil f={f} />}
      {f >= T.touches[0] - 1 && f < T.galerie && (
        <AbsoluteFill style={{ background: '#2D3A8C', transformOrigin: `${ROUE.x}px ${ROUE.y}px`, transform: `scale(${zoomTour(f) * dive.s})` }}><Tour f={f} y={HAUT} roue /></AbsoluteFill>
      )}
      {f >= T.plonge && f < T.cas + 24 && (
        <AbsoluteFill style={{ background: C.nuit, clipPath: f < T.galerie ? `circle(${dive.r}px at ${ROUE.x}px ${ROUE.y}px)` : undefined }}>
          <Vue3D id="g60" monde={galerie} f={f} n={instantsGalerie(f)} flou={f < T.galerie + 12 ? 0.7 : 0.45} />
          <Site y={880 - 62}><div style={{ width: 350, marginLeft: 70, color: '#fff' }}><Enseigne html={ecrans.projets} f={f} at={T.titre} sort={T.titreFin} /></div></Site>
        </AbsoluteFill>
      )}
      {f >= T.cas && f < T.films + 40 && <Cas f={f} />}
      {f >= T.films - 2 && f < T.qr && <Films f={f} />}
      {f >= T.qr && f < T.madia + 30 && <Resto f={f} />}
      {f >= T.madia && f < T.agence + 22 && <Madia f={f} />}
      {f >= T.agence + 6 && f < T.tarifs + 2 && <Agence f={f} />}
      {f >= T.tarifs && f < T.contact + 30 && <AbsoluteFill style={{ background: '#fff' }}><Tarifs f={f} /></AbsoluteFill>}
      <Menu f={f} />
      {f >= T.recul && <Vue3D id="f60" monde={fin} f={f} n={instantsFin(f)} flou={0.6} />}
      {f >= T.contact && f < T.lockup && <PageFin f={f} />}
      {f >= RELAIS && <Signature f={f} />}
    </AbsoluteFill>
  );
};
export const Film: React.FC = () => {
  const [ok, setOk] = useState(false);
  const [attente] = useState(() => delayRender('polices et images', { timeoutInMilliseconds: 100000 }));
  useEffect(() => {
    if (!document.getElementById('site')) document.head.appendChild(Object.assign(document.createElement('style'), { id: 'site', textContent: css }));
    pret(['logo.png', ...PROJETS]).then(() => { setOk(true); continueRender(attente); });
  }, [attente]);
  return ok ? <Scenes /> : null;
};
export const duration = T.end;
export { ARC, HORIZON };
