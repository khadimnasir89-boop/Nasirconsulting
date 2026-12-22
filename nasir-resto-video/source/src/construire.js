// Assemble la page du film : écrans réels, styles réels, QR code, couleurs des tables.
const fs=require('fs');const F=process.argv[2];const r=p=>fs.readFileSync(F+'/'+p,'utf8');
const UI={};for(const k of ['menu0','panier','tableau','payer','paye','gerant-menu'])UI[k]=r('ui/'+k+'.html');
const T=fs.existsSync(F+'/tex/tables.json')?r('tex/tables.json'):'{}';
fs.writeFileSync(F+'/src/film.html','<!doctype html><html lang=fr><meta charset=utf-8><style>'+r('src/film.css')+'</style><body><div id=stage></div><script>window.UI='+JSON.stringify(UI).replace(/<\//g,'<\\/')+';window.CSS_='+JSON.stringify({client:r('src/client.css'),espace:r('src/espace.css')})+';window.QR='+r('tex/qr.json')+';window.TABLES='+T+';window.PXM=1920*35/36/12.2;</script><script>'+r('src/film.src.js')+'</script></body></html>');
