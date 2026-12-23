import numpy as np, wave, sys
SR=48000;D=37.0;N=int(SR*D);R=np.random.default_rng(12)
out=sys.argv[1]
def bus():return np.zeros((N,2))
def add(b,t,x,g=1.,pan=0.):
    i=int(round(t*SR))
    if i<0:x=x[-i:];i=0
    n=min(len(x),N-i)
    if n<=0:return
    a=(pan+1)*np.pi/4;b[i:i+n,0]+=x[:n]*g*np.cos(a)*1.414;b[i:i+n,1]+=x[:n]*g*np.sin(a)*1.414
tt=lambda d:np.arange(int(SR*d))/SR
mf=lambda m:440*2**((m-69)/12)
def filt(x,lo=0,hi=1e9,o=4):
    X=np.fft.rfft(x);f=np.fft.rfftfreq(len(x),1/SR);h=1/np.sqrt(1+(f/hi)**(2*o))
    if lo:h=h*(1-1/np.sqrt(1+(f/lo)**(2*o)))
    return np.fft.irfft(X*h,len(x))
C={}
def kora(m,d=1.7):
    if ('k',m) in C:return C['k',m]
    f=mf(m);P=int(SR/f);buf=filt(R.uniform(-1,1,P*8),0,5200,2)[P*3:P*4];buf/=np.abs(buf).max();n=int(SR*d);y=np.zeros(n);dec=.996 if m<67 else .994
    k=0;cur=buf
    while k<n:                                    # Karplus-Strong, one period at a time
        e=min(P,n-k);y[k:k+e]=cur[:e];k+=P;cur=dec*(.5*cur+.5*np.roll(cur,1))
    t=tt(d)[:n];y=y*np.minimum(1,t/.0015)*np.exp(-t*1.5)+.22*np.sin(2*np.pi*f*t)*np.exp(-t*3.2)
    y*=np.minimum(1,(d-t)/.05);C['k',m]=y;return y
def bala(m,d=.6):
    if ('b',m) in C:return C['b',m]
    f=mf(m);t=tt(d);y=np.sin(2*np.pi*f*t)*np.exp(-t*9)+.32*np.sin(2*np.pi*3.93*f*t)*np.exp(-t*24)+.10*np.sin(2*np.pi*9.4*f*t)*np.exp(-t*55)
    y+=filt(R.normal(0,1,len(t)),1500,6000,2)*np.exp(-t*160)*.16;y*=np.minimum(1,t/.001);C['b',m]=y;return y
def bass(m,d=.42):
    f=mf(m);t=tt(d);y=np.sin(2*np.pi*f*t)+.38*np.sin(4*np.pi*f*t)*np.exp(-t*6)+.12*np.sin(6*np.pi*f*t)*np.exp(-t*12);return np.tanh(1.3*y)*np.minimum(1,t/.006)*np.minimum(1,(d-t)/.07)*np.exp(-t*1.6)
def pad(ms,d):
    t=tt(d);y=np.zeros((len(t),2))
    for m in ms:
        for c in (0,1):
            for dt in (-.06,.05):
                f=mf(m+dt*(1 if c else -1.2));ph=R.uniform(0,6.28)
                for h,a in ((1,1),(2,.42),(3,.2),(4,.09)):y[:,c]+=a*np.sin(2*np.pi*f*h*t+ph*h)
    e=np.minimum(1,t/.5)*np.minimum(1,(d-t)/.6);return y*e[:,None]/len(ms)/2
t=tt(.34);kick=np.sin(2*np.pi*(47*t+(118-47)/36*(1-np.exp(-36*t))))*np.exp(-t*9.5)+filt(R.normal(0,1,len(t)),900,5000,2)*np.exp(-t*220)*.22
t=tt(.09);shk=[filt(R.normal(0,1,len(t)),5500,13000,3)*np.minimum(1,t/.010)*np.exp(-t*52) for _ in range(6)]
t=tt(.3);clap=filt(R.normal(0,1,len(t)),1000,6500,2)*(np.exp(-t*24)*.7+sum(np.exp(-np.maximum(0,t-o)*260)*(t>=o) for o in (0,.011,.022))*.5)
def conga(f,d=.26,k=16):
    t=tt(d);return np.sin(2*np.pi*(f*t+f*.16/45*(1-np.exp(-45*t))))*np.exp(-t*k)+filt(R.normal(0,1,len(t)),700,4200,2)*np.exp(-t*130)*.28
