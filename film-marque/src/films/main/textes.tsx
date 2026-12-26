// Les mots : les répliques sous l'action, la phrase de l'agence, la conclusion, puis le logo.
import React, { useLayoutEffect, useRef } from 'react';
import { AbsoluteFill, Img, staticFile, useCurrentFrame } from 'remotion';
import { accel, RiseLine, useTextLayout } from '../../kit';
import { clamp, lerp, settle, smooth } from './maths';
import { CAPS, RED, T } from './scene';

export const FACE = 'Poppins, sans-serif';
const INK = '#1B2460';
const CORAIL = '#E8453C';
const Y = 1498;
const app = (f: number, a: number, hl: number) => (f <= a ? 0 : 1 - Math.pow(2, -(f - a) / hl));

/** Une réplique : les mots tombent au rythme de la voix, à leur place définitive. */
const Line: React.FC<{ t: string; a: number; b: number; w: number[]; ink: string; y?: number }> = ({ t, a, b, w, ink, y = Y }) => {
  const f = useCurrentFrame();
  const style = { fontFamily: FACE, fontWeight: 600, fontSize: 80, letterSpacing: '-0.02em', lineHeight: 1.25 } as const;
  const L = useTextLayout(t, style);
  if (!L.ready || f < a || f >= b) return null;
  const k = Math.min(1, 900 / L.width);
  const words = t.split(' ').map((m, i) => ({ w: m, at: w[i] - 1.5 })); // chaque mot arrive quand il est dit
  return (
    <div style={{ position: 'absolute', left: 540 - L.width / 2, top: y - L.height / 2, width: L.width, height: L.height, transform: `scale(${k})` }}>
      {words.map(({ w, at }, i) => {
        const p = app(f + 1, at, 1.6);
        return f + 1 > at ? (
          <span key={i} style={{ ...style, position: 'absolute', left: 0, top: 0, whiteSpace: 'pre', color: ink, transform: `translate(${L.words[i].x}px, ${(1 - p) * 26}px) scale(${lerp(0.86, 1, p)})`, transformOrigin: '50% 80%' }}>
            {w}
          </span>
        ) : null;
      })}
    </div>
  );
};

const STEPS = [
  { at: T.histoire + 4, w: 'une histoire' },
  { at: T.nom, w: 'un nom' },
  { at: T.visage, w: 'un visage' },
  { at: T.voix, w: 'une voix' },
];
/** « On lui donne… » : la phrase reste, seul le dernier morceau change. */
const Agence: React.FC = () => {
  const f = useCurrentFrame();
  if (f < T.histoire - 6 || f > T.retour) return null;
  const out = accel(f, T.retour - 16, 10, 1.5);
  const H = 150;
  return (
    <div style={{ position: 'absolute', left: 0, top: 1326, width: 1080, height: 260, overflow: 'hidden' }}>
      <div style={{ transform: `translateY(${out * 270}px)` }}>
        <RiseLineLocal at={T.histoire - 5} />
        <div style={{ position: 'absolute', left: 0, top: 88, width: 1080, height: H, overflow: 'hidden' }}>
          {STEPS.map(({ at, w }, i) => {
            const inn = app(f, at, 3.4);
            const nx = STEPS[i + 1]?.at ?? 1e9;
            const o = accel(f, nx - 7, 8, 1.55);
            if (f < at || o >= 1) return null;
            return (
              <div key={w} style={{ position: 'absolute', left: 0, top: 0, width: 1080, textAlign: 'center', fontFamily: FACE, fontWeight: 600, fontSize: 116, lineHeight: `${H}px`, letterSpacing: '-0.03em', color: CORAIL, transform: `translateY(${(1 - inn) * H - o * H}px)` }}>
                {w}
              </div>
            );
          })}
        </div>
      </div>
    </div>
  );
};
const RiseLineLocal: React.FC<{ at: number }> = ({ at }) => {
  const f = useCurrentFrame();
  const p = app(f, at, 3.6);
  return (
    <div style={{ position: 'absolute', left: 0, top: 0, width: 1080, height: 90, overflow: 'hidden', textAlign: 'center' }}>
      <div style={{ fontFamily: FACE, fontWeight: 500, fontSize: 66, lineHeight: '90px', letterSpacing: '-0.02em', color: INK, transform: `translateY(${(1 - p) * 92}px)` }}>On lui donne</div>
    </div>
  );
};

