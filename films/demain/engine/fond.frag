#version 450
in vec2 u; out vec4 o; uniform mat4 iVP; uniform float miroir;
//INCLUDE commun
void main(){vec4 a=iVP*vec4(u*2.-1.,1,1);vec3 d=normalize(a.xyz/a.w-cam);vec3 c=skyL(vec3(d.x,abs(d.y),d.z),0.);
 float h=max(d.y,0.);float od=fogP.x*2.2*fogP.y*(1.-exp(-9.))/max(h,.012)*.42;vec3 f=fogCol(d)+fogGlow*exp(-h*14.);c=mix(f,c,exp(-min(od,30.)));o=vec4(c,1);}
