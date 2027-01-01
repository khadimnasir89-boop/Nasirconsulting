from PIL import Image,ImageDraw,ImageFont
W,H=900,1500;t=Image.new('RGB',(W,H),'#fbfaf6');d=ImageDraw.Draw(t);A=lambda s:ImageFont.truetype('/root/v/gros.ttf',s);B=lambda s:ImageFont.truetype('/root/v/texte.ttf',s);K='#161a33'
d.text((80,90),'Chez Awa',font=B(54),fill=K);d.text((74,170),'Table 4',font=A(170),fill=K);d.text((80,390),'Commande 83, Fatou',font=B(50),fill='#5b6078')
d.line((80,500,820,500),fill='#c9cddd',width=5)
for i,(q,n) in enumerate((('1 ×','Thiéboudienne'),('1 ×','Yassa poulet'))): d.text((80,560+i*110),q,font=A(62),fill=K);d.text((230,560+i*110),n,font=B(62),fill=K)
d.line((80,830,820,830),fill='#c9cddd',width=5);d.text((80,880),'6 500 FCFA',font=A(92),fill=K)
for i in range(46):
    if (i*7919)%5<3: d.rectangle((80+i*16,1080,80+i*16+(6 if i%3 else 11),1290),fill=K)
t.save('/root/v/ui/ticket.png')
