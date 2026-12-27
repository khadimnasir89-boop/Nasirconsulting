// L'accueil : le 360° de la roue devient le titre du site ; la page s'ouvre sur téléphone et sur ordinateur, puis défile.
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { RiseLine } from '../../kit/library/type/RiseLine';
import { approach, clamp, follow, mix, settle } from '../../kit/motion';
import { MAN } from '../main/polices';
import { Site } from '../main/page';
import { M } from './mesures';
import { CX, HAUT, ROUE, S, T } from './temps';
import { Tour } from './services';

/** Une image de séquence vidéo : `n` images, vitesse 1 = 30 par seconde. */
export const Clip: React.FC<{ nom: string; n: number; i: number; style?: React.CSSProperties }> = ({ nom, n, i, style }) => (
  <Img src={staticFile(`clips/${nom}/${String(Math.max(1, Math.min(n, Math.round(i) + 1))).padStart(3, '0')}.jpg`)} style={style} />
);
/** Une bande d'une page du site (image de 490 px du site de large), posée à sa place. */
export const Bande: React.FC<{ src: string; y: number; h: number; x?: number; l?: number; style?: React.CSSProperties; haut?: number }> = ({ src, y, h, x = 0, l = 490, style, haut = y }) => (
  <div style={{ position: 'absolute', left: x, top: haut, width: l, height: h, overflow: 'hidden', ...style }}>
    <Img src={staticFile(`tour/${src}.png`)} style={{ position: 'absolute', left: -x, top: -y, width: 490 }} />
  </div>
);
const NC = 'M0 258.1A258.1 258.1 0 0 1 516.2 258.1V358.9A178 178 0 0 0 836 466.1A90 90 0 0 1 936.2 434.9L1000 457.7C985 494 966 531 945.2 560A324.8 324.8 0 0 1 369.2 356.5L371 333V258.5A112.9 112.9 0 0 0 145.2 258.5V597.1A72.6 72.6 0 0 1 0 597.1Z';
const POINTE = 'M503.7 63.5A324.8 324.8 0 0 1 997.5 216.7L932 238.3A90 90 0 0 1 832.1 210.2A178 178 0 0 0 565.6 195.3A313.5 313.5 0 0 0 503.7 63.5Z';
const iClip = (f: number) => f - T.hero - 8;

/** Le défilement de la page, en px du site. */
const FIN = M.tourY - HAUT / S;
export const defile = (f: number) => follow(f, [[0, 0], [T.ecrans + 18, 1000], [T.ecrans + 32, FIN]], 4.6);

const Titre: React.FC<{ f: number }> = ({ f }) => {
  // le 360° part du centre de la roue (encre : 261 px de large) et rejoint sa place dans le titre
  const p = settle(f, T.hero, 4.6);
  const enc = { x: 680.5 - 40, y: 470.5, l: 556 };
  const k = mix(p, (195 * 1.29) / enc.l, 1);
  const dx = mix(p, ROUE.x - enc.x, 0) / S;
  const dy = mix(p, 906 - enc.y, 0) / S;
  const l = (i: number, t: string, fk: number, fw: number, fd: number, y: number, h: number, at: number) => {
    const q = approach(f, at, 3.6);
    return f < at ? null : (
      <div key={i} style={{ position: 'absolute', left: 60, top: y - 10, width: 380, height: h + 12, overflow: 'hidden' }}>
        <span style={{ position: 'absolute', left: 10, top: 10, fontSize: fk * 3.5, fontStretch: `${fw}%`, marginLeft: `${fd}em`, whiteSpace: 'nowrap', transform: `translateY(${(1 - q) * 118}%)` }}>{t}</span>
      </div>
    );
  };
  const nc = approach(f, T.hero + 9, 4);
  return (
    <div style={{ font: '800 40px/0.7 Archivo', color: '#2d3a8c', textTransform: 'uppercase' }}>
      {l(0, 'Agence de', 13.82, 119, -0.013, 90, 33.9, T.hero + 6)}
      {l(1, 'communication', 13.486, 77, -0.037, 132.95, 33, T.hero + 9)}
      {l(2, 'qui donne le cap', 13.824, 71, -0.034, 248.64, 33.9, T.hero + 14)}
      {f >= T.hero + 9 && (
        <svg viewBox="0 0 1000 681.3" style={{ position: 'absolute', left: 70, top: 175.08, width: 91.88, height: 62.59, overflow: 'visible', clipPath: `inset(0 ${100 * (1 - nc)}% -5% -5%)`, transform: `translateX(${-26 * (1 - nc)}px)` }}>
          <clipPath id="ncfenetre"><path d={NC} /></clipPath>
          <path d={NC} fill="#10183F" />
          <image href={staticFile(`clips/accueil/${String(Math.max(1, Math.min(86, Math.round(iClip(f)) + 1))).padStart(3, '0')}.jpg`)} x="-110" y="0" width="1212" height="681.3" preserveAspectRatio="xMidYMid slice" clipPath="url(#ncfenetre)" />
          <path d={POINTE} fill="#e8453c" />
        </svg>
      )}
      <span style={{ position: 'absolute', left: 172.4, top: 175.08, fontSize: 91.25, fontStretch: '125%', whiteSpace: 'nowrap', lineHeight: 0.7, transformOrigin: `${(enc.x + 40) / S - 172.4}px ${enc.y / S - 175.08}px`, transform: `translate(${dx}px, ${dy}px) scale(${k})` }}>360°</span>
    </div>
  );
};

