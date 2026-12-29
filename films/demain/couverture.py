"""image de couverture : le car au-dessus de la Terre, titre et question du film"""
import cv2; from plans import *; import textes as tx
E = Moteur(1080, 1920); E.pxmin = 1.5; P = G(E); P.hz = 2.1; im = P.image(3, 40).astype('f4') / 255
T = tx.Toile(); T.rond(84, 262, 176, 271, 4.5, tx.CORAIL); tx.ligne(T, 'Nasir Consulting', 196, 280, 50, 0, 999, n='manrope', t=40, ax=700); tx.ligne(T, 'Demain.', 78, 440, 50, 0, 999, t=182, ax=112); tx.ligne(T, 'Et vous,', 86, 548, 50, 0, 999, n='manrope', t=66, ax=700); tx.ligne(T, 'qui vous remarque ?', 86, 628, 50, 0, 999, n='manrope', t=66, ax=700); T.ombre()
o = im * (1 - T.a[..., 3:]) + T.a[..., :3]; cv2.imwrite('livraison/couverture-demain.jpg', (np.clip(o, 0, 1) * 255 + .5).astype('u1')[..., ::-1], [cv2.IMWRITE_JPEG_QUALITY, 93])
