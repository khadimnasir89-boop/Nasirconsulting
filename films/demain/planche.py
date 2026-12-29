import sys; from PIL import Image
a=[Image.open(f) for f in sys.argv[2:]]; w,h=a[0].size; n=len(a); c=min(n,int(__import__('os').environ.get('COL','4'))); r=-(-n//c); s=float(__import__('os').environ.get('ECH','1')); w2,h2=int(w*s),int(h*s)
W=Image.new('RGB',(w2*c,h2*r)); [W.paste(x.resize((w2,h2),Image.LANCZOS),(w2*(i%c),h2*(i//c))) for i,x in enumerate(a)]; W.save(sys.argv[1])
