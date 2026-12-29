#version 450
in vec3 wp; in vec3 wn; in vec2 uv; flat in float mat; in float ao; flat in vec4 P; flat in vec4 C; in vec3 lp;
layout(location=0) out vec4 o;
uniform float allume;   // part des fenetres allumees, commune a la ville
uniform float ecrans;   // force des facades animees
//INCLUDE commun
// P : graine, part allumee, chaleur, style   C : couleur du mur, force des lignes de lumiere
vec3 blanc(float t){return mix(vec3(1.,.47,.17),vec3(1.,.80,.58),t);}
vec3 piece(vec2 f,vec2 c,vec3 rd,float r,float r2){ // interieur vu a travers la vitre
 vec3 ro=vec3(f*c,0.);float dp=4.5;vec3 b=vec3(c,dp);
 vec3 t=vec3(((rd.x>0.?b.x:0.)-ro.x)/(abs(rd.x)<1e-4?1e-4:rd.x),((rd.y>0.?b.y:0.)-ro.y)/(abs(rd.y)<1e-4?1e-4:rd.y),dp/max(rd.z,1e-3));
 float k=min(t.x,min(t.y,t.z));vec3 p=ro+rd*k;
 vec3 w=mix(vec3(.75,.55,.38),vec3(.62,.66,.70),r);if(r2>.72)w=mix(w,vec3(.75,.22,.12),.55);else if(r2<.16)w=mix(w,vec3(.12,.30,.55),.5);
 float s=1.;if(k==t.y)s=rd.y>0.?1.6:.35;else if(k==t.z){s=.9;float m=step(.55,vn(vec2(p.x*1.7+r*40.,p.y*.9+r2*30.)))*step(p.y,c.y*.62);s*=mix(1.,.35,m);}
 vec3 l=vec3(c.x*.5,c.y*.93,dp*.45);float d=length(p-l);
 return w*s*(1.6/(1.+d*d*.32));}
