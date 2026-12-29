"""photo de la page : le premier instant du plan F, cadre plus large (900 x 1180), meme camera"""
from plans import *; import cv2
E = Moteur(1080, 1416); E.pxmin = 1.4; P = F(E); im = P.image(0, 20); Image.fromarray(im).save('out/photo.png')
