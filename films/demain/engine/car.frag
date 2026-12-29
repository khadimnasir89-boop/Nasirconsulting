#version 450
in vec3 wp; in vec3 wn; in vec3 lp; in vec3 ln; in vec2 uv; flat in float mat; in float ao; flat in vec4 P; flat in vec4 C; flat in mat3 Rm;
layout(location=0) out vec4 o;
uniform sampler2D envT; uniform sampler2D atF; uniform sampler2D atM; uniform sampler2D bandT; uniform float envK; uniform float lodb; uniform float flot;
//INCLUDE commun
// P : peinture 0-1, cabine, phares, graine   C : couleur de la vague, force des anneaux
vec3 env(vec3 d,float l){return textureLod(envT,eq(d),l).rgb*envK;}
float vlat(float y,float z){float d=min(min(sdR(vec2(z+.98,y-1.62),vec2(.33,.315),.085),sdR(vec2(z+.20,y-1.62),vec2(.33,.315),.085)),min(sdR(vec2(z-1.42,y-1.62),vec2(.33,.315),.085),sdR(vec2(z-2.22,y-1.62),vec2(.33,.315),.085)));
 d=min(d,sdR(vec2(z-.62,y-1.62),vec2(.33,.315),.085));return min(d,max(sdR(vec2(z+1.86,y-1.60),vec2(.42,.335),.085),(-(z+2.42)+(y-1.27)*.42)*.92));}
vec3 tissu(vec2 p,float k){vec3 a=k<.5?vec3(.62,.05,.03):k<1.5?vec3(.03,.10,.42):k<2.5?vec3(.75,.42,.03):k<3.5?vec3(.03,.28,.14):k<4.5?vec3(.30,.13,.05):vec3(.72,.62,.50);vec3 b=k<.5?vec3(.85,.62,.10):k<1.5?vec3(.85,.80,.72):k<2.5?vec3(.55,.05,.03):k<3.5?vec3(.80,.60,.10):k<4.5?vec3(.75,.62,.45):vec3(.60,.08,.05);
 vec2 g=fract(p*7.)-.5;float m=k>3.5&&k<4.5?step(.42,abs(fract(p.y*5.)-.5)):smoothstep(.05,.0,abs(length(g)-.26))+smoothstep(.02,-.02,abs(g.x)+abs(g.y)-.12);return mix(a,b,clamp(m,0.,1.));}
