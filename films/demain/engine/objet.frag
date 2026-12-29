#version 450
in vec3 wp; in vec3 wn; in vec2 uv; flat in float mat; in float ao; flat in vec4 P; flat in vec4 C; in vec3 lp;
layout(location=0) out vec4 o; uniform float allume; uniform sampler2D envT; uniform float envK;
//INCLUDE commun
// P : graine, lumiere, -, -   C : couleur, force
vec3 pal(int i){return i==0?vec3(.80,.40,.02):i==1?vec3(.02,.07,.42):i==2?vec3(.72,.045,.025):i==3?vec3(.02,.27,.10):i==4?vec3(.82,.76,.66):vec3(.05,.38,.52);}
vec3 wax(vec2 p,float k){int a=int(k)%6;vec3 c=pal(a),d=pal((a+2)%6);vec2 g=fract(p)-.5;vec2 i=floor(p);float r=length(g);float m=smoothstep(.04,.0,abs(r-.30)-.03)+smoothstep(.13,.09,r);return mix(c,d,clamp(m,0.,1.))*.85;}
void main(){
 vec3 N=normalize(wn),V=cam-wp;float dist=length(V);V/=dist;if(dot(N,V)<0.)N=-N;vec3 base=vec3(.5),em=vec3(0),f0=vec3(.04);float rough=.7,A=ao,refl=0.,ombre=1.;int m=int(mat+.5);
 float sd=P.x;
 if(m==20){ // coque peinte
  float s=uv.x,k=uv.y;int c0=int(sd*5.99);int a=c0,b=(c0+1)%6,c=4,d=(c0+3)%6;base=pal(a);
  if(k>1.5)base=pal(d);else if(k>.80)base=mix(pal(c),pal(b),step(.5,fract(s*1.6+(k-.80)*2.5)));else if(k>.74)base=pal(d);
  else if(k>.40){float t=(k-.40)/.34;vec2 g=vec2(fract(s*.85)-.5,t-.5);float lz=abs(g.x)*1.15+abs(g.y);float fl=length(g*vec2(1.18,.55));float n=floor(s*.85);base=pal(b);if(lz<.47)base=pal(c);if(lz<.40)base=mod(n,2.)<.5?pal(d):pal(a);if(fl<.13)base=pal(c);if(fl<.075)base=pal(b);}
  else if(k>.34)base=pal(c);else base=pal(a)*.8;
  float oe=length(vec2((abs(s)-5.0)*1.,(k-.57)*1.0)*vec2(1.6,3.2));if(oe<.42)base=vec3(.85);if(oe<.24)base=vec3(.02,.05,.25);if(oe<.12)base=vec3(.01);
  base*=.82+.25*fbm(vec2(s*3.,k*9.)+sd*9.,3);rough=.42;refl=.8;}
 else if(m==21){base=vec3(.17,.085,.040)*(.7+.5*fbm(lp.xz*vec2(9.,1.5),3));}
 else if(m==22){base=wax(lp.xy*vec2(6.,6.)+lp.z*6.,uv.x+sd*6.);rough=.92;}
 else if(m==23){base=vec3(.105,.050,.028);rough=.5;f0=vec3(.035);}
 else if(m==24){em=vec3(.45,.66,1.)*1.7*P.y;}
 else if(m==25){base=vec3(.72,.68,.62)*(.88+.18*fbm(uv*vec2(.8,.25),3));float w=sdR(vec2(fract(uv.x/8.)-.5,(mod(uv.y,9.)-5.)/3.),vec2(.05,.26),.04);if(w<0.){base=vec3(.02);em+=vec3(1.,.62,.28)*3.;}}
 else if(m==26){float n=fbm(wp.xz*.12+wp.y*.1,5);base=mix(vec3(.045,.036,.032),vec3(.13,.095,.07),n);base=mix(base,vec3(.020,.036,.012),smoothstep(.55,.9,N.y)*smoothstep(.35,.6,n));N=normalize(N+.7*(vec3(vn3(wp*.6),vn3(wp*.6+9.),vn3(wp*.6+21.))-.5));base*=mix(.35,1.,smoothstep(0.,3.,wp.y));rough=.85;}
 else if(m==27){em=C.rgb*6.*P.y;}
 else if(m==28){base=vec3(.01);refl=1.6;rough=.08;em=vec3(1.,.62,.32)*.35*P.y;}
 else if(m==29){base=C.rgb*.5;refl=1.;rough=.25;}
 else if(m==30){base=vec3(.02);em=vec3(1.,.85,.6)*(6.*P.y+.3)*(.6+.4*step(.08,fract(uv.x*.55)));}
 else if(m==31){base=vec3(.42,.035,.022);rough=.45;refl=.5;}
 else if(m==32){base=C.rgb;rough=.9;}
 else if(m==33){ // sable : rides du vent, ombre portee calculee (uv.x)
  float pxs=dist*.0016;float a1=wp.x*.93+wp.z*.37+2.6*vn(wp.xz*.22)+.7*vn(wp.xz*1.1);float r1=1.-smoothstep(.03,.16,pxs);float cr=cos(a1*15.)*r1;float pl=1.-smoothstep(.70,.95,N.y);
  N=normalize(N+vec3(.93,0.,.37)*(sin(a1*15.)+.35*sin(a1*30.+1.))*.17*r1*(1.-pl*.7)+.10*(vec3(vn3(wp*vec3(9.,9.,9.)),.5,vn3(wp*9.+40.))-.5)*r1);
  float n=fbm(wp.xz*.045,4);base=mix(vec3(.50,.235,.085),vec3(.64,.36,.155),n)*(.94+.08*cr);f0=vec3(.02);rough=.95;ombre=uv.x;float gl=step(.9965,h3(floor(wp*38.)))*(1.-smoothstep(4.,26.,dist));em+=sunCol*gl*ombre*.25*max(dot(N,sunDir),0.);A*=mix(.62,1.,ombre);}
 else if(m==34){float t=uv.y;base=mix(vec3(.030,.034,.010),mix(vec3(.24,.17,.055),vec3(.13,.13,.035),sd),t);rough=.8;vec3 tr=base*sunCol*.35*pow(max(dot(-V,normalize(vec3(sunDir.x,.05,sunDir.z))),0.),2.)*t;em+=tr;N=normalize(mix(N,vec3(0,1,0),.6));}
 else if(m==35){float k=h2(floor(vec2(wp.z*3.33+.5,3.)));base=vec3(.155,.082,.040)*(.65+.7*k)*(.75+.4*fbm(vec2(lp.x*1.4,lp.z*26.),3));rough=.55;refl=.35;}
 else if(m==36){vec2 e=vec2(atan(lp.z,lp.x+2.55)*2.55,lp.y*13.);vec2 g=fract(e)-.5;float d=length(g);em=vec3(1.,.50,.17)*(d<.17?9.:.28+.5*exp(-d*3.))*P.y;base=vec3(.10,.045,.018);}
 else if(m==37){float n=fbm(wp.xz*.35,5),n2=vn(wp.xz*3.1);base=mix(vec3(.105,.060,.030),vec3(.20,.125,.058),n)*(.8+.35*n2);base=mix(base,vec3(.060,.055,.020),smoothstep(.45,.75,fbm(wp.xz*.12+7.,4))*.8);base*=mix(.30,1.,smoothstep(.0,.45,wp.y));N=normalize(N+.35*(vec3(vn(wp.xz*2.3),.5,vn(wp.xz*2.3+31.))-.5));rough=.9;}
 else if(m==38){vec2 q=uv*vec2(13.,23.);vec2 g=fract(q)-.5;float an=atan(g.y,g.x),r=length(g);float da=smoothstep(.03,-.03,r-.30-.09*cos(an*6.));float b=smoothstep(.012,.0,abs(uv.x-.5)-.10)*step(.36,uv.y)*step(uv.y,.64);base=mix(vec3(.70,.63,.52),vec3(.60,.53,.42),da);f0=vec3(.030+.028*da);rough=mix(.74,.56,da);float hem=smoothstep(.965,.972,abs(uv.y-.5)*2.);base=mix(base,vec3(.62,.36,.09),hem);float cou=length((uv-vec2(.5,.487))*vec2(1.50,2.74)/vec2(.115,.135));if(cou<2.1&&cou>1.){float mo=.5+.5*sin(atan(uv.y-.487,(uv.x-.5)*.55)*22.);base=mix(base,vec3(.62,.34,.07),step(.35,mo)*step(cou,1.9));}}
 else if(m==39){float pli=.75+.35*sin(lp.y*90.+lp.x*40.*sin(lp.z*20.));base=vec3(.68,.055,.030)*pli;f0=vec3(.06);rough=.45;}
 else if(m==40){base=vec3(.03);f0=vec3(.95,.62,.22);rough=.22;refl=3.;}
 float oC=ombreCiel(wp,N);vec3 amb=ambient(N)*A*oC;vec3 col=base*amb+lum(base,rough,f0,N,V,sunDir,sunCol)*(m==33?ombre:A)*ombreSol(wp,N);if(nL>0)col+=points(base,rough,f0,N,V,wp);
 if(refl>0.){float nv=max(dot(N,V),.02);vec3 R=reflect(-V,N);vec3 rf=skyL(normalize(vec3(R.x,abs(R.y)+.03,R.z)),3.);rf=mix(ambDn*1.5+vec3(.05,.03,.015)*allume,rf,smoothstep(-.15,.35,R.y));col+=rf*(.04+.96*pow(clamp(1.-nv,0.,1.),5.))*refl;}
 o=vec4(fog(col+em,wp),1);}
