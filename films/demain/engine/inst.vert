#version 450
in vec3 in_pos; in vec3 in_nrm; in vec2 in_uv; in vec2 in_mat;
in vec4 i0; in vec4 i1; in vec4 i2; in vec4 ip; in vec4 ic;
uniform mat4 VP; uniform float clipY; uniform float T;
out vec3 wp; out vec3 wn; out vec2 uv; flat out float mat; out float ao; flat out vec4 P; flat out vec4 C; out vec3 lp;
void main(){vec4 p=vec4(in_pos,1);wp=vec3(dot(i0,p),dot(i1,p),dot(i2,p));
 if(in_mat.x>33.5&&in_mat.x<34.5){float k=in_uv.y*in_uv.y;wp.x+=k*(.10*sin(T*1.7+wp.x*.6+wp.z*.35)+.05*sin(T*4.1+wp.x*2.));wp.z+=k*.05*sin(T*1.3+wp.z*.8);}
 wn=vec3(dot(i0.xyz,in_nrm),dot(i1.xyz,in_nrm),dot(i2.xyz,in_nrm));
 uv=in_uv;mat=in_mat.x;ao=in_mat.y;P=ip;C=ic;lp=in_pos;gl_Position=VP*vec4(wp,1);
 gl_ClipDistance[0]=clipY==0.?1.:(wp.y-.0)*clipY;}
