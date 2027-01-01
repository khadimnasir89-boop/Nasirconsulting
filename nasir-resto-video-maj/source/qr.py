import cv2,sys
v=cv2.VideoCapture(sys.argv[1]);d=cv2.QRCodeDetector()
for f in map(int,sys.argv[2:]):
    v.set(1,f);ok,i=v.read();print(f,[x for s in(1,2) for x in d.detectAndDecodeMulti(cv2.resize(i,None,fx=s,fy=s))[1]])
