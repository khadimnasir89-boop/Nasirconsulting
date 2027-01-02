# Boucle d'ouverture : quatre plats sur la table bleue, avec un vrai relief (profondeur calculée), 30 i/s
import cv2, numpy as np, onnxruntime as ort, subprocess, sys, os
import os as _o
W,H,FPS=int(_o.environ.get('LW',1280)),int(_o.environ.get('LH',720)),30
sess=ort.InferenceSession('dep/da2s.onnx',providers=['CPUExecutionProvider'])
def prof(a):
    s=(518, int(round(518*a.shape[1]/a.shape[0]/14))*14); b=cv2.resize(a,(s[1],s[0]),interpolation=cv2.INTER_AREA)[...,::-1].astype(np.float32)/255
    b=(b-np.array([.485,.456,.406],np.float32))/np.array([.229,.224,.225],np.float32)
    d=sess.run(None,{sess.get_inputs()[0].name:b.transpose(2,0,1)[None].astype(np.float32)})[0][0]
    d=(d-d.min())/(d.max()-d.min()); d=cv2.resize(d,(a.shape[1],a.shape[0]),interpolation=cv2.INTER_CUBIC); d=cv2.dilate(d,np.ones((5,5))); return cv2.GaussianBlur(d,(0,0),4).astype(np.float32)
# photo, largeur affichée (début, fin), point de la photo à poser, où le poser dans le cadre, glissement de caméra, durée
PLANS=[('thieb',(1000,1070),(.50,.60),(.655,.83),(-.016,.006),2.7),('yassa',(1070,1000),(.50,.60),(.65,.83),(.016,-.005),2.5),('bissap',(980,1050),(.50,.42),(.67,.73),(-.014,.006),2.4),('cover',(1400,1310),(.52,.72),(.635,.745),(.014,-.006),2.9)]
NUIT=np.array([63,24,16],np.float32)
P={}
for n,*_ in PLANS:
    a=cv2.imread(f'tuiles/{n}.jpg'); k=2048/a.shape[1]; a=cv2.resize(a,None,fx=k,fy=k,interpolation=cv2.INTER_LANCZOS4); f=cv2.GaussianBlur(a,(0,0),1.6); a=cv2.addWeighted(a,1.3,f,-.3,0); P[n]=(a,prof(a))
def lisse(x,a,b): t=np.clip((x-a)/(b-a),0,1); return t*t*(3-2*t)
def image(i,u):
    n,(l0,l1),(px,py),(tx,ty),(gx,gy),_=PLANS[i]; a,d=P[n]; h,w=d.shape; L=(l0+(l1-l0)*u)*W/1280; e=w/L
    X,Y=np.meshgrid(np.arange(W,dtype=np.float32),np.arange(H,dtype=np.float32)); x=px*w+(X-tx*W)*e; y=py*h+(Y-ty*H)*e
    z=cv2.remap(d,np.clip(x,0,w-1),np.clip(y,0,h-1),cv2.INTER_LINEAR); t=(u-.5)*2
    x+=(z-.5)*gx*w*t; y+=(z-.5)*gy*h*t
    im=cv2.remap(a,x,y,cv2.INTER_CUBIC,borderMode=cv2.BORDER_REFLECT).astype(np.float32)
    f=e*1280/W # bords de la photo et côté gauche fondus dans la nuit, haut assombri pour le titre
    m=lisse(x,10*f,(150 if n!='cover' else 220)*f)*lisse(y,6*f,130*f)*lisse(X/W,.20,.47)
    m*=.30+.70*lisse(Y/H,.16,.60); m=m[...,None]
    return NUIT*(1-m)+im*m
F=.8 # fondu entre deux plats, en secondes
deb=[];t=0
for p in PLANS: deb.append(t); t+=p[5]
D=t; N=round(D*FPS)
DEPART=F/2+.05 # la boucle s'ouvre sur un plat net
_X,_Y=np.meshgrid(np.linspace(0,1,W,dtype=np.float32),np.linspace(0,1,H,dtype=np.float32)); BIAIS=(_X*.86+_Y*.14)
def rendre(k):
    s=(k/FPS+DEPART)%D; n=len(PLANS); i=max(j for j in range(n) if deb[j]<=s+1e-6); a=s-deb[i]
    im=image(i,(a+F/2)/(PLANS[i][5]+F)).astype(np.float32)
    # a dans [0, durée] ; les volets sont centrés sur les changements
    for j,q in ((i-1,a+F/2),(i+1,a-PLANS[i][5]+F/2)):
        if 0<=q<F:
            t=q/F; t=t*t*(3-2*t); m=np.clip(((t*1.5)-BIAIS)/.5,0,1)[...,None]; m=m*m*(3-2*m)
            o,oa=(j%n),(PLANS[j%n][5]+a if j<i else a-PLANS[i][5]); autre=image(o,(oa+F/2)/(PLANS[o][5]+F)).astype(np.float32)
            im=(autre*(1-m)+im*m) if j<i else (im*(1-m)+autre*m)
    return np.clip(im,0,255).astype(np.uint8)
if __name__=='__main__':
    if len(sys.argv)>1:
        T=[rendre(int(x)) for x in sys.argv[1:]]; cv2.imwrite('plats_test.png',np.vstack([np.hstack(T[:2]),np.hstack(T[2:4])])); print(N,D); sys.exit()
    p=subprocess.Popen(['ffmpeg','-nostdin','-v','error','-y','-f','rawvideo','-pix_fmt','bgr24','-s',f'{W}x{H}','-r',str(FPS),'-i','-','-c:v','libx264','-preset','medium','-crf','12','-pix_fmt','yuv420p','plats_maitre.mp4'],stdin=subprocess.PIPE)
    for k in range(N): p.stdin.write(rendre(k).tobytes())
    p.stdin.close(); p.wait(); print('ok',N)
