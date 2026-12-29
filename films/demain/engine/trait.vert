#version 450
in vec3 in_p; in vec3 in_t; in vec4 in_k; // position, tangente, (cote, abscisse, rayon, force)
uniform mat4 VP; uniform vec3 cam; uniform float clipY; uniform float pxm; out vec4 k; out vec3 wp;
void main(){vec3 v=normalize(cam-in_p);vec3 s=normalize(cross(in_t,v)+1e-6);float d=length(cam-in_p);float r=max(in_k.z,pxm*d*1.5);wp=in_p+s*in_k.x*r;k=vec4(in_k.xy,in_k.z/r,in_k.w);gl_Position=VP*vec4(wp,1);gl_ClipDistance[0]=clipY==0.?1.:wp.y*clipY;}