/** La page d'accueil du téléphone, de l'en-tête à la roue des métiers. */
const Page: React.FC<{ f: number }> = ({ f }) => {
  const s = defile(f);
  const y = -s * S;
  const h = T.hero;
  const b = approach(f, h + 16, 4.4);
  const e = approach(f, h + 12, 4);
  const v = settle(f, h + 8, 5.4);
  return (
    <>
      <Site y={y}>
        <div style={{ position: 'relative', width: 490, height: M.tourY }}>
          <Bande src="accueil" y={283} h={315} style={{ clipPath: `inset(${0}% 0 ${100 * (1 - b)}% 0)`, transform: `translateY(${34 * (1 - b)}px)` }} />
          <Bande src="accueil" y={873} h={M.tourY - 873} />
          <div style={{ position: 'absolute', left: 0, top: 598.1, width: 490, height: 275.6, overflow: 'hidden', transform: `translateY(${300 * (1 - v)}px)` }}>
            <Clip nom="accueil" n={86} i={iClip(f)} style={{ width: 490, height: 275.6, objectFit: 'cover', transform: `scale(${1.12 - 0.1 * v})` }} />
          </div>
          <Titre f={f} />
          <Bande src="entete" y={0} h={76} style={{ transform: `translateY(${-90 * (1 - e)}px)` }} />
        </div>
      </Site>
      {s > 1500 && <Tour f={f} y={(M.tourY - s) * S} roue />}
    </>
  );
};

export const Accueil: React.FC<{ f: number }> = ({ f }) => {
  const k = settle(f, T.ecrans, 6.5) * (1 - settle(f, T.rentre, 4.5));
  if (k < 0.0004) return <AbsoluteFill style={{ background: f < T.hero + 14 ? undefined : '#fff' }}><Page f={f} /></AbsoluteFill>;
  const n = f - T.ecrans;
  const x = mix(k, 540, 770) - 540;
  const y = mix(k, 960, 1215) - 960 + 6 * Math.sin(n / 13) * k;
  const e = Math.exp(mix(k, 0, Math.log(0.44)));
  const o = settle(f, T.ecrans + 3, 7) * (1 - settle(f, T.rentre + 2, 5));
  const hB = defile(f) / FIN;
  const yB = follow(f, [[0, 0], [T.ecrans + 18, 1180], [T.ecrans + 32, 3560]], 4.6);
  return (
    <AbsoluteFill style={{ background: '#fff', perspective: 2600, perspectiveOrigin: '540px 900px', overflow: 'hidden' }}>
      <RiseLine text="Sur téléphone comme sur ordinateur" at={T.ecrans + 6} leaveAt={T.rentre + 6} maxWidth={860} size={80} weight={550} font={MAN} color="#1B2247" x={CX} y={320} />
      <div style={{ position: 'absolute', left: 0, top: 0, width: 1440, height: 900, transformOrigin: '0 0', transform: `translate3d(${mix(o, -1300, 46)}px, ${mix(o, 700, 520)}px, -120px) rotateY(${mix(o, 46, 13)}deg) rotateX(3deg) scale(.655)`, borderRadius: 26, boxShadow: '0 0 0 22px #10183f, 0 26px 0 22px #0a0f2b, 0 120px 150px rgba(16,24,63,.38)', overflow: 'visible' }}>
        <div style={{ position: 'absolute', inset: 0, borderRadius: 8, overflow: 'hidden', background: '#fff' }}>
          <Img src={staticFile('tour/bureau.png')} style={{ position: 'absolute', left: 0, top: 0, width: 1440, transform: `translateY(${-yB}px)` }} />
        </div>
      </div>
      <AbsoluteFill style={{ transform: `translate3d(${x}px, ${y}px, 0) rotateY(${-15 * k}deg) rotateX(${5 * k}deg) rotateZ(${1.5 * k}deg) scale(${e})` }}>
        <div style={{ position: 'absolute', inset: 0, borderRadius: 118 * clamp(k * 1.6), boxShadow: `0 0 0 ${34 * k}px #10183f, 16px 14px 0 ${34 * k}px #070b22, 0 190px 190px rgba(16,24,63,${0.42 * k})`, background: '#fff', overflow: 'visible' }}>
          <div style={{ position: 'absolute', inset: 0, borderRadius: 118 * clamp(k * 1.6), overflow: 'hidden' }}><Page f={f} /></div>
        </div>
      </AbsoluteFill>
      {hB < 0 && null}
    </AbsoluteFill>
  );
};
