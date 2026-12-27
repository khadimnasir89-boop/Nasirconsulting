// Le temps du film de 60 secondes. 30 images par seconde, 16 images par temps (112,5 à la minute), 64 par mesure.
export { CX, H, HAUT, ROUE, S, W } from '../main/temps';
export const T = {
  // les questions, la roue des pages
  chutes: [-2, 28, 47, 64, 80, 96], emboite: 128, retourne: 146, invite: 152, part: 204,
  // l'accueil, sur téléphone et sur ordinateur
  hero: 212, ecrans: 284, rentre: 336,
  // les six métiers
  touches: [368, 384, 400, 416, 432, 448], plonge: 490,
  // les réalisations, une étude de cas
  galerie: 512, titre: 520, titreFin: 572, tuile: 580, cas: 606, livrables: 660,
  // les films
  films: 726, plein: 784, bandes: 824, terrasse: 864,
  // les logiciels
  qr: 908, menuResto: 916, suit: 964, paie: 996, madia: 1032, facture: 1080, creances: 1104, relance: 1128,
  // l'agence
  agence: 1150, logos: 1254,
  // le menu, les tarifs, le contact
  entete: 1288, menu: 1298, choix: 1330, tarifs: 1336, coche: [1376, 1424], contact: 1472, appel: 1540,
  // la fin
  recul: 1568, lockup: 1632, claim: 1642, adresse: 1656, end: 1800,
} as const;
