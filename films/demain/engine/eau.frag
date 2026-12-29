#version 450
in vec3 wp; out vec4 o; uniform sampler2D refl; uniform vec2 res; uniform float foc; uniform float houle; uniform vec3 eauC; uniform sampler2D ombreE; uniform float zoneEau;
//INCLUDE commun
vec3 pente(vec2 p,float px){ // somme d'ondes ; ce qui est plus fin que le pixel devient du flou (z)
 vec2 s=vec2(0);float perdu=0.;float lam=17.;float an=.7;
 for(int i=0;i<13;i++){float k=2.*PI/lam;vec2 d=vec2(cos(an),sin(an));float w=sqrt(9.8*k);float st=houle*(.052+.012*float(i%3))*(i<3?.45:1.);
  float vis=1.-smoothstep(.18,.55,px/lam);float ph=dot(d,p)*k-w*T+float(i)*1.7;ph+=.9*sin(dot(vec2(-d.y,d.x),p)*k*.31+float(i));s+=d*st*cos(ph)*vis;perdu+=st*st*(1.-vis);lam*=.735;an+=2.39996;}
 return vec3(s,sqrt(perdu*.5));}
void main(){vec3 V=cam-wp;float d=length(V);V/=d;float ppx=d*d/(max(cam.y,1.)*foc*res.y);vec3 s3=pente(wp.xz,min(ppx,d*.35));vec2 s=s3.xy;vec3 N=normalize(vec3(-s.x,1,-s.y));
 vec2 uv=gl_FragCoord.xy/res;vec3 vd=normalize(vec3(-V.x,0,-V.z));float sv=dot(s,vd.xz),sl=dot(s,vec2(-vd.z,vd.x));
 vec2 of=vec2(sl*2.*V.y,sv*1.1)*foc;of.x*=res.y/res.x;of*=smoothstep(0.,60.,d)*.8+.2;
 float sp=(.012+1.9*s3.z)*foc*.75;vec3 r=vec3(0);float wt=0.;float j=h2(gl_FragCoord.xy+fract(T*7.)*91.)-.5;
 for(int i=0;i<7;i++){float k=(float(i)-3.+j)/3.5;float w=exp(-k*k*2.);vec2 q=uv+of+vec2(k*.0016,k*sp);r+=w*texture(refl,clamp(q,vec2(.001),vec2(.999))).rgb;wt+=w;}r/=wt;
 float nv=max(dot(N,V),0.);float fr=.02+.98*pow(clamp(1.-nv,0.,1.),5.);fr=mix(fr,min(fr*1.6+.05,1.),.7);
 vec3 c=mix(eauC*(ambUp*2.+.02),r,clamp(fr,0.,1.));c+=points(vec3(.0),.16,vec3(.03),N,V,wp)*.6;
 o=vec4(fog(c,wp),1);}
