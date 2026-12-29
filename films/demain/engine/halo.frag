#version 450
in vec2 u; out vec4 o; uniform mat4 iVP; uniform vec3 centre; uniform float R; uniform float etoile;
//INCLUDE commun
void main(){vec4 a=iVP*vec4(u*2.-1.,1,1);vec3 d=normalize(a.xyz/a.w-cam);vec3 w=centre-cam;float t=dot(w,d);vec3 p=cam+d*t-centre;float h=(length(p)-R)/R;vec3 N=normalize(p);float nl=dot(N,sunDir);
 float s=smoothstep(-.55,.25,nl);float x=max(h,0.);vec3 c=vec3(0);
 c+=vec3(.10,.26,.80)*exp(-x*62.)*(.10+2.3*s)+sunCol*vec3(1.,.45,.18)*exp(-x*150.)*.55*pow(s,2.5)+vec3(.05,.12,.40)*exp(-x*15.)*.32*s;
 float sg=max(dot(d,sunDir),0.);float vis=smoothstep(-.002,.004,h);vec3 sc=vec3(5.2,4.7,4.1)*(length(sunCol)/6.8);c+=sc*(pow(sg,2600.)*13.+pow(sg,240.)*.45)*vis+vec3(.35,.55,1.)*pow(sg,10.)*.035*length(sunCol)*.25*vis;
 vec2 g=vec2(atan(d.x,d.z)*170.,asin(d.y)*170.);vec2 i=floor(g),f=fract(g)-.5-(vec2(h2(i+31.),h2(i+77.))-.5)*.7;float r=h2(i);if(r>.90)c+=etoile*mix(vec3(1.,.85,.7),vec3(.7,.85,1.),h2(i+5.))*exp(-dot(f,f)*90.)*pow((r-.90)*10.,3.)*1.3*smoothstep(.0,.05,h);
 o=vec4(c,1);}
