#version 450
in vec2 u; out vec4 o; uniform sampler2D prof; uniform mat4 iVP; uniform int nB; uniform vec4 Ba[6]; uniform vec4 Bd[6]; uniform vec4 Bc[6]; // origine+rayon, direction+tan, couleur+portee
//INCLUDE commun
void main(){float z=texture(prof,u).r*2.-1.;vec4 a=iVP*vec4(u*2.-1.,z,1);vec3 p1=a.xyz/a.w;vec3 rd=p1-cam;float L=length(rd);rd/=L;vec3 c=vec3(0);float j=h2(gl_FragCoord.xy+fract(T*13.)*71.);
 for(int b=0;b<nB;b++){vec3 A=Ba[b].xyz,D=Bd[b].xyz;vec3 w=cam-A;float bb=dot(rd,D),d=dot(rd,w),e=dot(D,w);float den=max(1.-bb*bb,.0004);float tc=(bb*e-d)/den;float sc=max((e-bb*d)/den,0.);float R=Ba[b].w+sc*Bd[b].w;float hw=2.2*R/sqrt(den);
  float t0=max(tc-hw,0.),t1=min(tc+hw,L);if(t1<=t0)continue;float dt=(t1-t0)/10.;float s=0.;for(int i=0;i<10;i++){vec3 p=cam+rd*(t0+dt*(float(i)+j));vec3 q=p-A;float x=dot(q,D);if(x<0.)continue;float rr=length(q-D*x)/(Ba[b].w+x*Bd[b].w);s+=exp(-rr*rr*2.2)/(1.+x*x/(Bc[b].w*Bc[b].w))*exp(-x*fogP.x)*(Ba[b].w/(Ba[b].w+x*Bd[b].w));}
  c+=Bc[b].rgb*s*dt;}
 o=vec4(c,0);}
