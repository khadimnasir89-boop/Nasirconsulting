// Les mots : une seule phrase, dite un morceau à la fois, sous l'objet qui la montre.
import '@fontsource/poppins/500.css';
import '@fontsource/poppins/600.css';
import React from 'react';
import { AbsoluteFill, Img, staticFile, useCurrentFrame } from 'remotion';
import { accel, BlurSweep, live, RiseLine, TypeHead, useTextLayout, WeightLine } from '../../kit';
import { COL, LOGO_K, LOGO_Y, T } from './scene';
import { approach, clamp, lerp, settle } from './trait';

export const FACE = 'Poppins, sans-serif';
export const INK = '#1B2460';
const SIZE = 74;
const Y = 1412;

/** La sortie commune : la ligne redescend derrière sa propre base. */
const Sink: React.FC<{ at: number; y?: number; h?: number; children: React.ReactNode }> = ({ at, y = Y, h = 128, children }) => {
  const f = useCurrentFrame();
  if (f >= at + 9) return null;
  const p = accel(f, at, 9, 1.5);
  return (
    <div style={{ position: 'absolute', left: 0, top: y - h / 2, width: 1080, height: h, overflow: f < at ? 'visible' : 'hidden' }}>
      <div style={{ position: 'absolute', left: 0, top: -(y - h / 2), width: 1080, height: 1920, transform: `translateY(${p * h}px)` }}>{children}</div>
    </div>
  );
};

const Typed: React.FC = () => {
  const text = 'un site à votre image';
  const L = useTextLayout(text, { fontFamily: FACE, fontWeight: 500, fontSize: SIZE, letterSpacing: '-0.015em', lineHeight: 1.2 });
  return L.ready ? <TypeHead text={text} at={T.site - 4} cps={24} accent={COL.coral} color={INK} caret align="left" x={540 - L.width / 2} y={Y} size={SIZE} font={FACE} weight={500} /> : null;
};

/** « et surtout » : porté par la montée, il ralentit sous la flèche. */
const Surtout: React.FC = () => {
  const f = useCurrentFrame();
  const a = T.launch + 9;
  const pos = (q: number) => lerp(720, 0, approach(q, a, 4.4)) - (q - a) * 0.9;
  if (f < a) return null;
  const v = Math.abs(pos(f + 0.5) - pos(f - 0.5));
  return (
    <Sink at={T.claim - 21} y={Y - 34} h={150}>
      <div style={{ position: 'absolute', left: 0, top: Y - 90, width: 1080, textAlign: 'center', fontFamily: FACE, fontWeight: 500, fontSize: 96, letterSpacing: '-0.02em', lineHeight: '140px', color: INK, transform: `translateY(${pos(f)}px)`, filter: v > 14 ? `blur(${Math.min(12, v / 14)}px)` : undefined }}>
        et surtout
      </div>
    </Sink>
  );
};

const CLAIM = { fontFamily: FACE, fontWeight: 600, fontSize: 96, letterSpacing: '-0.025em', lineHeight: 1.25 } as const;
/** Le vœu : deux lignes au-dessus de 2027 ; quand les chiffres deviennent le logo, « 2027 » rejoint la phrase. */
const Claim: React.FC = () => {
  const f = useCurrentFrame();
  const l1 = useTextLayout('Bonne et heureuse', CLAIM);
  const l2 = useTextLayout('année', CLAIM);
  const l3 = useTextLayout('année 2027', CLAIM);
  const at = T.claim + 7;
  if (!l1.ready || !l2.ready || !l3.ready || f < at - 1) return null;
  const idle = live(f, { start: at, drift: 3, push: 0.0035, roll: 0, seed: 4 });
  const H = l1.height;
  const word = (key: string, text: string, x: number, line: number, start: number, dy = H) => {
    const p = approach(f, start, 3.6);
    return (
      <div key={key} style={{ position: 'absolute', left: 0, top: 0, transform: `translate(${x - 12}px, ${line * H * 0.96}px)`, height: H, overflow: 'hidden', padding: '0 12px' }}>
        <span style={{ ...CLAIM, display: 'block', whiteSpace: 'pre', color: INK, transform: `translateY(${(1 - p) * dy}px)` }}>{text}</span>
      </div>
    );
  };
  const w = l1.words;
  const x1 = 540 - l1.width / 2;
  const join = settle(f, T.lockup + 2, 5.5);
  const x2 = lerp(540 - l2.width / 2, 540 - l3.width / 2, join);
  return (
    <div style={{ position: 'absolute', left: 0, top: 428, width: 1080, height: 300, transform: `scale(${idle.scale})`, transformOrigin: '540px 130px', willChange: 'transform' }}>
      {word('a', 'Bonne', x1 + w[0].x, 0, at)}
      {word('b', 'et', x1 + w[1].x, 0, at + 3)}
      {word('c', 'heureuse', x1 + w[2].x, 0, at + 6)}
      {word('d', 'année', x2, 1, at + 10)}
      {f > T.lockup + 7 && word('e', '2027', x2 + l3.words[1].x, 1, T.lockup + 8)}
    </div>
  );
};

