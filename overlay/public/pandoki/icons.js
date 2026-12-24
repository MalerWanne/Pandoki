/* Pandoki icons: one painted picture set, including the island icons of beta 26.3, for the world, the menus, the map and the mini games.
   Texts from the configuration keep their symbols; known symbols are shown as pictures. */
window.PandokiIcons=(()=>{
  'use strict';
  const COLS=10,ROWS=14,CELL=200;
  const NAMES='crystal amethyst emerald orb rune moon shell pearl fish rod tea parcel mail scroll board telescope pinwheel flag torch sign boat cable train ferris carousel xylophone bloom moonflower herb sprout bamboo pail snowpanda ice snowballs castle driftwood feather reed ore star cloud fabric mirror stall gift fireflies mosaic ticket podium redlamp bubbles chime bread garland book crown door bench stonelamp mushroom ball campfire drum fountain bell chest tree lock anchor mountain palace umbrella paw heart gear coin shield sun note cookie pot compass pickaxe isle letter books bubble tools m_map m_quest m_panda m_shop m_home m_doki m_friends m_smile m_games key water food fire chair plant send quick medal questmark check arrow close search eye report fullscreen press res_ore res_gem res_bread res_reed res_moonstone res_feather res_paper res_bamboo res_herb res_shell res_fish res_crystal res_snow res_flower res_snack res_fabric'.split(' ');
  const SIGNS={
    '✦':'star','✧':'star','★':'star','⭐':'star','✨':'star','☀':'sun','☾':'moon','🌙':'moon','🌕':'moon','✿':'bloom','🌸':'bloom','🌼':'bloom','◆':'crystal','💎':'crystal','♛':'medal','👑':'crown','✉':'letter','♥':'heart','♪':'note','♫':'note','☘':'herb','🌿':'herb','🍃':'herb','☕':'tea','🍵':'tea','❄':'ice','☁':'cloud','⚙':'gear','⚓':'anchor','⛏':'pickaxe','✓':'check','▣':'parcel','☺':'m_smile','➜':'arrow','➤':'send',
    '🏡':'m_home','🏠':'m_home','🐟':'fish','🐠':'fish','🐡':'fish','🌱':'sprout','🪴':'plant','🏮':'redlamp','🎪':'garland','🐾':'paw','🏰':'palace','🛡':'shield','📚':'books','🔭':'telescope','💧':'water','🎋':'bamboo','🏖':'umbrella','🍄':'mushroom','🏔':'mountain','🌄':'mountain','🐚':'shell','🗿':'rune','🎡':'ferris','🎠':'carousel','🧺':'stall','🟢':'emerald','🔒':'lock','🗝':'key','🐼':'m_friends','🎮':'m_games','🛍':'m_shop','🎐':'chime','🔔':'bell','🚪':'door','🎣':'rod','📜':'scroll','🌊':'water','🫧':'bubbles','🚩':'report','🏁':'flag','📦':'parcel','📬':'mail','🔥':'fire','🎁':'gift','🪞':'mirror','🪑':'chair','🥐':'food','🌾':'reed','🪶':'feather','🍪':'food','🧵':'fabric','🍲':'food','🧭':'compass','🛠':'tools',
  };
  // [[name]] asks for a picture directly.
  const FIND=new RegExp('\\[\\[([a-z_]+)\\]\\]|('+Object.keys(SIGNS).join('|')+')\\uFE0F?','gu');
  function place(n,name){const i=NAMES.indexOf(name);if(i<0)return n;n.classList.add('px');n.style.setProperty('--px',(i%COLS)*100/(COLS-1)+'% '+Math.floor(i/COLS)*100/(ROWS-1)+'%');n.setAttribute('aria-hidden','true');return n;}
  const pic=name=>place(document.createElement('span'),name);
  /** Write a text into an element and show its symbols as pictures. Never interprets markup. */
  function put(node,text){
    const s=String(text??'');node.textContent='';let at=0;
    for(const m of s.matchAll(FIND)){const name=m[1]||SIGNS[m[2]];if(!NAMES.includes(name))continue;if(m.index>at)node.append(s.slice(at,m.index));node.append(pic(name));at=m.index+m[0].length;}
    if(at<s.length)node.append(s.slice(at));return node;
  }
  const resolve=s=>s==='!'?'questmark':SIGNS[String(s??'').replace('\uFE0F','')]||null;
  const nameOf=s=>resolve(s)||'star';
  return {NAMES,COLS,CELL,place,pic,put,nameOf,resolve};
})();
document.querySelectorAll('[data-px]').forEach(n=>window.PandokiIcons.place(n,n.dataset.px));
