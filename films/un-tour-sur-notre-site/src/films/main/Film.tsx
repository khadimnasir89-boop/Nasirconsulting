import React, { useEffect, useState } from 'react';
import { AbsoluteFill, continueRender, Easing, delayRender, Img, staticFile, useCurrentFrame } from 'remotion';
import { approach, clamp, logScale, mix, settle } from '../../kit/motion';
import { RiseLine } from '../../kit/library/type/RiseLine';
import { instants, poseOuverture } from './ouverture';
import { MAN, pret } from './polices';
import { Demande } from './demande';
import { cFin, instantsFin, PERSPECTIVE, poseFin, rayonDisque, RELAIS, retourne, uFin } from './fin';
import { galerie, instantsGalerie, PROJETS } from './galerie';
import { Vue3D } from './moteur';
import { Enseigne, Site } from './page';
import { C, mondeRoue } from './roue3d';
import { css, ecrans } from './site/code';
import { CX, H, ROUE, T, W } from './temps';
import { Tarifs, yTarifs } from './tarifs';
import { PAN, Tour, yPage, ZOOM } from './tour';

/** Les enchaînements : première image et durée du mouvement. */
export const JOINS: ({ at: number; len: number } | number)[] = [
  { at: 116, len: 18 }, { at: T.page, len: 36 }, { at: T.plonge, len: 24 }, { at: T.detache, len: 27 }, { at: T.devis + 2, len: 22 }, { at: T.recul, len: 26 }, { at: T.lockup, len: 20 },
];
const ouverture = mondeRoue(poseOuverture);
const fin = mondeRoue(poseFin, false);

const courbePlongee = Easing.bezier(0.42, 0, 0.72, 0.4);
/** La plongée : la caméra entre dans le centre de la roue. Échelle de la page, et rayon de l'ouverture. */
const plongee = (f: number) => {
  const p = courbePlongee(clamp((f - T.plonge) / (T.galerie - T.plonge)));
  const s = logScale(1, 6.1, p);
  return { s, r: 200 * s * clamp(1.02 * approach(f, T.plonge - 1, 2.6)) };
};

/** La page du formulaire ; à la fin, elle est imprimée sur le disque de la roue, qui recule et se retourne. */
const Page: React.FC<{ f: number }> = ({ f }) => {
  if (f < T.recul) return <AbsoluteFill style={{ transformOrigin: '220px 1380px', transform: `scale(${approche(f)})` }}><Demande f={f} /></AbsoluteFill>;
  const a = 180 * retourne(f);
  if (a > 90) return null;
  const c = cFin(f);
  return (
    <AbsoluteFill style={{ perspective: PERSPECTIVE, perspectiveOrigin: `${c.x}px ${c.y}px` }}>
      <AbsoluteFill style={{ transformOrigin: `${ROUE.x}px ${ROUE.y}px`, transform: `translate(${c.x - ROUE.x}px, ${c.y - ROUE.y}px) rotateY(${a}deg) scale(${uFin(f) / uFin(T.recul - 1)})`, clipPath: `circle(${(rayonDisque(f) * uFin(T.recul - 1)) / uFin(f)}px at ${ROUE.x}px ${ROUE.y}px)` }}>
        <Demande f={f} />
      </AbsoluteFill>
    </AbsoluteFill>
  );
};

/** L'adresse se tape, comme dans la barre du téléphone. */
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

/** Le logo sort du disque et monte ; l'invitation et l'adresse s'écrivent dessous. */
const Signature: React.FC<{ f: number }> = ({ f }) => {
  const p = settle(f, T.lockup + 1, 6.5);
  const l0 = 2.02 * uFin(RELAIS);
  const l = logScale(l0, 680, p) * (1 + 0.012 * settle(f, T.lockup + 14, 50));
  const y = mix(p, 880 - 0.03 * uFin(RELAIS), 476);
  return (
    <>
      <Img src={staticFile('logo.png')} style={{ position: 'absolute', left: CX - 350, top: -195.2, width: 700, height: 390.4, transform: `translateY(${y}px) rotate(0.01deg) scale(${l / 700})` }} />
      <RiseLine text="Découvrez notre site" at={T.claim} size={82} weight={550} font={MAN} color={C.encre} x={CX} y={800} />
      <Adresse f={f} />
    </>
  );
};

/** Une approche lente vers le total, relâchée quand le ticket s'ouvre. */
const approche = (f: number) => 1 + 0.045 * settle(f, T.coche[2] + 8, 24) - 0.045 * settle(f, T.devis + 3, 4.5);

const Scenes: React.FC = () => {
  const f = useCurrentFrame();
  const pan = PAN(f);
  return (
    <AbsoluteFill style={{ background: '#fff', overflow: 'hidden', width: W, height: H }}>
      {f < T.pose && <RiseLine text="Faites un tour sur notre site" at={T.invite} maxWidth={660} size={92} weight={550} font={MAN} color={C.encre} x={CX} y={314} />}
      {f >= T.page && f < T.galerie && (
        <AbsoluteFill style={{ transformOrigin: `${ROUE.x}px ${ROUE.y}px`, transform: `translate(${pan.x}px, ${pan.y}px) scale(${ZOOM(f) * plongee(f).s})` }}>
          <Tour f={f} y={yPage(f)} roue={f >= T.pose} />
        </AbsoluteFill>
      )}
      {f >= T.plonge && f < T.coche[0] && (
        <AbsoluteFill style={{ background: C.nuit, transform: f >= T.detache ? `translateY(${yTarifs(f) - 1920}px)` : undefined, clipPath: f < T.galerie ? `circle(${plongee(f).r}px at ${ROUE.x + pan.x}px ${ROUE.y + pan.y}px)` : undefined }}>
          <Vue3D id="galerie" monde={galerie} f={f} n={instantsGalerie(f)} flou={f < T.galerie + 12 ? 0.7 : 0.45} />
          <Site y={880 - 62}>
            <div style={{ width: 350, marginLeft: 70, color: '#fff' }}><Enseigne html={ecrans.projets} f={f} at={T.titre} sort={T.titreFin} /></div>
          </Site>
        </AbsoluteFill>
      )}
      {f >= T.detache && f < T.devis + 40 && (
        <AbsoluteFill style={{ background: f < T.coche[0] ? undefined : '#fff', transformOrigin: '220px 1380px', transform: `scale(${approche(f)})` }}><Tarifs f={f} /></AbsoluteFill>
      )}
      {f >= T.recul && <Vue3D id="fin" monde={fin} f={f} n={instantsFin(f)} flou={0.6} />}
      {f >= T.devis + 4 && f < T.lockup && <Page f={f} />}
      {f >= RELAIS && <Signature f={f} />}
      {f < T.pose && <Vue3D id="ouverture" monde={ouverture} f={f} n={instants(f)} flou={0.6} />}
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
