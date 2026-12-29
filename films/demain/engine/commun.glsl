#define PI 3.14159265
uniform mat4 VP; uniform vec3 cam; uniform float T; uniform float clipY;
uniform sampler2D skyT; uniform vec3 sunDir; uniform vec3 sunCol; uniform vec3 ambUp; uniform vec3 ambDn; uniform vec3 ambSun;
uniform vec4 fogP; uniform vec3 fogGlow; uniform float expoCity; // fogP : densite, hauteur, plancher, lod
uniform int nL; uniform vec4 Lp[24]; uniform vec4 Lc[24];
uint pcg(uint v){uint s=v*747796405u+2891336453u;uint w=((s>>((s>>28u)+4u))^s)*277803737u;return (w>>22u)^w;}
float h1(float a){return float(pcg(floatBitsToUint(a+.5)))/4294967295.;}
float h2(vec2 p){return float(pcg(uint(int(p.x)+32768)+pcg(uint(int(p.y)+32768))))/4294967295.;}
float h3(vec3 p){return float(pcg(uint(int(p.x)+32768)+pcg(uint(int(p.y)+32768)+pcg(uint(int(p.z)+32768)))))/4294967295.;}
float vn(vec2 p){vec2 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);return mix(mix(h2(i),h2(i+vec2(1,0)),f.x),mix(h2(i+vec2(0,1)),h2(i+vec2(1,1)),f.x),f.y);}
float vn3(vec3 p){vec3 i=floor(p),f=fract(p);f=f*f*(3.-2.*f);
 return mix(mix(mix(h3(i),h3(i+vec3(1,0,0)),f.x),mix(h3(i+vec3(0,1,0)),h3(i+vec3(1,1,0)),f.x),f.y),
            mix(mix(h3(i+vec3(0,0,1)),h3(i+vec3(1,0,1)),f.x),mix(h3(i+vec3(0,1,1)),h3(i+vec3(1,1,1)),f.x),f.y),f.z);}
float fbm(vec2 p,int o){float s=0.,a=.5;for(int i=0;i<o;i++){s+=a*vn(p);p=mat2(1.6,1.2,-1.2,1.6)*p+7.3;a*=.5;}return s;}
vec2 eq(vec3 d){return vec2(atan(d.x,-d.z)/(2.*PI)+.5,asin(clamp(d.y,-1.,1.))/PI+.5);}
vec3 skyL(vec3 d,float l){return textureLod(skyT,eq(d),l).rgb;}
vec3 fogCol(vec3 rd){vec3 d=normalize(vec3(rd.x,max(rd.y,.0)*.6+.035,rd.z));return skyL(d,fogP.w);}
vec3 fog(vec3 c,vec3 p){
 vec3 r=p-cam;float d=length(r);vec3 rd=r/d;float H=fogP.y;
 float a=exp(-max(cam.y,0.)/H),b=exp(-max(p.y,0.)/H);float dy=(p.y-cam.y)/H;
 float od=fogP.x*d*(abs(dy)<.01?a:(a-b)/dy);od+=fogP.z*d;
 float tr=exp(-od);vec3 f=fogCol(rd)+fogGlow*exp(-max(min(p.y,cam.y),0.)/60.);
 return mix(f,c,tr);}
vec3 ambient(vec3 n){vec3 a=mix(ambDn,ambUp,n.y*.5+.5);float g=max(dot(n,normalize(vec3(sunDir.x,.15,sunDir.z)))*.6+.4,0.);return a+ambSun*g*g;}
float D_(float a,float nh){float a2=a*a;float d=nh*nh*(a2-1.)+1.;return a2/(PI*d*d);}
float V_(float a,float nv,float nl){float k=a*.5;return .25/((nv*(1.-k)+k)*(nl*(1.-k)+k));}
vec3 F_(vec3 f0,float c){return f0+(1.-f0)*pow(clamp(1.-c,0.,1.),5.);}
vec3 lum(vec3 base,float rough,vec3 f0,vec3 N,vec3 V,vec3 L,vec3 lc){
 vec3 H=normalize(V+L);float nl=max(dot(N,L),0.),nv=max(dot(N,V),.001),nh=max(dot(N,H),0.),vh=max(dot(V,H),0.);float a=max(rough*rough,.002);
 vec3 F=F_(f0,vh);return (base/PI*(1.-F)+F*D_(a,nh)*V_(a,nv,nl))*lc*nl;}
vec3 points(vec3 base,float rough,vec3 f0,vec3 N,vec3 V,vec3 p){vec3 s=vec3(0);
 for(int i=0;i<nL;i++){vec3 l=Lp[i].xyz-p;float d2=dot(l,l);float d=sqrt(d2);float w=clamp(1.-pow(d/Lc[i].w,4.),0.,1.);if(w<=0.)continue;
  float r=Lp[i].w;s+=lum(base,rough,f0,N,V,l/d,Lc[i].rgb*w*w/(d2+r*r));}return s*PI;}
vec3 envB(vec3 f0,float rough,float nv){vec4 c0=vec4(-1,-.0275,-.572,.022),c1=vec4(1,.0425,1.04,-.04);vec4 r=rough*c0+c1;float a=min(r.x*r.x,exp2(-9.28*nv))*r.x+r.y;vec2 ab=vec2(-1.04,1.04)*a+r.zw;return f0*ab.x+ab.y;}
float sdR(vec2 p,vec2 b,float r){vec2 q=abs(p)-b+r;return length(max(q,0.))+min(max(q.x,q.y),0.)-r;}

uniform sampler2DShadow omS; uniform sampler2DShadow omC; uniform mat4 OS; uniform mat4 OC; uniform float omK; uniform vec3 ciD;
float omb(sampler2DShadow s,mat4 M,vec3 p){vec4 q=M*vec4(p,1.);vec3 c=q.xyz*.5+.5;if(any(lessThan(c,vec3(.002)))||any(greaterThan(c,vec3(.998))))return 1.;c.z-=.0012;float e=.00055;
 return .25*(texture(s,c+vec3(e,e,0))+texture(s,c+vec3(-e,e,0))+texture(s,c+vec3(e,-e,0))+texture(s,c+vec3(-e,-e,0)));}
float ombreSol(vec3 p,vec3 N){return omK<=0.?1.:omb(omS,OS,p+N*.03);}
float ombreCiel(vec3 p,vec3 N){if(omK<=0.)return 1.;float k=dot(N,ciD);return k<=.02?1.:mix(1.,omb(omC,OC,p+N*.04),omK);}