cg={'o':conga(196),'l':conga(147,.32,13),'s':conga(330,.12,40)}
mel,dr,bs,pd,fx=bus(),bus(),bus(),bus(),bus();rv=bus()
# harmony: (start, end, bass midi, chord)
G,Dm,Em,Cc=(43,[67,71,74]),(38,[66,69,74]),(40,[64,67,71]),(36,[64,67,72])
ch=[(-1,1,)+Cc,(1,3)+Em,(3,5)+Cc,(5,7)+Dm]
for i,s in enumerate(range(7,31,2)):ch.append((s,s+2)+[G,Dm,Em,Cc][i%4])
ch.append((31,31.5)+Dm)
pent=[55,57,59,62,64,67,69,71,74,76,79,81,83,86,88]
sw=lambda k:.022 if k%2 else 0
for s,e,b,c in ch:
    p=pad([x-12 for x in c]+[c[0]],e-s+.55);i=int(max(0,s)*SR);j=max(0,int(-s*SR));n=min(len(p)-j,N-i);g=.30 if s<7 else .20;pd[i:i+n]+=p[j:j+n]*g;rv[i:i+n]+=p[j:j+n]*g*.3
    # kora arpeggio, 16ths = .125 s
    ar=sorted(c+[c[0]+12,c[1]+12]);pat=[0,2,1,3,2,4,3,1,0,2,4,3,1,3,2,4]
    for k in range(int(round((e-s)/.125))):
        T=s+k*.125
        if T<0:continue
        dens=[0,3,6,8,11,14] if s<5 else [0,2,3,6,8,10,11,14]
        if k%16 in dens:
            v=(.30 if k%4==0 else .22)*(1+R.uniform(-.12,.12));q=.55*np.sin(k*1.7+s);add(mel,T+sw(k),kora(ar[pat[k%16]]),v,q);add(rv,T+sw(k),kora(ar[pat[k%16]]),v*.45,-q)
    if s>=7 and s<31:
        full=s>=23
        for k,o,g in ((0,0,1),(3,0,.7),(6,0,.85),(8,12,.7),(11,0,.75),(14,7,.7)):add(bs,s+k*.125,bass(b+o),g*.40)
        for k in range(16):add(dr,s+k*.125+sw(k),shk[R.integers(6)],(.17 if k%4==2 else .085)*(1.1 if full else .8)*R.uniform(.85,1.1),.3)
        for k in (0,8) if not full else (0,4,8,12):add(dr,s+k*.125,kick,.78)
        if not full:add(dr,s+6*.125,kick,.42)
        for k,w,g in ((2,'s',.16),(3,'o',.24),(6,'o',.20),(7,'l',.26),(10,'s',.16),(11,'o',.24),(13,'s',.14),(14,'l',.24),(15,'o',.18)):
            if s>=11 or k>7:add(dr,s+k*.125+sw(k),cg[w],g*(1.05 if full else .75),-.35 if w=='l' else -.1)
        if full or s>=15:
            for k in (4,12):add(dr,s+k*.125,clap,.20 if full else .11,.08);add(rv,s+k*.125,clap,.07)
        # balafon riff on chord+pentatonic
        riff=[(0,7),(3,8),(5,7),(6,5),(8,8),(10,9),(11,8),(14,7)] if not full else [(0,9),(2,8),(3,10),(5,9),(6,8),(8,10),(10,11),(11,10),(13,9),(14,8)]
        near=lambda i:min([x+o for x in c for o in (0,12)],key=lambda z:abs(z-pent[i]))
        if s>=9:
            for k,i in riff:
                m=near(i) if k in (0,8) else pent[i];v=(.21 if full else .15)*(1.15 if k in (0,8) else .9);add(mel,s+k*.125+sw(k),bala(m),v,.35);add(rv,s+k*.125,bala(m),v*.35,-.3)
                if full:add(mel,s+k*.125+sw(k),bala(m-12),v*.45,-.3)
