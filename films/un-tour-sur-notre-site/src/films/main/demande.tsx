// La demande : le total se range dans l'estimation, le nom et le projet s'écrivent, l'accord, l'envoi, la réponse du site.
import React from 'react';
import { AbsoluteFill, Img, staticFile } from 'remotion';
import { approach, clamp, follow, mix, settle } from '../../kit/motion';
import { Doigt, Enseigne, Site } from './page';
import { ecrans } from './site/code';
import { Ticket, yTicket } from './tarifs';
import { S, T } from './temps';

const h1 = ecrans.contact.slice(ecrans.contact.indexOf('<h1'), ecrans.contact.indexOf('</h1>') + 5);
/** Le numéro, en grand, au bas de toutes les pages du site. */
const TEL = '<p style="--rf:0.3594"><span class="n360-ens__f" style="--fk:23.975;--fw:110;--fd:-0.077em">+221 77</span><span class="n360-ens__f" style="--fk:23.653;--fw:89;--fd:-0.038em">592 43 33</span></p>';
/** Hauteurs dans la page, en px du site. */
const Y = { carte: 130, hCarte: 377, nom: 540, projet: 660, accord: 845, bouton: 932, merci: 1016 };
const VUES = { carte: 186, champs: 640 - Y.nom * S, envoi: 640 - Y.nom * S - 190, merci: 880 - (Y.merci + 72) * S };
export const yDemande = (f: number) =>
  follow(f, [[0, VUES.carte + 1500], [T.devis + 3, VUES.carte]], 4.6) + (f > T.champs - 4 ? follow(f, [[0, 0], [T.champs - 3, VUES.champs - VUES.carte], [T.accord - 14, VUES.envoi - VUES.carte], [T.merci - 1, VUES.merci - VUES.carte]], 4.6) : 0) - 8 * settle(f, T.devis + 26, 14) * (1 - settle(f, T.champs - 3, 4.6));

const rgb = (a: number[], b: number[], p: number) => `rgb(${a.map((v, i) => Math.round(mix(p, v, b[i]))).join(',')})`;
const Leve: React.FC<{ f: number; at: number; children: React.ReactNode; style?: React.CSSProperties }> = ({ f, at, children, style }) => {
  const p = approach(f, at, 3.4);
  return f < at ? null : <div style={{ clipPath: 'inset(-2px -4px -2px -4px)', ...style }}><div style={{ transform: `translateY(${(1 - p) * 110}%)` }}>{children}</div></div>;
};
const LIGNES = [['Boutique en ligne', '750\u00a0000\u00a0FCFA'], ['Création de logo', '75\u00a0000\u00a0FCFA'], ['Réseaux sociaux Essentiel', '100\u00a0000\u00a0FCFA par\u00a0mois']];