void main(){
 vec3 N=normalize(wn),V=cam-wp;float dist=length(V);V/=dist;if(dot(N,V)<0.&&mat>4.5)N=-N;
 vec3 base=C.rgb;float rough=.9;vec3 em=vec3(0);float glass=0.;float A=ao;
 vec3 dx=dFdx(wp),dy=dFdy(wp);vec2 ux=dFdx(uv),uy=dFdy(uv);
 float sd=P.x;
 if(mat<.5||(mat>2.5&&mat<3.5)){ // mur a fenetres, ou bande vitree
  bool vit=mat>2.5;int st=int(P.w+.5);
  vec2 c=vit?vec2(2.6,3.6):(st==1?vec2(2.1,3.6):st==2?vec2(6.4,10.8):vec2(3.2,3.6));
  vec2 g=uv/c;vec2 id=floor(g),f=fract(g);vec2 fw=vec2(abs(ux.x)+abs(uy.x),abs(ux.y)+abs(uy.y))/c;float lod=clamp((max(fw.x,fw.y)-.35)/.8,0.,1.);
  float r=h3(vec3(id,sd*97.)),r2=h3(vec3(id+13.,sd*53.)),r3=h2(vec2(id.y,sd*71.));
  float part=P.y*allume;float on=step(r,part*(.25+1.5*r3*r3));on*=.30+1.5*h3(vec3(id+5.,sd*31.))*r2;
  vec3 lc=blanc(clamp(P.z+.5*(r2-.5),0.,1.))*1.5;if(r2>.965)lc=vec3(.35,.75,1.);
  // forme de l'ouverture
  float w;vec2 q=(f-vec2(.5,.5))*c;
  if(vit){w=1.-smoothstep(-.0,.05,max(abs(q.x)-c.x*.5+.06,abs(q.y)-c.y*.5+.10));}
  else if(st==1){w=1.-smoothstep(0.,.05,max(abs(q.x)-c.x*.5+.22,abs(q.y)-c.y*.5+.55));}
  else if(st==2){ // claustra : losanges lumineux
   vec2 e=fract(uv/vec2(1.07,1.35))-.5;float lz=abs(e.x)+abs(e.y)*1.0;float cadre=max(abs(q.x)-c.x*.5+.7,abs(q.y)-c.y*.5+1.);
   w=(1.-smoothstep(.27,.33,lz))*(1.-smoothstep(0.,.1,cadre));w=mix(w,.32*(1.-smoothstep(0.,.1,cadre)),clamp(max(fw.x,fw.y)*7.-.5,0.,1.));}
  else{float ar=length(vec2(q.x,max(q.y-.45,0.)))-.78;w=1.-smoothstep(0.,.06,max(ar,-q.y-1.15));}
  vec3 iv=vec3(0);
  if(lod<1.&&w>0.){
   vec3 r1=cross(dy,N),r2v=cross(N,dx);vec3 Tn=normalize(r1*ux.x+r2v*uy.x);vec3 Bn=normalize(r1*ux.y+r2v*uy.y);vec3 R=-V;vec3 rd=vec3(dot(R,Tn),dot(R,Bn),-dot(R,N));
   iv=st==2&&!vit?vec3(1.15)*(.7+.5*vn(uv*.35)):piece(f,c,normalize(rd),r,r2);
   float rid=step(.80,h3(vec3(id,sd*17.)));if(!(st==2&&!vit))iv=mix(iv,vec3(.55)*(.8+.2*sin(uv.x*9.)),rid);}
  vec3 win=mix(iv,vec3(.42),lod)*lc*2.6*on;
  win+=(1.-min(on,1.))*vec3(.004,.006,.010);
  vec3 moy=lc*.42*2.6*mix(on,part*.62,smoothstep(.5,1.,lod));float wm=vit?.88:st==1?.55:st==2?.24:.38;
  em+=mix(win*w,moy*wm*.9,lod);glass=mix(w,wm,lod);
  if(!vit){float lt=.92+.16*fbm(vec2(uv.x*.35,uv.y*1.6)+sd*50.,3);base*=lt;
   float br=smoothstep(.0,.03,abs(f.y-.02)-.012);base*=mix(1.,.75+.25*br,1.-lod);}
  else base=vec3(.03,.035,.045);
 }else if(mat<1.5){base*=.96+.12*fbm(vec2(uv.x*2.,uv.y*.6)+sd*20.,3);}      // nervures en banco
 else if(mat<2.5){base*=1.08;}                                              // dalles
 else if(mat<4.5){vec3 lc=C.w<.5?blanc(.55):C.w<1.5?vec3(1.,.27,.16):C.w<2.5?vec3(.25,.55,1.):vec3(.2,1.,.75);em+=lc*3.2*(.35+.65*allume);base=vec3(0);} // ligne de lumiere
 else if(mat<5.5){ // plantes : bord decoupe, volume bruite
  float n1=vn3(wp*3.1),n2=vn3(wp*7.3+4.);float bd=abs(dot(N,V));if(bd<.55*n1+.25*n2-.08-smoothstep(150.,420.,dist))discard;
  N=normalize(N+.9*(vec3(vn3(wp*2.6+9.),vn3(wp*2.6+31.),vn3(wp*2.6+57.))-.5)+.6*(vec3(n2,vn3(wp*7.3+22.),n1)-.5));
  base=mix(vec3(.010,.028,.010),vec3(.034,.052,.012),n1);A*=.25+.75*n2*n1*1.6;em+=base*blanc(.5)*(.5+.9*n1)*allume*smoothstep(.3,-.6,N.y)*2.;}       // plantes
 else if(mat<6.5){base=vec3(.16,.085,.045);}                                // bois
 // eclairage architectural : une rampe tous les 28 m eclaire vers le haut
 if(mat<2.5){float w=mod(wp.y+sd*28.,28.);float k=exp(-w*.17)*(1.-exp(-w*3.));vec3 wl=blanc(clamp(P.z+.1,0.,1.));em+=base*wl*k*(mat>.5&&mat<1.5?2.1:.85)*(.25+.75*allume)*(1.-glass);}
 A*=mix(.35,1.,smoothstep(-10.,110.,wp.y));vec3 amb=ambient(N)*A;vec3 col=base*amb*(1.-glass);
 col+=lum(base*(1.-glass),rough,vec3(.03),N,V,sunDir,sunCol)*A*ombreSol(wp,N);
 if(nL>0)col+=points(base*(1.-glass),.8,vec3(.03),N,V,wp);
 if(glass>0.||mat>1.5&&mat<2.5){float nv=max(dot(N,V),.02);vec3 R=reflect(-V,N);vec3 rf=skyL(normalize(vec3(R.x,abs(R.y)+.02,R.z)),2.);rf=mix(vec3(.05,.045,.05)*expoCity,rf,smoothstep(-.1,.35,R.y));col+=rf*(.04+.96*pow(clamp(1.-nv,0.,1.),5.))*glass*.9;}
 col+=em*expoCity;
 o=vec4(fog(col,wp),1);}