# intro percussion lift 5 -> 7
for k in range(16):add(dr,5+k*.125+sw(k),shk[k%6],.05+.008*k,.3)
for k,w in enumerate('oloolslo'):add(dr,6+k*.125,cg[w],.10+.02*k,-.2)
# fill 31 -> 31.5
for k in range(4):add(dr,31+k*.125,cg['lools'[k]],.36,-.2+.15*k);add(dr,31+k*.125,clap,.06+.05*k)
# final chord
f=pad([43,55,59,62,67,71],5.4);i=int(31.5*SR);t=tt(5.4);f*=np.exp(-t*.26)[:,None];pd[i:i+len(f)]+=f[:N-i]*.52;rv[i:i+len(f)]+=f[:N-i]*.2
for k,m in enumerate([55,62,67,71,74,79,83,86]):add(mel,31.5+k*.0625,kora(m),.34,-.5+k*.14);add(rv,31.5+k*.0625,kora(m),.25)
for T,m in ((33,74),(33.25,76),(33.5,79),(33.75,83),(34.5,86),(34.625,91),(34.95,79)):add(mel,T,kora(m),.25,.2);add(mel,T,bala(m),.14,-.2);add(rv,T,kora(m),.2)
# ---------- sound design on visible actions ----------
def whoosh(d,lo,hi,up=True):
    t=tt(d);x=R.normal(0,1,len(t));y=np.zeros(len(t));B=10
    for b in range(B):
        c=(b+.5)/B;fc=lo*(hi/lo)**(c if up else 1-c);w=np.exp(-((t/d-c)/.13)**2);y+=filt(x,fc*.6,fc*1.5,2)*w
    return y*np.sin(np.pi*t/d)**1.2
def pop(f=520,d=.13,up=1.9):
    t=tt(d);return np.sin(2*np.pi*f*(t+(up-1)*t*t/(2*d)))*np.exp(-t*26)*np.minimum(1,t/.002)
def tick(f=1900):
    t=tt(.05);return np.sin(2*np.pi*f*t)*np.exp(-t*120)+filt(R.normal(0,1,len(t)),2500,9000,2)*np.exp(-t*260)*.5
def tap():
    t=tt(.09);return np.sin(2*np.pi*210*t)*np.exp(-t*60)*.8+filt(R.normal(0,1,len(t)),1400,7000,2)*np.exp(-t*210)*.7
def F(T,x,g,p=0,r=.25):add(fx,T,x,g,p);add(rv,T,x,g*r,-p)
for T,f0 in ((.42,420),(1.42,500),(2.42,600)):F(T,pop(f0),.34,-.3);F(T+.1,pop(f0*1.5),.24,.35)
F(3.1,whoosh(.5,300,2600),.12);F(3.35,whoosh(.8,500,5200),.09,-.2);F(4.42,pop(330,.2,1.5),.30)
F(5.95,whoosh(.8,180,2400),.19);F(8.5,tap(),.5);F(8.55,whoosh(.45,500,3600),.10,.3);F(10.4,whoosh(.55,400,3200),.12,.3)
for T,f0 in ((11.5,470),(12.0,590),(12.5,700)):F(T,tap(),.42);F(T+.05,pop(f0,.18,2.2),.40,.3 if f0==590 else -.3)
F(13.75,tap(),.5);F(13.8,tick(1500),.16);F(15.0,tap(),.5);F(15.08,whoosh(.5,500,3600),.11,.3);F(16.3,tap(),.42)
for T in (16.66,16.84):F(T,tick(2200),.13)
F(16.95,tap(),.45);F(17.02,pop(620,.12,1.6),.2);F(18.5,tap(),.6);F(18.6,whoosh(.6,2600,240),.15)
F(19.0,whoosh(.55,250,2600),.13);F(19.75,pop(640,.12,1.7),.36,.3)
for T in (20.55,20.75,20.95):F(T,tick(1200),.05,-.3)
F(21.25,pop(440,.14,1.5),.36,-.3);F(22.0,pop(500,.14,1.5),.32,-.3)
F(22.15,whoosh(.9,200,6000),.16);F(23.05,whoosh(.5,250,2400),.10)
for b,T in enumerate((24.,24.5,25.,25.5)):
    for k in range(3):F(T+k*.055,tick(1500+b*220+k*140),.17,-.2+.2*k)
    F(T,pop(380+b*70,.18,1.8),.26,-.5 if b%2==0 else .5)