const Conclusion: React.FC = () => {
  const f = useCurrentFrame();
  if (f < T.claim || f > T.lockup + 2) return null;
  const st = { position: 'absolute', left: 0, width: 1080, textAlign: 'center', fontFamily: FACE, fontWeight: 600, letterSpacing: '-0.03em', color: '#fff' } as const;
  const row = (key: string, text: string, top: number, size: number, a: number, b: number) => {
    const h = size * 1.3;
    const p = app(f, a, 3.6);
    const o = accel(f, b, 8, 1.55);
    if (f < a || o >= 1) return null;
    return (
      <div key={key} style={{ position: 'absolute', left: 0, top, width: 1080, height: h, overflow: 'hidden' }}>
        <div style={{ ...st, top: 0, fontSize: size, lineHeight: `${h}px`, transform: `translateY(${(1 - p) * h + o * h}px)` }}>{text}</div>
      </div>
    );
  };
  return (
    <>
      {row('a', 'Ne vendez pas', 800, 116, T.claim + 1, T.claim + 36)}
      {row('b', 'un produit', 944, 116, T.claim + 6, T.claim + 37)}
      {row('c', 'Vendez', 1130, 116, T.claim + 45, T.lockup - 9)}
      {row('d', 'une émotion', 1270, 148, T.claim + 50, T.lockup - 8)}
    </>
  );
};

