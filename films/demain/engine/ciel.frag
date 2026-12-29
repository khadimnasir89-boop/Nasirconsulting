#version 450
in vec2 u; out vec4 o;
uniform vec3 zen,mid,horF,horS,nuB,nuS; uniform float nuages,etoiles,graine; uniform vec4 soleil; // soleil : force du halo, du disque, taille, -
//INCLUDE commun
void main(){
 float th=(u.x-.5)*2.*PI,ph=(u.y-.5)*PI;vec3 d=vec3(sin(th)*cos(ph),sin(ph),-cos(th)*cos(ph));
 float neg=min(d.y,0.);d.y=abs(d.y);
 vec3 sa=normalize(vec3(sunDir.x,0,sunDir.z));float az=dot(normalize(vec3(d.x,1e-4,d.z)),sa)*.5+.5;
 vec3 hor=mix(horF,horS,pow(az,3.5));float h=d.y;
 vec3 c=mix(hor,mid,1.-exp(-h*mix(9.,5.,az)));c=mix(c,zen,1.-exp(-h*2.1));
 float s=max(dot(d,sunDir),0.);c+=sunCol*soleil.x*(pow(s,6.)*.10+pow(s,40.)*.35+pow(s,300.)*.8);
 // nuages : deux couches etirees
 float cl=0.;vec3 cc=vec3(0);
 for(int k=0;k<2;k++){float hh=k==0?.16:.09;vec2 p=d.xz/(d.y+hh)*(k==0?1.1:2.3);p.x*=1.;p+=graine*(k+1.);
  vec2 q=vec2(fbm(p*1.3+3.,4),fbm(p*1.3+9.,4));float f=fbm(p*vec2(1.,2.2)+q*1.6,6);
  float m=smoothstep(.50,.80,f+(k==0?.0:-.03))*smoothstep(.015,.12,d.y)*nuages;
  float e=fbm(p*vec2(1.,2.2)+q*1.6+sa.xz*.22,5);float lit=clamp((f-e)*3.+.45,0.,1.);
  vec3 col=mix(nuB,nuS,pow(az,2.)*lit*exp(-h*1.6)+.12*lit);c=mix(c,col,m*(k==0?.85:.6));}
 if(etoiles>0.){vec2 g=vec2(u.x*900.,u.y*450.);vec2 i=floor(g);float r=h2(i);vec2 f=fract(g)-.5-(vec2(h2(i+31.),h2(i+77.))-.5)*.7;
  if(r>.93)c+=etoiles*vec3(.8,.9,1.)*exp(-dot(f,f)*60.)*(r-.93)*18.*smoothstep(.12,.5,h);}
 c+=sunCol*soleil.y*smoothstep(soleil.z,soleil.z*.8,acos(min(s,1.)));
 o=vec4(max(c,0.),1);}
