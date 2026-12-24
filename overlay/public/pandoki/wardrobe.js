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
  const hatRects=[[[38,81,300,256],[378,80,321,254],[739,81,329,253]],[[30,416,304,269],[375,415,325,263],[730,415,338,267]],[[35,752,307,275],[370,750,330,268],[731,748,330,267]],[[41,1107,290,262],[377,1108,318,258],[732,1108,320,262]]];
  let registry=null, sheets={}, itemData={}, walk=null,idle=null,frames=null,idleFrames=null,directionalHats=null;
  function trim(source,d,glass){
    const sw=(source.naturalWidth||source.width)/d.cols,sh=(source.naturalHeight||source.height)/d.rows;
    const c=canvas(sw,sh),g=c.getContext('2d',{willReadFrequently:true});
    g.drawImage(source,d.col*sw,d.row*sh,sw,sh,0,0,sw,sh);
    const im=g.getImageData(0,0,sw,sh),a=im.data;
    // Keep the main alpha-connected artwork. Stray pixels of a neighbouring
    // illustration at a tile edge must never appear beside the worn item.
    const seen=new Uint8Array(sw*sh),q=new Int32Array(sw*sh);let main=[];
    for(let i=0;i<seen.length;i++){
      if(seen[i]||a[i*4+3]<12)continue;
      let end=0,start=0;seen[i]=1;q[end++]=i;
      while(start<end){const k=q[start++],x=k%sw,y=(k/sw)|0;
        for(const n of [x>0?k-1:-1,x<sw-1?k+1:-1,y>0?k-sw:-1,y<sh-1?k+sw:-1]){
          if(n>=0&&!seen[n]&&a[n*4+3]>=12){seen[n]=1;q[end++]=n;}
        }
      }
      if(end>main.length)main=Array.from(q.subarray(0,end));
    }
    // A pair of shoes may have two large disconnected components. Keep all
    // substantial components inside the tile, not isolated border fragments.
    let l=sw,t=sh,r=-1,b=-1;
    const keep=new Uint8Array(sw*sh);for(const k of main)keep[k]=1;
    if(d.sheet==='clothes'&&d.row===2&&d.col<2){
      for(let k=0;k<keep.length;k++){const x=k%sw,y=(k/sw)|0;if(x>3&&x<sw-4&&y>3&&y<sh-4&&a[k*4+3]>=12)keep[k]=1;}
    }
    for(let i=0;i<keep.length;i++){const j=i*4;if(!keep[i]){a[j+3]=0;continue;}const x=i%sw,y=(i/sw)|0;l=Math.min(l,x);r=Math.max(r,x);t=Math.min(t,y);b=Math.max(b,y);}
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
  function item(key,slot){
    if(!key||itemData[key]?.type!==slot)return null;
    const d=registry.resolve('item',key);if(!d||!sheets[d.file])return null;
    const base=[d.file,d.col,d.row,slot==='glasses'?'glass':''].join(':');
    if(!atlasCache.has(base))atlasCache.set(base,trim(sheets[d.file],d,slot==='glasses'));
    const img=atlasCache.get(base);return img?{img,hue:d.hue||0,key,slot,d}:null;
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
  function hatFor(eq,row){
    const model=['hat_leaf','hat_star','hat_moon'].indexOf(eq.hat);
    // Three original hats have real hand-painted front/side/back views.
    if(model>=0&&directionalHats&&itemData[eq.hat]?.type==='hat'){
      const k='directional-hat:'+row+':'+model,rect=hatRects[row][model];
      if(!atlasCache.has(k)){const c=canvas(rect[2],rect[3]);c.getContext('2d').drawImage(directionalHats,...rect,0,0,c.width,c.height);atlasCache.set(k,c);}
      return {img:atlasCache.get(k),hue:0,key:eq.hat,directional:true};
    }
    return item(eq.hat,'hat');
  }
  function build(eq,style,row,frame){
    const rect=frame<0?idleFrames[row]:frames[row][frame],classic=frame<0?idle:walk;
    const c=canvas(W,HEIGHT),g=c.getContext('2d'),layer=canvas(W,HEIGHT),l=layer.getContext('2d'),mask=maskFor(row,frame,classic,rect);
    const side=row===1||row===2,back=row===3,dir=row===1?-1:row===2?1:0,dx=offsets[row],bodyX=-dx*.48;
    const body=tintedBody(mask,eq,style);
    const hat=hatFor(eq,row),wing=item(eq.wings,'wings'),bag=item(eq.bag,'bag'),top=item(eq.top,'top'),bottom=item(eq.bottom,'bottom'),shoes=item(eq.shoes,'shoes'),glasses=item(eq.glasses,'glasses');
    const satchel=bag?.d.col===3;
    // Back attachments follow shoulder anchors. They cannot cover the face.
    if(wing){const w=side?.73:.91;paint(g,wing,bodyX-dir*.105-w/2,.447,w,.405,dir*.055,dir>0);}
    if(bag&&!back&&!satchel)part(g,bag,bodyX-dir*.155,.84,side?.34:.42,.32,dir*.055);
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
      paint(l,top,bodyX-w/2,.529,w,ht,dir*.065,dir>0);
      if(back){
        // Rear fabric panel from the matching garment, avoiding a forward
        // facing zipper/buckles. Keep the sewn sleeves and lower hem.
        const im=top.img; l.save();l.beginPath();l.roundRect(X(-.144),Y(.58),px(.288),px(.19),px(.038));l.clip();
        paint(l,top,-.145,.58,.29,.19,0,false,[im.width*.22,im.height*.34,im.width*.18,im.height*.43]);
        l.restore();
        l.save();l.strokeStyle='#392d2740';l.lineWidth=1;l.beginPath();l.moveTo(X(0),Y(.60));l.lineTo(X(0),Y(.76));l.stroke();l.restore();
      }
    }
    if(bottom||top){l.globalCompositeOperation='destination-in';l.drawImage(mask.body,0,0);l.globalCompositeOperation='source-over';g.drawImage(layer,0,0);}
    // The scarf is already painted in every direction of the base panda.
    // Restore it after the fitted collar so it isn't buried by the jacket.
    if(top){
      l.clearRect(0,0,W,HEIGHT);l.drawImage(body,0,0);l.globalCompositeOperation='destination-in';l.drawImage(mask.scarf,0,0);l.globalCompositeOperation='source-over';g.drawImage(layer,0,0);
    }
    if(shoes){
      const im=shoes.img,half=im.width/2;
      // Shoe halves track individual soles and are drawn in depth order.
      for(const [fx,fy,angle] of legs){
        const w=side?.179:.168,h=shoes.d.col===0?(side?.139:.152):.103;
        paint(g,shoes,fx-w/2,fy-h,w,h,angle,dir<0,[fx<0?0:half,0,half,im.height]);
      }
    }
    if(bag&&back&&!satchel)part(g,bag,bodyX,.855,.35,.33,0,true);
    if(satchel)part(g,bag,side?-dir*.135:.175,.855,side?.245:.27,.275,dir*.10,dir>0);
    if(glasses&&!back){
      const w=side?.305:.39,eyeX=side?dir*.129:0,ht=glasses.d.col===0?.163:.147;
      paint(g,glasses,eyeX-w/2,.307-ht*.66,w,ht,dir*.035,dir>0);
    }
    if(hat){
      const broad=['hat_mint','hat_free_16_3','hat_royal','hat_beta_16_3','hat_club_16_2'].includes(hat.key);
      const w=(broad?.59:.51)*(side?.95:1);
      // The rim sits ON the forehead (above the eyes), not a whole hat
      // height above the crown. The existing alpha preserves open edges.
      part(g,hat,dx*.32,.178,w,.345,hat.directional?0:dir*.065,!hat.directional&&dir>0);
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
  function configure({icons,images,items,walkSheet,idleSheet,walkFrames,standingFrames,hatSheet}){
    registry=icons;sheets=images;itemData=items;walk=walkSheet;idle=idleSheet;frames=walkFrames;idleFrames=standingFrames;directionalHats=hatSheet||null;atlasCache.clear();looks.clear();masks.clear();
  }
  window.PandokiWardrobe=Object.freeze({configure,draw,
    // Canvas direction indices: right, down-right, down, down-left,
    // left, up-left, up, up-right. Each diagonal uses its closest side.
    directionRow:direction=>[2,2,0,1,1,1,3,2][direction],
    stats:()=>({looks:looks.size,tiles:atlasCache.size,masks:masks.size})
  });
})();