// ---------------------------------------------------------------- le logo naît du rouge
const K = 0.42;
const CX = 955.5;
const CY = 411.5;
const LY = 690;
const LETTERS = [[0, 124], [148, 276], [279, 404], [424, 452], [482, 594], [668, 809], [822, 978], [998, 1122], [1148, 1273], [1292, 1425], [1449, 1657], [1678, 1706], [1740, 1864], [1880, 2021]];
const mixHex = (a: string, b: string, p: number) => `rgb(${[1, 3, 5].map((i) => Math.round(lerp(parseInt(a.slice(i, i + 2), 16), parseInt(b.slice(i, i + 2), 16), p))).join(',')})`;
const Logo: React.FC = () => {
  const f = useCurrentFrame();
  const ref = useRef<HTMLCanvasElement>(null);
  const t0 = T.lockup;
  useLayoutEffect(() => {
    const c = ref.current;
    if (!c) return;
    const g = c.getContext('2d') as CanvasRenderingContext2D;
    g.setTransform(1, 0, 0, 1, 0, 0);
    g.fillStyle = '#F8F9FD';
    g.fillRect(0, 0, 1080, 1920);
    // 1. le rouge se referme en disque ; 2. le disque s'ouvre en arc : c'est le « c » du logo
    const q = smooth(clamp((f - t0 + 3) / 20));
    const R = Math.exp(lerp(Math.log(1250), Math.log(387 * K), q));
    const m = settle(f, t0 + 13, 4.2);
    const x = lerp(540, 540 + (1186 - CX) * K, q);
    const y = lerp(960, LY + (387 - CY) * K, q);
    const inn = lerp(0, 212 * K, m);
    const a0 = lerp(-Math.PI * 1.15, (-129 * Math.PI) / 180, m);
    const a1 = lerp(Math.PI * 0.85, (-19.5 * Math.PI) / 180, m);
    g.fillStyle = mixHex(RED, '#E94443', smooth(clamp((f - t0) / 17)));
    g.beginPath();
    g.arc(x, y, R, a0, a1);
    if (inn > 0.5) g.arc(x, y, inn, a1, a0, true);
    g.closePath();
    g.fill();
    // 3. le « n » se trace d'un seul geste
    const d = smooth(clamp((f - t0 - 12) / 22));
    if (d > 0) {
      g.save();
      g.translate(540, LY);
      g.scale(K, K);
      g.translate(-CX, -CY);
      const p = new Path2D('M440.5 719L440.5 312A223.5 223.5 0 0 1 887.5 312L887.5 435A298.5 298.5 0 0 0 1467 543');
      const len = 407 + 702 + 123 + 298.5 * 2.74;
      g.strokeStyle = '#252F60';
      g.lineWidth = 176;
      g.lineCap = d < 0.97 ? 'round' : 'round';
      g.setLineDash([len * d, 9999]);
      g.stroke(p);
      g.restore();
    }
  }, [f, t0]);
  if (f < t0 - 3) return null;
  const avance = 1 + 0.00032 * Math.max(0, f - t0 - 20); // le logo avance encore, très lentement
  const w = 1207 * K;
  const h = 823 * K;
  const front = lerp(-22, 122, smooth(clamp((f - t0 - 33) / 14)));
  const mask = `linear-gradient(112deg, #000 ${front - 14}%, transparent ${front}%)`;
  const wy = LY + (955 - CY) * K;
  return (
    <AbsoluteFill style={{ background: '#F8F9FD' }}>
     <AbsoluteFill style={{ transform: `scale(${avance})`, transformOrigin: '540px 900px', willChange: 'transform' }}>
      <canvas ref={ref} width={1080} height={1920} style={{ position: 'absolute', left: 0, top: 0 }} />
      <div style={{ position: 'absolute', left: 540 - w / 2 - 34, top: LY - h / 2 - 34, width: w + 68, height: h + 68, background: '#F8F9FD', WebkitMaskImage: mask, maskImage: mask }}>
        <Img src={staticFile('brand/nc-mark-alpha.png')} style={{ position: 'absolute', left: 34, top: 34, width: w, height: h }} />
      </div>
      {LETTERS.map(([a, b], i) => {
        const p = app(f, t0 + 30 + i * 1.2, 3.4);
        return (
          <div key={i} style={{ position: 'absolute', left: 540 + (a - 1 - 1010.5) * K, top: wy, width: (b - a + 2) * K, height: 172 * K, overflow: 'hidden' }}>
            <Img src={staticFile('brand/nc-wordmark-alpha.png')} style={{ position: 'absolute', left: -(a - 1) * K, top: 0, width: 2021 * K, height: 172 * K, maxWidth: 'none', transform: `translateY(${(1 - p) * 172 * K}px)` }} />
          </div>
        );
      })}
      <RiseLine text="Votre marque a une histoire" at={t0 + 55} gap={3} size={60} color={INK} font={FACE} weight={500} y={1180} />
      <RiseLine text="Racontons-la" at={t0 + 110} size={76} color={CORAIL} font={FACE} weight={600} y={1276} />
      <Url at={t0 + 122} />
     </AbsoluteFill>
    </AbsoluteFill>
  );
};
const Url: React.FC<{ at: number }> = ({ at }) => {
  const f = useCurrentFrame();
  const p = app(f, at, 3.8);
  return (
    <div style={{ position: 'absolute', left: 0, top: 1382, width: 1080, height: 70, overflow: 'hidden', textAlign: 'center' }}>
      <div style={{ fontFamily: FACE, fontWeight: 500, fontSize: 46, lineHeight: '70px', color: INK, transform: `translateY(${(1 - p) * 72}px)` }}>nasirconsulting.com</div>
    </div>
  );
};

const serre = (f: number) => (f >= T.dimanche && f < T.dernier) || (f >= T.caisse && f < T.prix);
export const Textes: React.FC = () => {
  const f = useCurrentFrame();
  return (
    <AbsoluteFill>
      {CAPS.map((c) => (f >= c.a - 2 && f < c.b ? <Line key={c.a} t={c.t} a={c.a} b={c.b} w={c.w} ink={serre(c.a) ? INK : '#fff'} y={serre(c.a) ? 1486 : Y} /> : null))}
      <Agence />
      <Conclusion />
      <Logo />
    </AbsoluteFill>
  );
};