const LETTERS = [[0, 124], [148, 276], [279, 404], [424, 452], [482, 594], [668, 809], [822, 978], [998, 1122], [1148, 1273], [1292, 1425], [1449, 1657], [1678, 1706], [1740, 1864], [1880, 2021]];
/** Le logo officiel : une lumière passe sur les traits et laisse le fichier d'origine à sa place exacte. */
const Logo: React.FC = () => {
  const f = useCurrentFrame();
  if (f < T.lockup + 18) return null;
  const k = LOGO_K;
  const w = 1207 * k;
  const h = 823 * k;
  const cy = 960 - LOGO_Y;
  const p = clamp((f - (T.lockup + 18)) / 18);
  const e = p * p * (3 - 2 * p);
  const front = lerp(-22, 122, e);
  const mask = `linear-gradient(112deg, #000 ${front - 14}%, transparent ${front}%)`;
  const wy = cy + (955 - 411.5) * k;
  const push = 1 + 0.00042 * Math.max(0, f - T.lockup - 37);
  return (
    <AbsoluteFill style={{ transform: `scale(${push})`, transformOrigin: `540px ${cy}px`, willChange: 'transform' }}>
      <div style={{ position: 'absolute', left: 540 - w / 2 - 30, top: cy - h / 2 - 30, width: w + 60, height: h + 60, background: COL.day, WebkitMaskImage: mask, maskImage: mask }}>
        <Img src={staticFile('brand/nc-mark-alpha.png')} style={{ position: 'absolute', left: 30, top: 30, width: w, height: h }} />
      </div>
      {LETTERS.map(([a, b], i) => {
        const q = approach(f, T.lockup + 24 + i * 1.3, 3.4);
        return (
          <div key={i} style={{ position: 'absolute', left: 540 + (a - 1 - 1010.5) * k, top: wy, width: (b - a + 2) * k, height: 172 * k, overflow: 'hidden' }}>
            <Img src={staticFile('brand/nc-wordmark-alpha.png')} style={{ position: 'absolute', left: -(a - 1) * k, top: 0, width: 2021 * k, height: 172 * k, maxWidth: 'none', transform: `translateY(${(1 - q) * 172 * k}px)` }} />
          </div>
        );
      })}
    </AbsoluteFill>
  );
};
const Url: React.FC = () => {
  const f = useCurrentFrame();
  const at = T.lockup + 46;
  if (f < at) return null;
  const p = approach(f, at, 4);
  return (
    <div style={{ position: 'absolute', left: 0, top: 1304, width: 1080, height: 72, overflow: 'hidden', textAlign: 'center' }}>
      <div style={{ fontFamily: FACE, fontWeight: 500, fontSize: 48, lineHeight: '72px', letterSpacing: '-0.01em', color: INK, transform: `translateY(${(1 - p) * 72}px)` }}>nasirconsulting.com</div>
    </div>
  );
};

export const Texts: React.FC = () => {
  const f = useCurrentFrame();
  const on = (a: number, b: number) => f >= a && f < b;
  return (
    <AbsoluteFill>
      <AbsoluteFill>
        {on(T.hello - 4, T.cap - 2) && <RiseLine text="Nous vous souhaitons" at={T.hello - 2} gap={5} leaveAt={T.cap - 15} size={SIZE} color={INK} font={FACE} weight={500} y={Y} />}
        {on(T.cap - 6, T.marque) && (
          <Sink at={T.marque - 13}>
            <WeightLine text="un cap clair" times={[T.cap - 4, T.cap, T.cap + 6]} size={SIZE + 8} color={INK} born={COL.coral} font={FACE} weight={500} y={Y} blur={10} />
          </Sink>
        )}
        {on(T.marque - 8, T.site) && (
          <Sink at={T.site - 14}>
            <BlurSweep text="une marque remarquée" at={T.marque - 6} speed={1.1} soft={6} size={SIZE} color={INK} font={FACE} weight={500} y={Y} />
          </Sink>
        )}
        {on(T.site - 8, T.commu) && (
          <Sink at={T.commu - 13}>
            <Typed />
          </Sink>
        )}
        {on(T.commu - 6, T.result) && (
          <Sink at={T.result - 13}>
            <WeightLine text="une communauté fidèle" times={[T.commu - 3, T.commu + 5, T.commu + 18]} size={SIZE - 2} color={INK} born={COL.coral} font={FACE} weight={500} y={Y} blur={10} />
          </Sink>
        )}
        {on(T.result - 6, T.launch + 4) && <RiseLine text="de beaux résultats" at={T.result - 3} gap={6} leaveAt={T.launch - 12} size={SIZE + 2} color={INK} font={FACE} weight={500} y={Y} />}
      </AbsoluteFill>
      <Surtout />
      <Claim />
      <Logo />
      <Url />
    </AbsoluteFill>
  );
};