F(25.72,bala(79),.3);F(25.80,bala(86),.3);F(26.7,tap(),.62);F(27.0,pop(660,.14,1.7),.32)
F(27.8,whoosh(.4,400,2600),.09)
for b,T in enumerate((28.5,29.,29.5,30.)):F(T,pop(400+b*75,.15,1.7),.30,-.25)
F(30.5,bala(83),.22);F(30.55,whoosh(.95,180,7000),.20)
t=tt(1.8);boom=np.sin(2*np.pi*(41*t+(92-41)/12*(1-np.exp(-12*t))))*np.exp(-t*2.6)+filt(R.normal(0,1,len(t)),60,900,2)*np.exp(-t*7)*.5;add(fx,31.5,boom,.62);t=tt(1.6);add(rv,31.5,filt(R.normal(0,1,len(t)),1800,9000,2)*np.exp(-t*4),.16)
F(34.5,pop(520,.16,1.8),.26);F(34.95,tick(1700),.08)
# ---------- mix ----------
env=np.ones(N)                                                     # light pump on kicks from bar 7
for s in np.arange(7,31,.5):
    if s>=23 or (s-7)%1==0:
        i=int(s*SR);n=int(.26*SR);env[i:i+n]=np.minimum(env[i:i+n],1-.34*(1-np.linspace(0,1,n))**1.6)
L=int(1.9*SR);x=np.arange(L)/SR;wet=np.zeros((N,2))
for c in (0,1):
    ir=filt(R.normal(0,1,L),260,5600,2)*np.exp(-x*3.4);ir[:int(.012*SR)]=0;ir/=np.sqrt((ir**2).sum());M=2**21
    wet[:,c]=np.fft.irfft(np.fft.rfft(rv[:,c],M)*np.fft.rfft(ir,M),M)[:N]
y=(mel*1.5+pd*1.0+bs*.80)*env[:,None]+dr*.68+fx*1.05+wet*.75
y-=y.mean(0);y=np.tanh(y*1.15)/1.15
fade=np.ones(N);n=int(1.1*SR);fade[-n:]=np.cos(np.linspace(0,np.pi/2,n))**1.5;n=int(.02*SR);fade[:n]=np.linspace(0,1,n);y*=fade[:,None]
y=y/np.abs(y).max()*.89
w=wave.open(out,'wb');w.setnchannels(2);w.setsampwidth(2);w.setframerate(SR);w.writeframes((y*32767).astype('<i2').tobytes());w.close()
print('peak ok; rms per 2s',[round(float(20*np.log10(np.sqrt((y[i:i+2*SR]**2).mean())+1e-9)),1) for i in range(0,N,2*SR)])
for n_,b in (('mel',mel),('dr',dr),('bs',bs),('pd',pd),('fx',fx),('wet',wet)):print(n_,round(float(20*np.log10(np.sqrt((b[23*SR:31*SR]**2).mean())+1e-9)),1),round(float(20*np.log10(np.sqrt((b[0:6*SR]**2).mean())+1e-9)),1))
