/* Pandoki world objects: every action in the world gets a real thing to look at and touch.
   Drawing only; positions and rules still come from the server configuration. */
window.PandokiObjects=options=>{
  'use strict';
  const {base,calm,fx}=options,{NAMES,COLS,CELL}=window.PandokiIcons;
  // Things that hover. Everything else stands on the ground.
  const FLOAT=new Set(['crystal','amethyst','emerald','orb','moon','star','ice','feather','crown','fireflies','bubbles','redlamp','cloud','moonflower','book','ticket','fish','pearl','gift','bloom','res_crystal','res_gem','res_moonstone','res_feather','res_snow']);
  const LIGHT={res_crystal:'90,205,255',res_gem:'206,160,255',res_moonstone:'200,210,255',res_snow:'190,238,255',crystal:'90,205,255',amethyst:'196,140,255',emerald:'90,255,180',orb:'255,214,110',moon:'185,208,255',star:'255,222,110',ice:'190,238,255',crown:'255,214,100',fireflies:'214,255,130',redlamp:'255,150,90',torch:'255,160,70',campfire:'255,150,60',stonelamp:'255,205,110',rune:'110,255,232',moonflower:'150,190,255',door:'160,225,255',pearl:'255,225,250',podium:'255,220,120',bubbles:'150,235,255',mosaic:'255,220,140'};
  const SIZE={res_crystal:66,res_gem:66,res_moonstone:58,res_feather:58,res_snow:58,res_reed:72,res_bamboo:72,res_herb:58,res_shell:50,res_flower:56,boat:92,cable:88,train:86,ferris:118,carousel:104,stall:88,board:80,bench:76,fountain:92,stonelamp:84,tree:100,garland:92,podium:80,snowpanda:78,castle:80,door:86,campfire:70,drum:70,bell:78,chest:66,xylophone:72,sign:74,mirror:78,telescope:74,flag:80,rune:72,mail:72,torch:72,pinwheel:74,bamboo:74,chime:72,redlamp:62,crystal:66,amethyst:66,emerald:66,orb:66,feather:52,ticket:50,herb:48,shell:44,star:52,sprout:52,pail:54,snowballs:50,bubbles:58,ball:46,fish:58,ore:62};
  const PICK={
    ferry_harbor:'boat',ferry_beach:'boat',cable_peak:'cable',cable_town:'cable',rail_market:'train',rail_village:'train',fair_wheel:'ferris',fair_carousel:'carousel',music_harbor:'drum',music_festival:'xylophone',night_door:'door',night_exit:'door',night_glow:'fireflies',
    job_post_start:'mail',job_post_finish:'parcel',job_baker_start:'bread',job_baker_finish:'bread',job_tailor_start:'fabric',job_tailor_finish:'fabric',market_sell:'stall',pet_training:'pinwheel',pet_restspot:'ball',pet_show:'podium',fashion_stage:'mirror',pulse_station:'board',
    seasonal_mark0:'gift',seasonal_mark1:'star',seasonal_mark2:'redlamp',seasonal_mark3:'gift',seasonal_mark4:'star',
    sanctuary_prepare:'rune',sanctuary_finish:'amethyst',moon_temple_prepare:'rune',moon_temple_finish:'moon',cloud_palace_prepare:'cloud',cloud_palace_finish:'redlamp',cafe_prepare:'tea',cafe_finish:'tea',
    glade_swing:'chime',glade_rest:'bench',beach_fish:'fish',harbor_fish:'rod',coral_fish:'fish',waterfall_fish:'fish',cafe_tea:'tea',town_sit:'bench',sky_stars:'star',forest_cache:'chest',harbor_cache:'chest',frost_cache:'chest',market_cache:'chest',cave_cache:'chest',club_palace_rest:'cloud',
    glade_prepare:'sprout',glade_finish:'bloom',town_prepare:'drum',town_finish:'bell',beach_prepare:'driftwood',beach_finish:'stonelamp',forest_prepare:'mushroom',forest_finish:'orb',mountain_prepare:'pinwheel',mountain_finish:'campfire',harbor_prepare:'rod',harbor_finish:'bell',village_prepare:'bloom',village_finish:'redlamp',cave_prepare:'amethyst',cave_finish:'crystal',home_prepare:'tea',home_finish:'tea',boutique_prepare:'fabric',boutique_finish:'garland',coral_prepare:'moonflower',coral_finish:'pearl',temple_prepare:'mosaic',temple_finish:'rune',frost_prepare:'snowballs',frost_finish:'stonelamp',sky_prepare:'pinwheel',sky_finish:'redlamp',fair_prepare:'garland',fair_finish:'carousel',market_prepare:'stall',market_finish:'sign',grotto_prepare:'emerald',grotto_finish:'emerald',archive_prepare:'scroll',archive_finish:'redlamp',observatory_prepare:'telescope',observatory_finish:'orb',waterfall_prepare:'pail',waterfall_finish:'fountain',poststation_prepare:'parcel',poststation_finish:'mail',clubhouse_prepare:'tea',clubhouse_finish:'crown',club_garden_prepare:'moonflower',club_garden_finish:'fountain',
    water_garden:'water',ring_bell:'bell',enter_boutique:'sign',leave_boutique:'door',collect_shells:'shell',fish_dock:'rod',forest_bloom:'moonflower',forest_game:'book',mountain_view:'telescope',harbor_light:'stonelamp',visit_house:'door',leave_house:'door',cave_crystal:'crystal',fill_pail:'pail',plant_seed:'sprout',harvest_bamboo:'bamboo',light_glade:'redlamp',cafe_visit:'tea',cafe_delivery:'mushroom',notice_board:'board',town_rest:'bench',sandcastle:'castle',shore_splash:'ball',beach_rest:'ball',pick_mushroom:'mushroom',forest_shrine:'orb',forest_bridge:'bubbles',mountain_flag:'report',telescope:'telescope',race_gate:'flag',harbor_package:'parcel',harbor_memory:'redlamp',mail_delivery:'mail',wind_chime:'chime',cave_polish:'amethyst',cave_torch:'torch',crystal_delivery:'gift',boutique_mirror:'mirror',boutique_counter:'stall',home_window:'star',home_design:'fabric',
    coral_pearl:'pearl',coral_bubbles:'bubbles',temple_mosaic:'mosaic',temple_gate:'door',frost_snow:'snowpanda',frost_lights:'stonelamp',sky_wind:'pinwheel',sky_view:'telescope',fair_ticket:'ticket',market_workshop:'sign',market_trade:'stall',club_tea:'tea',club_light:'redlamp',grotto_pool:'fountain',
  };
  const KIND={travel:'sign',panel:'board',ambient:'star',horizon:'chest'};
  const im=new Image();let ready=false,asleep=null;
  im.onload=()=>{
    // Colourless copy for things that are not available yet.
    asleep=document.createElement('canvas');asleep.width=im.naturalWidth;asleep.height=im.naturalHeight;const g=asleep.getContext('2d');g.drawImage(im,0,0);g.globalCompositeOperation='saturation';g.globalAlpha=.85;g.fillStyle='#808080';g.fillRect(0,0,asleep.width,asleep.height);g.globalCompositeOperation='destination-in';g.globalAlpha=1;g.drawImage(im,0,0);ready=true;
  };im.src=new URL('art/objects.webp?v=32',base).href;
  const kicks=new Map(),alive=new Map();
  // Nudge neighbours apart so that things stay readable. Walking targets do not change.
  function arrange(list,fixed=[]){
    const at=new Map(list.map(o=>[o.key,{x:o.x,y:o.y,ox:o.x,lock:o.lock}])),all=[...at.values(),...fixed.map(f=>({...f,ox:f.x,lock:true}))];
    for(let n=0;n<40;n++){let moved=false;for(let i=0;i<all.length;i++)for(let j=i+1;j<all.length;j++){const a=all[i],b=all[j],dx=b.x-a.x,dy=Math.abs(b.y-a.y);if((a.lock&&b.lock)||dy>38||Math.abs(dx)>=62)continue;const dir=dx||((a.ox<=b.ox)?1:-1),push=Math.min(6,(62-Math.abs(dx))/2+.5)*Math.sign(dir);if(!a.lock)a.x-=push;if(!b.lock)b.x+=push;moved=true;}for(const v of all)if(!v.lock)v.x=Math.max(v.ox-46,Math.min(v.ox+46,Math.max(48,Math.min(912,v.x))));if(!moved)break;}
    return at;
  }
  const nameFor=(key,o)=>PICK[key]||KIND[o?.kind]||'orb';
  const resource=n=>NAMES.includes('res_'+n.resource)?'res_'+n.resource:'star';
  function kick(key,x,y,name){kicks.set(key,performance.now());if(x!==undefined)fx?.sparkle(x,y,LIGHT[name]||'255,236,170',12);}
  /** x,y is the spot on the ground. options: near, hover, goal, dim, done, small */
  function draw(ctx,key,name,x,y,now,{near=false,hover=false,goal=false,dim=false,done=false,small=false}={}){
    if(!ready)return false;const i=NAMES.indexOf(name);if(i<0)return false;
    const floats=FLOAT.has(name)||small,seed=(x*7+y*3)%97;let size=(SIZE[name]||60)*(small?.62:1)*(.84+Math.min(1,Math.max(0,(y-180)/355))*.16);
    const want=hover?1.14:near||goal?1.05:1,had=alive.get(key)??1,scale=had+(want-had)*.18;alive.set(key,scale);size*=scale;
    let lift=floats?13+(calm?0:Math.sin(now/640+seed)*5):0,rot=0,sx=1,sy=1;const t=(now-(kicks.get(key)??-9999))/900;
    if(t<1&&!calm){const k=1-t;lift+=Math.sin(Math.min(1,t*1.6)*Math.PI)*22;rot=Math.sin(t*19)*.2*k;sx=1+Math.sin(t*22)*.13*k;sy=1-Math.sin(t*22)*.13*k;}
    else if(!calm){if(['chime','redlamp','feather','ticket','bell'].includes(name))rot=Math.sin(now/900+seed)*.055;else if(['bloom','moonflower','herb','sprout','reed','bamboo','tree','res_reed','res_bamboo','res_herb','res_flower'].includes(name))rot=Math.sin(now/1100+seed)*.03;}
    ctx.save();
    ctx.fillStyle='rgba(30,22,12,'+(floats?.24:.32)+')';ctx.beginPath();ctx.ellipse(x,y,size*(floats?.27-lift*.002:.4),size*(floats?.085:.11),0,0,Math.PI*2);ctx.fill();
    const color=LIGHT[name];if(fx&&(color||goal||hover)&&!dim)fx.halo(ctx,x,y-lift-size*.5,size*(goal||hover?1.15:.88),goal||hover?'255,232,140':color,(goal||hover?.62:done?.62:.42)+(calm?0:Math.sin(now/700+seed)*.08));
    ctx.translate(x,y-lift);ctx.rotate(rot);ctx.scale(sx,sy);ctx.globalAlpha=dim?.86:1;
    ctx.drawImage(dim?asleep:im,i%COLS*CELL,Math.floor(i/COLS)*CELL,CELL,CELL,-size/2,-size*.96,size,size);ctx.restore();
    // A few living details: drifting glints around crystals, steam above tea, embers above fire.
    if(!calm&&!dim&&!small){
      if(color&&floats)for(let n=0;n<3;n++){const a=now/1300+n*2.1+seed,q=.5+.5*Math.sin(now/260+n*2+seed);ctx.save();ctx.globalAlpha=q;ctx.translate(x+Math.cos(a)*size*.52,y-lift-size*.5+Math.sin(a)*size*.2);ctx.fillStyle='rgb('+color+')';ctx.beginPath();for(let c=0;c<8;c++){const r=c%2?1.2:4.2,b=c/8*Math.PI*2;ctx.lineTo(Math.cos(b)*r,Math.sin(b)*r);}ctx.fill();ctx.restore();}
      if(name==='campfire'||name==='torch'){if(name==='campfire'){for(let n=0;n<4;n++){const f=(now/520+n*.27)%1;ctx.save();ctx.globalAlpha=(1-f)*.9;ctx.fillStyle=n%2?'#ffd257':'#ff8a2b';ctx.beginPath();ctx.ellipse(x+Math.sin(now/170+n*2)*6,y-size*.38-f*30,8*(1-f)+1,13*(1-f)+2,0,0,Math.PI*2);ctx.fill();ctx.restore();}}if(Math.random()<.05)fx?.ember(x,y-size*.8);}
    }
    return {x,y:y-lift-size*.48,h:size};
  }
  /** A single picture, centred on x,y, for signs and hints. */
  function stamp(ctx,name,x,y,size){const i=NAMES.indexOf(name);if(!ready||i<0)return false;ctx.drawImage(im,i%COLS*CELL,Math.floor(i/COLS)*CELL,CELL,CELL,x-size/2,y-size/2,size,size);return true;}
  return {stamp,arrange,draw,kick,nameFor,resource,isReady:()=>ready};
};
