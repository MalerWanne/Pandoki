/* Pandoki: fitted wardrobe compositor. All coordinates are fractions of the
 * actual panda's alpha-bound pose height, not the inventory tile dimensions.
 * Rows: front, left, right, back. Column 0 = idle; 1..4 = walk cycle. */
(() => {
  'use strict';
  const H=240, CX=172, GROUND=318, W=344, HEIGHT=340;
  const canvas=(w,h)=>{const c=document.createElement('canvas');c.width=w;c.height=h;return c;};
  const px=n=>n*H, X=n=>CX+px(n), Y=n=>GROUND-H+px(n);
  const clamp=(n,a,b)=>Math.max(a,Math.min(b,n));
  // Each leg's ankle/sole position follows the painted animation, independently.
  // [horizontal offset, sole height, rotation], far and near sorted by sole.
  const feet=[
    [[[-.105,.994,0],[.087,.994,0]], [[-.125,.990,-.07],[.055,.946,.12]], [[-.075,.995,-.22],[.055,.967,.1]], [[-.10,.994,-.10],[.055,.945,.08]], [[-.075,.970,-.08],[.075,.996,.18]]],
    [[[-.108,.994,0],[.065,.994,0]], [[-.16,.991,.16],[.09,.944,-.16]], [[-.06,.959,.12],[.014,.995,-.11]], [[-.12,.993,-.26],[.09,.95,.12]], [[-.07,.989,.13],[.035,.997,-.16]]],
    [[[-.085,.994,0],[.095,.994,0]], [[-.12,.943,.1],[.14,.992,-.23]], [[-.025,.955,-.12],[.018,.996,.18]], [[-.10,.938,.14],[.145,.995,-.22]], [[-.055,.994,.12],[.04,.968,-.13]]],
    [[[-.097,.994,0],[.077,.994,0]], [[-.109,.993,-.02],[.052,.947,.13]], [[-.06,.955,-.15],[.06,.994,.02]], [[-.11,.994,-.06],[.06,.946,.1]], [[-.07,.957,-.12],[.085,.995,.18]]]
  ];
  const offsets=[0,-.045,.045,0];
  const atlasCache=new Map(), looks=new Map(), masks=new Map();
  const TONES={classic:null,mint:162,sunset:12,night:263,scarf_amber:28,scarf_ocean:185,scarf_rose:340,scarf_fest:48};
  // Sprite sheets: independent front/left/right/back paintings, one row per model.
  // Twelve wearable families reuse the same four views for their 15 colorways.
  const sprites={"hat_leaf":["wardrobe-hats-1.webp",0,6],"hat_star":["wardrobe-hats-1.webp",1,6],"hat_moon":["wardrobe-hats-1.webp",2,6],"hat_explorer":["wardrobe-hats-1.webp",3,6],"hat_blue":["wardrobe-hats-1.webp",4,6],"hat_mint":["wardrobe-hats-1.webp",5,6],"hat_free_16_0":["wardrobe-hats-2.webp",0,6],"hat_free_16_1":["wardrobe-hats-2.webp",1,6],"hat_free_16_2":["wardrobe-hats-2.webp",2,6],"hat_free_16_3":["wardrobe-hats-2.webp",3,6],"club_month_hat":["wardrobe-hats-2.webp",4,6],"hat_club_16_0":["wardrobe-hats-2.webp",5,6],"hat_club_16_1":["wardrobe-hats-3.webp",0,6],"hat_club_16_2":["wardrobe-hats-3.webp",1,6],"hat_club_16_3":["wardrobe-hats-3.webp",2,6],"hat_royal":["wardrobe-hats-3.webp",3,6],"hat_celestial":["wardrobe-hats-3.webp",4,6],"hat_blossom":["wardrobe-hats-3.webp",5,6],"hat_beta_16_0":["wardrobe-hats-4.webp",0,5],"hat_beta_16_1":["wardrobe-hats-4.webp",1,5],"hat_beta_16_2":["wardrobe-hats-4.webp",2,5],"hat_beta_16_3":["wardrobe-hats-4.webp",3,5],"team_wings":["wardrobe-hats-4.webp",4,5],"fest_winter":["wardrobe-scarves-1.webp",0,6],"fest_spooky":["wardrobe-scarves-1.webp",1,6],"fest_spring":["wardrobe-scarves-1.webp",2,6],"fest_summer":["wardrobe-scarves-1.webp",3,6],"fest_birthday":["wardrobe-scarves-1.webp",4,6],"fest_newyear":["wardrobe-scarves-1.webp",5,6],"fest_lantern":["wardrobe-scarves-2.webp",0,6],"scarf_free_16_4":["wardrobe-scarves-2.webp",1,6],"scarf_free_16_5":["wardrobe-scarves-2.webp",2,6],"scarf_free_16_6":["wardrobe-scarves-2.webp",3,6],"scarf_free_16_7":["wardrobe-scarves-2.webp",4,6],"scarf_album_aurora":["wardrobe-scarves-2.webp",5,6],"scarf_album_moss":["wardrobe-scarves-3.webp",0,6],"scarf_album_comet":["wardrobe-scarves-3.webp",1,6],"scarf_dew":["wardrobe-scarves-3.webp",2,6],"scarf_comet":["wardrobe-scarves-3.webp",3,6],"scarf_post":["wardrobe-scarves-3.webp",4,6],"scarf_amber":["wardrobe-scarves-3.webp",5,6],"scarf_ocean":["wardrobe-scarves-4.webp",0,6],"scarf_rose":["wardrobe-scarves-4.webp",1,6],"scarf_fest":["wardrobe-scarves-4.webp",2,6],"scarf_sky":["wardrobe-scarves-4.webp",3,6],"scarf_lavender":["wardrobe-scarves-4.webp",4,6],"scarf_copper":["wardrobe-scarves-4.webp",5,6],"scarf_club_16_4":["wardrobe-scarves-5.webp",0,6],"scarf_club_16_5":["wardrobe-scarves-5.webp",1,6],"scarf_club_16_6":["wardrobe-scarves-5.webp",2,6],"scarf_club_16_7":["wardrobe-scarves-5.webp",3,6],"scarf_palace":["wardrobe-scarves-5.webp",4,6],"scarf_club_evening":["wardrobe-scarves-5.webp",5,6],"scarf_club_garden":["wardrobe-scarves-6.webp",0,6],"scarf_club_album":["wardrobe-scarves-6.webp",1,6],"scarf_gold":["wardrobe-scarves-6.webp",2,6],"scarf_emerald":["wardrobe-scarves-6.webp",3,6],"scarf_royal":["wardrobe-scarves-6.webp",4,6],"scarf_beta_16_4":["wardrobe-scarves-6.webp",5,6],"scarf_beta_16_5":["wardrobe-scarves-7.webp",0,3],"scarf_beta_16_6":["wardrobe-scarves-7.webp",1,3],"scarf_beta_16_7":["wardrobe-scarves-7.webp",2,3],"wear04_00":["wardrobe-clothes-1.webp",0,6],"wear05_00":["wardrobe-clothes-1.webp",1,6],"wear06_00":["wardrobe-clothes-1.webp",2,6],"wear07_00":["wardrobe-clothes-1.webp",3,6],"wear08_00":["wardrobe-shoes-1.webp",0,2],"wear09_00":["wardrobe-shoes-1.webp",1,2],"wear00_00":["wardrobe-gear-1.webp",0,6],"wear01_00":["wardrobe-gear-1.webp",1,6],"wear02_00":["wardrobe-gear-1.webp",2,6],"wear03_00":["wardrobe-gear-1.webp",3,6],"wear10_00":["wardrobe-gear-1.webp",4,6],"wear11_00":["wardrobe-gear-1.webp",5,6]};
  const spriteFiles=[...new Set(Object.values(sprites).map(d=>d[0]))];
  let registry=null, sheets={}, itemData={}, walk=null,idle=null,frames=null,idleFrames=null;
  function trim(source,d,glass){
    const sw=(source.naturalWidth||source.width)/d.cols,sh=(source.naturalHeight||source.height)/d.rows;
    const c=canvas(sw,sh),g=c.getContext('2d',{willReadFrequently:true});
    g.drawImage(source,d.col*sw,d.row*sh,sw,sh,0,0,sw,sh);
    const im=g.getImageData(0,0,sw,sh),a=im.data;
    // The exported direction atlas has clean, separated alpha cells. Keep
    // all painted pieces, including tassels, shoe pairs and temples.
    let l=sw,t=sh,r=-1,b=-1;
    for(let i=0;i<sw*sh;i++){
      if(a[i*4+3]<8){a[i*4+3]=0;continue;}
      const x=i%sw,y=(i/sw)|0;l=Math.min(l,x);r=Math.max(r,x);t=Math.min(t,y);b=Math.max(b,y);
    }
    if(r<l)return null;
    if(glass){
      // The inventory painting has opaque pale lenses. Turn only the cool,
      // pale lens paint into glass, retaining its rim, highlights and hardware.
      for(let y=t;y<=b;y++)for(let x=l;x<=r;x++){
        const j=(y*sw+x)*4,R=a[j],G=a[j+1],B=a[j+2];
        if(a[j+3]&&B>R+3&&B>100&&G>R&&G>100)a[j+3]=Math.round(a[j+3]*.28);
        else if(a[j+3]&&R>155&&G>165&&B>170&&B>=R-4&&Math.max(R,G,B)-Math.min(R,G,B)<46)a[j+3]=Math.round(a[j+3]*.43);
      }
    }
    g.putImageData(im,0,0);
    const result=canvas(r-l+1,b-t+1);result.getContext('2d').drawImage(c,l,t,result.width,result.height,0,0,result.width,result.height);
    return result;
  }
  function item(key,slot,row){
    if(!key||itemData[key]?.type!==slot)return null;
    const d=registry.resolve('item',key);
    const model=/^wear\d\d_\d\d$/.test(key)?key.slice(0,-2)+'00':key;
    const source=sprites[model];
    if(!d||!source||!sheets[source[0]])return null;
    const [file,r,rows]=source;
    const column=slot==='wings'?[3,1,2,0][row]:model==='wear02_00'?[3,2,1,0][row]:row;
    const base=[file,r,column,slot].join(':');
    if(!atlasCache.has(base)){
      atlasCache.set(base,trim(sheets[file],{file,cols:4,rows,col:column,row:r},slot==='glasses'&&row!==3));
    }
    const img=atlasCache.get(base);return img?{img,hue:slot==='scarf'?0:d.hue||0,key,slot,d,row,model}:null;
  }
  function paint(g,it,left,top,w,h,angle=0,flip=false,src=null){
    if(!it)return;
    const im=it.img,box=src||[0,0,im.width,im.height];
    g.save();g.translate(X(left+w/2),Y(top+h/2));if(angle)g.rotate(angle);if(flip)g.scale(-1,1);
    if(it.hue)g.filter='hue-rotate('+it.hue+'deg)';
    g.drawImage(im,...box,-px(w)/2,-px(h)/2,px(w),px(h));g.restore();
  }
  function part(g,it,x,y,w,maxH,angle=0,flip=false){
    if(!it)return;let h=w*it.img.height/it.img.width;if(h>maxH){w*=maxH/h;h=maxH;}
    paint(g,it,x-w/2,y-h,w,h,angle,flip);
  }
  function baseDraw(g,sheet,rect){const [sx,sy,sw,sh]=rect;const w=H*sw/sh;g.drawImage(sheet,sx,sy,sw,sh,CX-w/2,GROUND-H,w,H);}
  function maskFor(row,frame,classic,rect){
    const k=row+':'+frame;if(masks.has(k))return masks.get(k);
    const c=canvas(W,HEIGHT),g=c.getContext('2d',{willReadFrequently:true});baseDraw(g,classic,rect);
    // Head/neck scarf remains the top clothing layer even with long jackets.
    // Identify its olive fabric in the unmodified pose; expand by one pixel to
    // preserve its hand-painted edge and the knots/tails during animation.
    const im=g.getImageData(0,0,W,HEIGHT),d=im.data,scarf=canvas(W,HEIGHT),sg=scarf.getContext('2d'),out=sg.createImageData(W,HEIGHT),o=out.data;
    const hits=new Uint8Array(W*HEIGHT);
    for(let y=Math.floor(Y(.45));y<=Y(.69);y++)for(let x=Math.floor(X(-.38));x<X(.38);x++){
      const i=(y*W+x)*4,r=d[i],gr=d[i+1],b=d[i+2];
      if(d[i+3]>35&&r>42&&gr>46&&gr>b*1.17&&r>b*1.15&&gr>=r*.88&&gr<=r*1.40&&Math.max(r,gr)-b>19)hits[i/4]=1;
    }
    for(let y=Math.floor(Y(.44));y<Y(.70);y++)for(let x=Math.floor(X(-.39));x<X(.39);x++){
      const i=y*W+x;let a=0;
      for(let dy=-2;dy<=2&&!a;dy++)for(let dx=-2;dx<=2;dx++)if(hits[i+dy*W+dx]){a=255;break;}
      o[i*4]=o[i*4+1]=o[i*4+2]=255;o[i*4+3]=a;
    }
    sg.putImageData(out,0,0);const result={body:c,scarf};masks.set(k,result);return result;
  }
  function tintedBody(mask,eq,style){
    const target=itemData[eq.scarf]?.type==='scarf'?(itemData[eq.scarf].hue??TONES[eq.scarf]??TONES[style]):TONES[style];
    if(target==null)return mask.body;
    const c=canvas(W,HEIGHT),g=c.getContext('2d',{willReadFrequently:true});g.drawImage(mask.body,0,0);
    const im=g.getImageData(0,0,W,HEIGHT),d=im.data;
    const m=mask.scarf.getContext('2d').getImageData(0,0,W,HEIGHT).data;
    for(let i=0;i<d.length;i+=4){
      if(!m[i+3]||!d[i+3])continue;
      let r=d[i]/255,gr=d[i+1]/255,b=d[i+2]/255,max=Math.max(r,gr,b),min=Math.min(r,gr,b),delta=max-min,l=(max+min)/2;
      if(delta<.07||gr<b*1.12||r<b*1.12)continue;
      let h=max===r?(gr-b)/delta+(gr<b?6:0):max===gr?(b-r)/delta+2:(r-gr)/delta+4;
      h=(target+(h*60-67)*.65+360)%360;
      const sat=Math.min(.70,delta/(1-Math.abs(2*l-1))*.99),ch=(1-Math.abs(2*l-1))*sat,z=ch*(1-Math.abs((h/60)%2-1)),offset=l-ch/2;
      const color=h<60?[ch,z,0]:h<120?[z,ch,0]:h<180?[0,ch,z]:h<240?[0,z,ch]:h<300?[z,0,ch]:[ch,0,z];
      for(let j=0;j<3;j++)d[i+j]=Math.round((color[j]+offset)*255);
    }
    g.putImageData(im,0,0);return c;
  }
  function bareBody(mask){
    if(mask.bare)return mask.bare;
    const c=canvas(W,HEIGHT),g=c.getContext('2d',{willReadFrequently:true});g.drawImage(mask.body,0,0);
    const im=g.getImageData(0,0,W,HEIGHT),d=im.data,orig=new Uint8ClampedArray(d);
    const m=mask.scarf.getContext('2d').getImageData(0,0,W,HEIGHT).data;
    // The source panda came with a painted neck band. Clear it below the
    // new scarf, using the adjacent original fur (including outside alpha)
    // so the old knot does not protrude from under a different model.
    for(let y=Math.floor(Y(.44));y<Y(.70);y++)for(let x=Math.floor(X(-.39));x<X(.39);x++){
      const i=(y*W+x)*4;if(!m[i+3])continue;
      const direction=y<Y(.51)?-1:1;
      let yy=y+direction;
      while(yy>Y(.38)&&yy<Y(.74)&&m[(yy*W+x)*4+3])yy+=direction;
      const k=(yy*W+x)*4;
      for(let j=0;j<4;j++)d[i+j]=orig[k+j];
    }
    g.putImageData(im,0,0);mask.bare=c;
    const head=canvas(W,HEIGHT),hg=head.getContext('2d');hg.drawImage(mask.body,0,0);hg.globalCompositeOperation='destination-out';hg.drawImage(mask.scarf,0,0);hg.globalCompositeOperation='source-over';hg.clearRect(0,Math.floor(Y(.515)),W,HEIGHT);mask.head=head;return c;
  }
  function build(eq,style,row,frame){
    const rect=frame<0?idleFrames[row]:frames[row][frame],classic=frame<0?idle:walk;
    const c=canvas(W,HEIGHT),g=c.getContext('2d'),layer=canvas(W,HEIGHT),l=layer.getContext('2d'),mask=maskFor(row,frame,classic,rect);
    const side=row===1||row===2,back=row===3,dir=row===1?-1:row===2?1:0,dx=offsets[row],bodyX=-dx*.48;
    const hat=item(eq.hat,'hat',row),wing=item(eq.wings,'wings',row),bag=item(eq.bag,'bag',row),top=item(eq.top,'top',row),bottom=item(eq.bottom,'bottom',row),shoes=item(eq.shoes,'shoes',row),glasses=item(eq.glasses,'glasses',row),scarf=item(eq.scarf,'scarf',row);
    const body=scarf?bareBody(mask):tintedBody(mask,eq,style);
    const satchel=bag?.d.col===3;
    // Back attachments follow shoulder anchors. They cannot cover the face.
    if(wing){const w=side?.66:.91;if(!back)paint(g,wing,bodyX-dir*.095-w/2,.447,w,.405,dir*.035);}
    if(bag&&side&&!satchel)part(g,bag,bodyX-dir*.155,.84,.34,.32,dir*.035);
    if(glasses&&back&&glasses.d.col===0)paint(g,glasses,-.29,.245,.58,.13);
    g.drawImage(body,0,0);
    // Pants are fitted per leg, not a single floating pair. Mask each clothing
    // surface against the exact silhouette of the current walk/idle frame.
    const legs=feet[row][frame+1].slice().sort((a,b)=>a[1]-b[1]);
    if(bottom){
      const im=bottom.img,half=im.width/2,shorts=bottom.d.col===2;
      for(let n=0;n<legs.length;n++){
        const [fx,fy,angle]=legs[n],left=fx<0;
        const start=shorts?.758:.752,finish=shorts?fy-.093:fy-.035;
        const width=side?.19:.205;
        paint(l,bottom,(fx+bodyX*.15)-width/2,start,width,Math.max(.09,finish-start),angle*.58,false,[left?0:half,0,half,im.height]);
      }
    }
    if(top){
      const w=side?.49:.56,ht=.278;
      paint(l,top,bodyX-w/2,.529,w,ht,dir*.025);
    }
    if(bottom||top){l.globalCompositeOperation='destination-in';l.drawImage(body,0,0);l.globalCompositeOperation='source-over';g.drawImage(layer,0,0);}
    // The scarf is already painted in every direction of the base panda.
    // Restore it after the fitted collar so it isn't buried by the jacket.
    if(top&&!scarf){
      l.clearRect(0,0,W,HEIGHT);l.drawImage(body,0,0);l.globalCompositeOperation='destination-in';l.drawImage(mask.scarf,0,0);l.globalCompositeOperation='source-over';g.drawImage(layer,0,0);
    }
    if(shoes){
      // A single, independently painted front/left/right/rear shoe is
      // anchored to each sole. No slicing a shoe pair through the laces.
      for(const [fx,fy,angle] of legs){
        const w=side?.175:.155,h=clamp(w*shoes.img.height/shoes.img.width,.075,shoes.d.col===0?.152:.108);
        paint(g,shoes,fx-w/2,fy-h,w,h,angle);
      }
    }
    if(wing&&back)paint(g,wing,-.455,.447,.91,.405);
    if(bag&&!satchel&&back)part(g,bag,bodyX,.855,.35,.33);
    if(bag&&!satchel&&!side&&!back){
      // From the front, only the backpack's shoulder straps belong on
      // the chest. Draw its painted buckled strap sections independently.
      const im=bag.img;for(const [x,sx,ang] of [[-.17,.225,-.12],[.095,.625,.12]])paint(g,bag,x,.535,.075,.25,ang,false,[im.width*sx,im.height*.23,im.width*.17,im.height*.74]);
    }
    if(satchel)part(g,bag,side?-dir*.135:.175,.855,side?.245:.27,.275,dir*.065);
    if(scarf){
      const w=side?.46:.49,h=clamp(w*scarf.img.height/scarf.img.width,.12,.225);
      paint(g,scarf,bodyX+dir*.025-w/2,.47,w,h,dir*.025);
      // Put the lower face in front of the upper collar. Only use the
      // existing head pixels, never the old scarf decoration.
      g.drawImage(mask.head,0,0);
    }
    if(glasses&&!back){
      const w=side?.305:.39,eyeX=side?dir*.129:0,ht=glasses.d.col===0?.163:.147;
      paint(g,glasses,eyeX-w/2,.307-ht*.66,w,ht,dir*.025);
    }
    if(glasses&&back&&glasses.d.col===1){const w=.49,h=clamp(w*glasses.img.height/glasses.img.width,.035,.075);paint(g,glasses,-w/2,.29,w,h,0,false,[0,glasses.img.height*.41,glasses.img.width,glasses.img.height*.34]);}
    if(hat){
      const broad=['hat_mint','hat_free_16_3','hat_royal','hat_beta_16_3','hat_club_16_2'].includes(hat.key);
      const w=(broad?.59:.51)*(side?.95:1);
      // The rim sits ON the forehead (above the eyes), not a whole hat
      // height above the crown. The existing alpha preserves open edges.
      part(g,hat,dx*.32,.178,w,.345,0);
    }
    return c;
  }
  function draw(g,{equipment={},style='classic',row=0,frame=-1,x,y,height}){
    row=clamp(Math.trunc(row)||0,0,3);frame=Number.isFinite(frame)?clamp(Math.trunc(frame),-1,3):-1;
    const eq=equipment||{},key=JSON.stringify([style,row,frame,...['hat','scarf','top','bottom','shoes','bag','wings','glasses'].map(k=>eq[k]||'')]);
    let c=looks.get(key);
    if(!c){c=build(eq,style,row,frame);looks.set(key,c);if(looks.size>72)looks.delete(looks.keys().next().value);}
    else{looks.delete(key);looks.set(key,c);}
    const s=height/H;g.drawImage(c,x-CX*s,y-GROUND*s,W*s,HEIGHT*s);
  }
  function configure({icons,images,items,walkSheet,idleSheet,walkFrames,standingFrames}){
    for(const file of spriteFiles)if(!images[file])throw Error('Pandoki-Richtungssprite fehlt: '+file);
    registry=icons;sheets=images;itemData=items;walk=walkSheet;idle=idleSheet;frames=walkFrames;idleFrames=standingFrames;atlasCache.clear();looks.clear();masks.clear();
  }
  window.PandokiWardrobe=Object.freeze({configure,draw,spriteFiles:()=>spriteFiles.slice(),
    spriteSource:(key,row)=>{const model=/^wear\d\d_\d\d$/.test(key)?key.slice(0,-2)+'00':key,d=sprites[model];const wing=model==='wear10_00'||model==='wear11_00'||model==='team_wings',column=wing?[3,1,2,0][row]:model==='wear02_00'?[3,2,1,0][row]:row;return d?{file:d[0],row:d[1],column,rows:d[2]}:null;},
    // Canvas direction indices: right, down-right, down, down-left,
    // left, up-left, up, up-right. Each diagonal uses its closest side.
    directionRow:direction=>[2,2,0,1,1,1,3,2][direction],
    stats:()=>({looks:looks.size,tiles:atlasCache.size,masks:masks.size})
  });
})();