/** La carte « Votre estimation » : elle sort du ticket, en bas, et prend sa place dans la page. */
const Carte: React.FC<{ f: number; y: number }> = ({ f, y }) => {
  const p = settle(f, T.devis + 4, 4.3);
  const t0 = yTicket(T.devis);
  const box = { x: mix(p, 0, 120), y: mix(p, t0, y + Y.carte * S), l: mix(p, 1080, 800), h: mix(p, 900, Y.hCarte * S) };
  const d = T.devis + 13;
  const fixe = p > 0.9985;
  // le clair monte dans la carte ; chaque montant change de couleur quand il passe
  const clair = Math.min(1, 1.03 * settle(f, T.devis + 5, 3.2));
  const montant = (k: number, t: string) => {
    const xa = (k ? 266.5 : 70) * S - 40;
    const xb = 264.1 * S - 40;
    const ya = t0 + 56 * S;
    const yb = y + (Y.carte + 230 + 2.5) * S;
    const q = settle(f, T.devis + 4, 4.3);
    const qx = settle(f, T.devis + (k ? 4 : 8), 3.6);
    const bas = k ? 31 * S * settle(f, T.devis + 3, 2.4) : 0;
    const yy = mix(q, ya, yb) + bas;
    const passe = clamp((box.h * clair - (box.y + box.h - yy - 30)) / 40);
    return <div key={k} style={{ position: 'absolute', left: 0, top: 0, transformOrigin: '0 0', transform: `translate(${mix(qx, xa, xb)}px, ${yy}px) scale(${mix(q, S, S * (20 / 22))})`, font: '800 22px/1.1 Archivo', letterSpacing: '-0.005em', whiteSpace: 'nowrap', color: rgb([255, 255, 255], [45, 58, 140], passe) }}>{t}</div>;
  };
  return (
    <>
      <div style={{ position: 'absolute', left: 0, top: 0, width: box.l, height: box.h, transform: `translate(${box.x}px, ${box.y}px)`, background: clair >= 1 ? '#edf0fa' : '#10183f', overflow: 'hidden', boxShadow: fixe ? undefined : `0 30px 80px rgba(16,24,63,${0.25 * Math.sin(Math.PI * clamp(p))})` }}>
        {f < T.devis + 12 && <div style={{ position: 'absolute', left: 0, top: 0, transform: `translate(${-box.x}px, ${620 * settle(f, T.devis + 3, 3)}px)` }}><div className="site" style={{ background: 'none', transformOrigin: '0 0', transform: `translateX(-40px) scale(${S})` }}><div className="masque-total"><Ticket f={f} /></div></div></div>}
        <div style={{ position: 'absolute', left: -2, top: -2, width: box.l + 4, height: box.h + 4, background: '#edf0fa', transform: `translateY(${box.h * (1 - clair)}px)` }} />
      </div>
      <Site y={y}>
        <div className="n360-contact" style={{ position: 'absolute', left: 70, top: Y.carte, width: 350, padding: 0, background: 'none' }}>
          <div className="n360-estimation" style={{ background: 'none', padding: 20, height: Y.hCarte, boxSizing: 'border-box' }}>
            <Leve f={f} at={d}><h3>Votre estimation</h3></Leve>
            <ul style={{ position: 'absolute', left: 20, top: 46, width: 310, listStyle: 'none', padding: 0 }}>
              {LIGNES.map(([a, b], i) => (
                <Leve key={a} f={f} at={d + 3 + i * 3} style={{ position: 'absolute', left: 0, top: i * 49, width: 310 }}>
                  <li style={{ minHeight: i === 2 ? 58 : 49, gap: '4px 8px', boxSizing: 'border-box' }}><span>{a}</span><strong>{b}</strong><button /></li>
                </Leve>
              ))}
            </ul>
            <dl className="n360-estimation__total" style={{ position: 'absolute', left: 20, top: 230, width: 310, margin: 0 }}>
              {['Total de départ', 'Puis chaque mois'].map((t, i) => <Leve key={t} f={f} at={d + 12 + i * 2} style={{ height: 27 }}><dt>{t}</dt></Leve>)}
            </dl>
            <Leve f={f} at={d + 17} style={{ position: 'absolute', left: 20, top: 296, width: 310 }}><p>Le devis confirme les quantités, les formats et les délais.</p></Leve>
          </div>
        </div>
      </Site>
      {montant(0, '825\u00a0000\u00a0FCFA')}
      {montant(1, '100\u00a0000\u00a0FCFA')}
    </>
  );
};

const tape = (f: number, at: number, t: string, pas: number) => t.slice(0, Math.max(0, Math.floor((f - at) / pas + (0.35 * Math.sin((f - at) * 1.7)))));
const Champ: React.FC<{ f: number; y: number; nom: string; t: string; at: number; fin: number; pas: number; h: number }> = ({ f, y, nom, t, at, fin, pas, h }) => {
  const actif = f >= at - 5 && f < fin;
  const s = f >= at + t.length * pas + 1 ? t : tape(f, at, t, pas);
  const frappe = f >= at && f < at + t.length * pas + 2;
  return (
    <div className="n360-saisie" style={{ position: 'absolute', left: 70, top: y, width: 350 }}>
      <label>{nom} <span>obligatoire</span></label>
      <div style={{ boxSizing: 'border-box', width: 350, height: h, padding: '13px 15px', border: `2px solid ${actif ? '#2d3a8c' : 'rgb(138,147,196)'}`, boxShadow: actif ? `0 0 0 ${3 * approach(f, at - 5, 1.6)}px #c9d1f4` : undefined, background: '#fff', font: '400 19px/1.4 Manrope', color: '#1b2247', whiteSpace: 'pre' }}>
        {s}
        {actif && (frappe || Math.floor((f - at) / 9) % 2 === 0) && <span style={{ display: 'inline-block', width: 2.2, height: 24, marginLeft: 1.5, verticalAlign: '-5px', background: '#cf3129' }} />}
      </div>
    </div>
  );
};

