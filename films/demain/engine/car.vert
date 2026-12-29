#version 450
in vec3 in_pos; in vec3 in_nrm; in vec2 in_uv; in vec2 in_mat;
in vec4 i0; in vec4 i1; in vec4 i2; in vec4 ip; in vec4 ic;
uniform mat4 VP; uniform float clipY;
out vec3 wp; out vec3 wn; out vec3 lp; out vec3 ln; out vec2 uv; flat out float mat; out float ao; flat out vec4 P; flat out vec4 C; flat out mat3 Rm; flat out vec3 lc;
void main(){vec4 p=vec4(in_pos,1);wp=vec3(dot(i0,p),dot(i1,p),dot(i2,p));Rm=mat3(i0.xyz,i1.xyz,i2.xyz);
 wn=vec3(dot(i0.xyz,in_nrm),dot(i1.xyz,in_nrm),dot(i2.xyz,in_nrm));lp=in_pos;ln=in_nrm;uv=in_uv;mat=in_mat.x;ao=in_mat.y;P=ip;C=ic;
 gl_Position=VP*vec4(wp,1);gl_ClipDistance[0]=clipY==0.?1.:wp.y*clipY;}