void main(){
 vec3 N=normalize(wn),V=cam-wp;float dist=length(V);V/=dist;if(dot(N,V)<0.)N=-N;vec3 n=normalize(ln);vec3 lV=Rm*V; // vecteur vers la camera, repere du car
 lV=vec3(dot(vec3(Rm[0].x,Rm[1].x,Rm[2].x),V),dot(vec3(Rm[0].y,Rm[1].y,Rm[2].y),V),dot(vec3(Rm[0].z,Rm[1].z,Rm[2].z),V));
 float A=ao;vec3 em=vec3(0),base=vec3(.2),f0=vec3(.04);float rough=.5,coat=0.,crough=.06,verre=0.;
 float a=(lp.z+3.4)/6.8;a+=.035*sin(lp.y*5.+lp.x*3.)+.03*(vn3(lp*3.)-.5);float t=P.x*1.95;float fr=smoothstep(-.004,.004,t-a);float bord=(P.x>.001&&P.x<.999)?exp(-abs(t-a)*42.):0.;
 vec3 gris=vec3(.150,.155,.165)*(.82+.30*fbm(lp.zy*3.+lp.x,4));
 if(mat<.5){
  vec2 q;bool lat=false,av=false,ar=false;vec3 an=abs(n);float d=9.;
  if(an.x>.62){lat=true;bool dr=lp.x>0.;q=vec2(dr?(3.3518-lp.z)/6.7036:(lp.z+3.3518)/6.7036,(dr?0.:1430.)+1430.-(lp.y+.02)*611.);d=vlat(lp.y,lp.z);}
  else if(n.y>.70)q=vec2((lp.z+3.3518)/6.7036,2860.+672.+lp.x*611.);
  else if(n.z<0.){av=true;q=vec2((672.+lp.x*611.)/4096.,4204.+1528.-lp.y*611.);float w=-(lp.y-1.10)*(-0.910366)+(lp.z+3.02)*(0.413803);d=sdR(vec2(abs(lp.x)-.455,w-.565),vec2(.405,.335),.09);}
  else{ar=true;q=vec2((1344.+672.-lp.x*611.)/4096.,4204.+1528.-lp.y*611.);d=sdR(vec2(abs(lp.x)-.44,lp.y-1.58),vec2(.33,.33),.08);}
  vec2 tc=vec2(q.x,q.y/5732.);vec3 c0=texture(atF,tc,lodb).rgb;vec4 c1=texture(atM,tc,lodb);c0*=c0;c1.rgb*=c1.rgb;
  float s2=a+.93*c1.a;float f2=smoothstep(-.006,.006,t-s2);vec3 pe=mix(c0,c1.rgb,f2);float dif=clamp(length(c1.rgb-c0)*3.,0.,1.);
  base=mix(gris,pe,fr);rough=mix(.72,.42,fr);coat=mix(.12,1.,fr);crough=mix(.45,.07,fr);
  em+=C.rgb*bord*5.+mix(C.rgb,vec3(1.,.8,.5),.6)*dif*(P.x<.999?exp(-abs(t-s2)*26.):0.)*2.2*fr;
  float gl=1.-smoothstep(-.007,-.003,d);float jo=smoothstep(-.007,-.003,d)*(1.-smoothstep(.016,.020,d));
  if(jo>0.){base=mix(base,vec3(.012),jo);coat*=1.-jo;rough=mix(rough,.5,jo);em*=1.-jo;}
  if(gl>0.){verre=gl;
   // interieur : banquettes et passagers vus a travers la vitre
   vec3 rd=-lV;vec3 h;float k;vec3 c=vec3(0);
   if(lat){k=.45/max(abs(rd.x),.12);h=lp+rd*k;float sx=h.z*1.;float cel=floor(sx/.62);float hx=(fract(sx/.62)-.5)*.62;float r=h2(vec2(cel,P.w*31.+(lp.x>0.?5.:0.)));
    vec3 mur=vec3(.95,.60,.30)*(.55+1.5*smoothstep(1.25,2.0,h.y)*smoothstep(1.25,2.0,h.y));c=mur*(.55+.45*smoothstep(.0,.3,abs(fract(h.z*1.28)-.5)));
    float dos=sdR(vec2(hx-.17,h.y-1.18),vec2(.05,.34),.045);c=mix(c,vec3(.05,.07,.20)*(1.+1.2*smoothstep(1.2,1.5,h.y)),1.-smoothstep(0.,.02,dos));
    if(r>.26&&P.y>.0){vec2 q=vec2(hx+.05*(r-.5),h.y-1.50-.07*r);int ti=int(r*37.)%6;vec3 bo=ti==0?vec3(.42,.05,.03):ti==1?vec3(.50,.30,.04):ti==2?vec3(.03,.20,.13):ti==3?vec3(.45,.40,.33):ti==4?vec3(.04,.08,.32):vec3(.25,.05,.22);vec3 pe=mix(vec3(.070,.034,.020),vec3(.150,.078,.045),fract(r*53.));
     vec2 g=fract((h.zy+vec2(r*3.,0.))*9.)-.5;vec3 bt=bo*(.45+.55*smoothstep(1.0,1.36,h.y))*(1.+.8*smoothstep(.16,.10,length(g))*step(.5,fract(r*91.)));float bu=sdR(q+vec2(0.,.37),vec2(.215,.24),.15);c=mix(c,bt,1.-smoothstep(0.,.018,bu));
     float co=sdR(q+vec2(.0,.11),vec2(.045,.07),.03);c=mix(c,pe*.75,1.-smoothstep(0.,.012,co));float te=length(q*vec2(1.12,.90))-.098;vec2 no=q/.11;float li=.55+.75*clamp(.6*no.y+.45*no.x+.35,0.,1.);c=mix(c,pe*li*1.5,1.-smoothstep(0.,.012,te));
     float cf=fract(r*17.);if(cf<.36){float e=length((q-vec2(.018,.045))*vec2(1.02,1.18))-.118;e=max(e,-(q.y-.018+.25*q.x));vec3 fo=(ti==3?vec3(.55,.08,.05):bo.brg*1.3+.04)*(.55+.6*clamp(no.y,0.,1.))*(.85+.25*sin(q.y*120.+q.x*40.));c=mix(c,fo,1.-smoothstep(0.,.012,e));e=length(q-vec2(.10,.10))-.052;c=mix(c,fo*.8,1.-smoothstep(0.,.012,e));}
     else if(cf<.62){float e=sdR(q-vec2(0.,.088),vec2(.088,.040),.02);c=mix(c,(cf<.5?vec3(.52,.48,.42):bo*1.3)*(.6+.5*clamp(no.x+.5,0.,1.)),1.-smoothstep(0.,.012,e));}
     else{float e=max(length((q-vec2(.010,.022))*vec2(1.04,.94))-.108,-(q.y-.028+.18*q.x));c=mix(c,vec3(.012,.009,.008)*(1.+1.5*clamp(no.y-.3,0.,1.)),1.-smoothstep(0.,.012,e));}}
    c*=1.-.6*smoothstep(1.32,1.1,h.y);}
   else{k=.55/max(abs(rd.z),.12);h=lp+rd*k;c=vec3(.95,.60,.30)*(.25+1.1*smoothstep(1.3,2.0,h.y));if(av){float x=h.x+.42;float te=length(vec2(x,(h.y-1.52)*.86))-.115;float bu=sdR(vec2(x,h.y-1.10),vec2(.25,.27),.15);c=mix(c,vec3(.62,.60,.55)*.4,1.-smoothstep(0.,.02,bu));c=mix(c,vec3(.10,.050,.030),1.-smoothstep(0.,.015,te));float vo=abs(length(vec2(x,(h.y-1.12)*1.3))-.20)-.014;c=mix(c,vec3(.02),1.-smoothstep(0.,.01,vo));}}
   em=mix(em,c*P.y*.42,gl);base=mix(base,vec3(.010,.012,.014),gl);coat=mix(coat,1.4,gl);crough=mix(crough,.02,gl);A=mix(A,1.,gl*.6);}
 }else if(mat<1.5){f0=mix(vec3(.26,.27,.28),vec3(.78,.76,.72),fr);base=vec3(.02);rough=mix(.55,.20,fr);em+=C.rgb*bord*5.;}
 else if(mat<3.5){float r=length(lp.xy-vec2(sign(lp.x)*.665,.70));float cg=pow(max(dot(N,V),0.),1.5);base=vec3(.35);f0=vec3(.08);coat=1.;em+=mix(vec3(.010),vec3(1.,.86,.62)*(9.+26.*exp(-r*r*160.)),P.z)*(.35+.65*cg)*(.75+.25*step(.3,fract(lp.x*24.)));}
 else if(mat<4.5){vec2 q=vec2(lp.z-(lp.z<0.?-1.98:1.90),lp.y-.03);float r=length(q);float an=atan(q.y,q.x);float h=.5+.5*sin(an*9.+T*26.*(lp.x>0.?1.:-1.)-r*22.);em+=C.w*mix(vec3(.35,.62,1.),vec3(1.,.93,.82),smoothstep(.10,.34,r))*(.9+2.6*smoothstep(.12,.33,r)*mix(.55,1.,h));base=vec3(.02);}
 else if(mat<5.5){vec3 c=tissu(lp.zy+lp.x,uv.x);base=mix(gris*.8,c,fr);rough=.9;em+=C.rgb*bord*4.;}
 else if(mat<6.5){base=vec3(.010);coat=.8;crough=.12;if(n.z<-.4){vec2 b=vec2(.5-lp.x/1.60,1.-(lp.y-2.115)/.25);float m=texture(bandT,b).r;float al=smoothstep(.55,.95,P.x+(b.x-.5)*-.3);float gr=.75+.25*step(.25,fract(b.x*160.*.8))*step(.25,fract(b.y*22.));em+=vec3(1.,.72,.34)*m*al*7.*gr;base=mix(base,gris*.45,(1.-al)*.8);}}
 else if(mat<7.5){base=vec3(.25,.01,.01);coat=1.;em+=vec3(1.,.035,.02)*(.8+5.*P.z);}
 else if(mat<8.5){base=vec3(.03,.07,.30);rough=.8;em+=base*vec3(1.,.70,.42)*P.y*1.5*(.2+.8*A)*(.5+.5*n.y);}
 else{base=vec3(.62,.50,.36);rough=.8;float s=smoothstep(.70,.74,abs(lp.x))*smoothstep(1.98,2.0,lp.y);em+=base*vec3(1.,.66,.36)*P.y*(.10+.62*smoothstep(.1,2.05,lp.y)*smoothstep(.1,2.05,lp.y))*(.15+.85*A*A)+vec3(1.,.82,.58)*s*P.y*3.;A*=.4;}
 float oS=ombreSol(wp,N),oC=ombreCiel(wp,N);vec3 amb=(ambient(N)*.45*oC+env(N,6.5)*.75*mix(.6,1.,oC))*A;float nv=max(dot(N,V),.001);
 vec3 col=base*amb;col+=lum(base,rough,f0,N,V,sunDir,sunCol)*mix(.35,1.,A)*oS;if(nL>0)col+=points(base,max(rough,.28),f0,N,V,wp)*mix(.45,1.,A);
 vec3 R=reflect(-V,N);float occ=clamp(pow(nv+A,2.)-1.+A,0.,1.);
 col+=env(R,1.+rough*6.)*envB(f0,rough,nv)*occ*(mat<1.5&&mat>.5?1.:.7);
 if(coat>0.){float F=.04+.96*pow(clamp(1.-nv,0.,1.),5.);col=col*(1.-F*min(coat,1.))+env(R,crough*9.)*F*coat*mix(occ,1.,.35);vec3 H=normalize(V+sunDir);col+=sunCol*D_(.03+crough,max(dot(N,H),0.))*F*coat*.25*max(dot(N,sunDir),0.)*oS;
  for(int i=0;i<nL;i++){vec3 l=Lp[i].xyz-wp;float d2=dot(l,l);float w=clamp(1.-pow(sqrt(d2)/Lc[i].w,4.),0.,1.);l=normalize(l);vec3 H2=normalize(V+l);col+=Lc[i].rgb*w*w/(d2+Lp[i].w*Lp[i].w)*D_(.05+crough,max(dot(N,H2),0.))*F*coat*.25*max(dot(N,l),0.)*3.14;}}
 o=vec4(fog(col+em,wp),1);}