export const Demande: React.FC<{ f: number }> = ({ f }) => {
  const y = yDemande(f);
  const ac = f >= T.accord;
  const appui = f < T.envoi - 3 ? 0 : f < T.envoi + 1 ? approach(f, T.envoi - 3, 1) : 1 - approach(f, T.envoi + 1, 3);
  const m = settle(f, T.merci, 3.6);
  const py = (v: number) => VUES.envoi + v * S;
  // la caméra s'approche pendant la frappe, puis reprend sa place
  const pres = 1 + 0.055 * settle(f, T.nom - 6, 15) + 0.02 * settle(f, T.projet, 16) - 0.075 * settle(f, T.accord - 17, 6.5);
  return (
    <AbsoluteFill style={{ transformOrigin: '190px 800px', transform: `scale(${pres})` }}>
      <div style={{ position: 'absolute', left: -200, top: 0, width: 1480, height: 4200, transform: `translateY(${y - 96 * S}px)`, background: f < T.recul ? '#fff' : 'none' }} />
      <Site y={y}>
        <div style={{ position: 'relative', width: 490, height: 1560 }}>
          <div className="n360-entete" style={{ position: 'absolute', left: 70, top: 20, width: 350, background: 'none', padding: 0 }}><Enseigne html={h1} f={f} at={T.devis + 11} /></div>
          <div className="n360-contact" style={{ position: 'absolute', left: 0, top: 0, width: 490, padding: 0, background: 'none' }}>
            <Champ f={f} y={Y.nom} nom="Nom et prénom" t="Mariama Sarr" at={T.nom} fin={T.projet - 6} pas={1.7} h={56} />
            <Champ f={f} y={Y.projet} nom="Votre projet" t="Ma marque de karité" at={T.projet} fin={T.accord - 9} pas={1.62} h={120} />
            <div className="n360-saisie n360-saisie--case" style={{ position: 'absolute', left: 70, top: Y.accord, width: 350 }}>
              <label>
                <i style={{ flex: '0 0 auto', boxSizing: 'border-box', width: 26, height: 26, marginTop: 1, border: ac ? 0 : '2px solid rgb(138,147,196)', background: ac ? '#cf3129' : '#fff', display: 'grid', placeItems: 'center', transform: `scale(${ac ? 1 + 0.4 * (1 - approach(f, T.accord, 2.2)) : 1})` }}>
                  {ac && <svg width="16" height="16" viewBox="0 0 16 16"><path d="M2.5 8.5l3.6 3.6L13.5 4.4" fill="none" stroke="#fff" strokeWidth="2.6" strokeDasharray="18" strokeDashoffset={18 * (1 - clamp((f - T.accord) / 5))} /></svg>}
                </i>
                <span>J’accepte que mes informations soient utilisées pour traiter ma demande.</span>
              </label>
            </div>
            <button className="n360-bouton" style={{ position: 'absolute', left: 70, top: Y.bouton, width: 260, transform: `scale(${1 - 0.05 * appui})`, background: appui > 0.02 ? '#b92a23' : undefined }}>Envoyer ma demande</button>
            <div className="n360-tarifs" style={{ position: 'absolute', left: 70, top: 1226, width: 350, color: '#2d3a8c' }}><Enseigne html={TEL} f={f} at={T.merci + 5} /></div>
            <Img src={staticFile('site/logo.svg')} style={{ position: 'absolute', left: 70, top: 1406, width: 236, height: 42 }} />
            {f >= T.merci && (
              <p className="n360-form__message est-ok" style={{ position: 'absolute', left: 70, top: Y.merci, width: 350, boxSizing: 'border-box', clipPath: `inset(0 0 ${100 * (1 - m)}% 0)` }}>
                Merci, votre demande est bien arrivée. Nous revenons vers vous rapidement avec une première lecture de votre projet.
              </p>
            )}
          </div>
        </div>
      </Site>
      {f < T.recul && <Carte f={f} y={y} />}
      <Doigt f={f} entre={{ at: T.accord - 16, x: 1180, y: 1500 }} appuis={[{ at: T.accord, x: -40 + 88 * S + 24, y: py(Y.accord + 14) + 34 }, { at: T.envoi, x: -40 + 250 * S, y: py(Y.bouton + 40) }]} sort={{ at: T.envoi + 4, x: 1220, y: 1500 }} />
    </AbsoluteFill>
  );
};
