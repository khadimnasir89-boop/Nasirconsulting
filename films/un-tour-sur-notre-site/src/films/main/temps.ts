// Le temps du film : tout se lit ici. 30 images par seconde, 16 images par temps (112,5 à la minute).
export const FPS = 30;
export const W = 1080;
export const H = 1920;
export const T = {
  // les questions
  chutes: [-2, 28, 47, 64, 80, 96],
  emboite: 128, retourne: 146, invite: 152,
  // la page
  page: 206, pose: 248,
  // la roue du site
  touches: [272, 296, 320], plonge: 362,
  // la galerie
  galerie: 384, titre: 392, titreFin: 462, bise: 470, detache: 502,
  // les tarifs
  coche: [528, 576, 624], devis: 684,
  // la demande
  champs: 734, nom: 741, projet: 767, accord: 808, envoi: 824, merci: 829,
  // la fin
  recul: 872, lockup: 912, claim: 922, adresse: 934, end: 1024,
} as const;
/** Échelle de l'interface : 350 px du site font 800 px du film. */
export const S = 800 / 350;
/** L'axe du film : un peu à gauche du centre, car les boutons des réseaux couvrent le bord droit. */
export const CX = 520;
/** Le centre de la roue à l'écran quand elle est posée dans la page, et son échelle (pixels par unité). */
export const ROUE = { x: CX, y: 880, u: 800 / 6.4 };
/** Le haut de la section bleue du site quand la roue est à sa place. */
export const HAUT = ROUE.y - 341.92 * S;
