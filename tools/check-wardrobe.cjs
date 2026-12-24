/* Native Canvas renderer QA. Install @napi-rs/canvas in a development-only
 * location or expose it via NODE_PATH. No database or browser server needed.
 * Usage: node tools/check-wardrobe.cjs /tmp/wardrobe-preview.png */
const assert=require('node:assert/strict'),fs=require('node:fs'),vm=require('node:vm'),path=require('node:path');
const {createCanvas,loadImage}=require('@napi-rs/canvas');
const root=path.join(__dirname,'../overlay/public/pandoki');
const catalog=JSON.parse(fs.readFileSync(path.join(__dirname,'../docs/inventory-catalog.json'),'utf8'));
const config=fs.readFileSync(path.join(__dirname,'../overlay/config/adventure.php'),'utf8');
const src=fs.readFileSync(path.join(root,'adventure.js'),'utf8');
const frames=JSON.parse(src.match(/const FRAMES=(\[[\s\S]*?\]);/)[1]);
const idleFrames=JSON.parse(src.match(/const IDLE_FRAMES=(\[[\s\S]*?\]);/)[1]);
const document={createElement:()=>createCanvas(1,1),currentScript:{src:'https://test.invalid/pandoki/inventory-icons.js'}};
const window={};
for(const name of ['inventory-icons.js','wardrobe.js'])vm.runInNewContext(fs.readFileSync(path.join(root,name),'utf8'),{window,document,URL});
const rig=window.PandokiWardrobe,items={};
const types=new Set(['hat','scarf','top','bottom','shoes','bag','wings','glasses']);
for(const [kind,id,, ,type] of catalog)if(kind==='item'&&types.has(type)){
  const source=config.split("'"+id+"'=>[")[1]?.split('],\n')[0]||'';
  const hue=source.match(/'hue'=>\s*(\d+)/);
  items[id]={type,...(hue?{hue:Number(hue[1])}:{})};
}
assert.equal(Object.keys(items).length,242);
const view=async name=>loadImage(path.join(root,'art',name));
(async()=>{
  const [walkSheet,idleSheet,hatSheet,hats,clothes]=await Promise.all(['panda-walk.png','panda-idle.png','hats-fitted.png','inventory-hats.webp','inventory-clothes.webp'].map(view));
  rig.configure({icons:window.PandokiInventoryIcons,images:{'inventory-hats.webp':hats,'inventory-clothes.webp':clothes},items,walkSheet,idleSheet,walkFrames:frames,standingFrames:idleFrames,hatSheet});
  const c=createCanvas(344,340),g=c.getContext('2d');
  function render(eq,row=0,frame=-1,style='classic'){
    g.clearRect(0,0,c.width,c.height);rig.draw(g,{equipment:eq,row,frame,style,x:172,y:318,height:240});
    return Buffer.from(g.getImageData(0,0,c.width,c.height).data);
  }
  function countDiff(a,b){let n=0;for(let i=0;i<a.length;i+=4)if(a[i]!==b[i]||a[i+1]!==b[i+1]||a[i+2]!==b[i+2]||a[i+3]!==b[i+3])n++;return n;}
  function transparentCorners(a){for(const [x,y] of [[0,0],[343,0],[0,339],[343,339]])assert.equal(a[(y*344+x)*4+3],0,'transparent corner');}
  const before=render({});
  for(const [id,it] of Object.entries(items)){
    const after=render({[it.type]:id});transparentCorners(after);
    assert.ok(countDiff(before,after)>25,id+' must render visibly');
  }
  // Wrong slots and invalid IDs cannot accidentally draw arbitrary items.
  assert.deepEqual(render({hat:'wear04_00',glasses:'invalid'}),before);
  // True rear view must not have eyewear pasted on the back of the head.
  assert.deepEqual(render({glasses:'wear00_00'},3),render({},3));
  assert.deepEqual(Array.from({length:8},(_,d)=>rig.directionRow(d)),[2,2,0,1,1,1,3,2]);
  const eq={hat:'hat_leaf',scarf:'scarf_amber',top:'wear04_00',bottom:'wear07_00',shoes:'wear08_05',glasses:'wear00_00',wings:'wear10_00',bag:'wear02_00'};
  const alt={hat:'hat_royal',scarf:'scarf_royal',top:'wear05_04',bottom:'wear06_04',shoes:'wear09_04',glasses:'wear01_04',wings:'team_wings',bag:'wear03_04'};
  for(let row=0;row<4;row++)for(let frame=-1;frame<4;frame++){
    const bare=render({},row,frame);
    for(const outfit of [eq,alt]){
      const worn=render(outfit,row,frame);transparentCorners(worn);assert.ok(countDiff(bare,worn)>900,row+':'+frame);
      assert.deepEqual(render(outfit,row,frame),worn,'cached render must match first render');
    }
  }
  assert.ok(rig.stats().looks<=72,'bounded LRU');assert.equal(rig.stats().masks,20);
  // Render the actual shared game renderer at a larger inspection scale.
  if(process.argv[2]){
    const preview=createCanvas(1000,1020),p=preview.getContext('2d');p.fillStyle='#eee9da';p.fillRect(0,0,1000,1020);
    p.font='13px sans-serif';p.fillStyle='#504c39';
    for(let row=0;row<4;row++)for(let frame=-1;frame<4;frame++){
      const x=100+(frame+1)*200,y=233+row*255;
      rig.draw(p,{equipment:eq,row,frame,x,y,height:180});p.fillText(['Vorne','Links','Rechts','Hinten'][row]+(frame<0?' · Stand':' · '+(frame+1)),x-40,y+16);
    }
    fs.writeFileSync(process.argv[2],preview.toBuffer('image/png'));
  }
  console.log('PASS: 242 wearable keys, all 20 poses (2 full outfits), rear glasses hidden, transparent corners, invalid slot rejection, eight direction mappings and bounded cache.');
})().catch(err=>{console.error(err);process.exitCode=1;});
