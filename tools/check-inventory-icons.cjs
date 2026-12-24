/* Dependency-free registry and rendering contract tests. */
const assert=require('node:assert/strict');
const fs=require('node:fs');
const path=require('node:path');
const vm=require('node:vm');
const root=path.join(__dirname,'../overlay');
const art=path.join(root,'public/pandoki');
class Image {complete=true;naturalWidth=768;naturalHeight=768;}
const window={};
vm.runInNewContext(fs.readFileSync(path.join(art,'inventory-icons.js'),'utf8'),{window,Image,URL,document:{currentScript:{src:'https://test.invalid/pandoki/inventory-icons.js'}}});
const {resolve,apply,drawResource}=window.PandokiInventoryIcons;
const php=fs.readFileSync(path.join(root,'config/adventure.php'),'utf8');
const parts={
 item:php.split(" 'items'=>[")[1].split(" 'pets'=>[")[0],
 pet:php.split(" 'pets'=>[")[1].split(" 'expeditions'=>")[0],
 resource:php.split("'life'=>['resources'=>[")[1].split("],'jobs'=>[")[0]
};
const keys=Object.fromEntries(Object.entries(parts).map(([k,s])=>[k,[...s.matchAll(/'([\w]+)'=>\['name'=>'([^']+)'/g)].map(m=>m[1])]));
assert.deepEqual(Object.fromEntries(Object.entries(keys).map(([k,v])=>[k,v.length])),{item:265,pet:42,resource:16});
const catalog=JSON.parse(fs.readFileSync(path.join(__dirname,'../docs/inventory-catalog.json'),'utf8'));
assert.equal(catalog.length,323);
const assets=new Set(),positions=new Set();
for(const [kind,ids] of Object.entries(keys)){
 for(const id of ids){
  const icon=resolve(kind,id);assert.ok(icon,kind+':'+id);
  assert.ok(icon.col>=0 && icon.col<icon.cols && icon.row>=0 && icon.row<icon.rows);
  const position=icon.file+':'+icon.col+':'+icon.row;
  if(!id.startsWith('wear')||id.endsWith('_00')){assert(!positions.has(position),'duplicate base illustration '+id);positions.add(position);}
  assets.add(icon.file);
  const el={style:{},className:'picture',textContent:'fallback',attrs:{},setAttribute(k,v){this.attrs[k]=v}};
  assert.equal(apply(el,kind,id),true);
  assert.equal(el.attrs['data-inventory-key'],id);
  assert.equal(el.attrs['aria-hidden'],'true');
  assert.match(el.style.backgroundImage,/inventory-.*\.webp/);
 }
}
assert.equal(positions.size,155);
assert.equal(assets.size,8);
for(let model=0;model<12;model++){
 const ids=keys.item.filter(k=>k.startsWith('wear'+String(model).padStart(2,'0')+'_'));
 assert.equal(ids.length,15);
 assert.equal(new Set(ids.map(k=>resolve('item',k).hue)).size,15);
 for(const id of ids){
  const source=parts.item.split('\n').find(l=>l.includes("'"+id+"'=>"));
  const expected=Number(source.match(/'hue_shift'=>(-?\d+)/)[1]);
  assert.equal(resolve('item',id).hue,expected,'existing palette mismatch: '+id);
 }
}
for(const [kind,key,name,badge] of catalog){
 assert.ok(keys[kind].includes(key));
 if(kind!=='resource') {
  const source=parts[kind].split('\n').find(l=>l.includes("'"+key+"'=>"));
  const expected=source.includes("'club_only'=>true")?'C':source.includes("'beta_only'=>true")?'B':source.includes("'team_only'=>true")?'TEAM':'';
  assert.equal(badge,expected,'access badge must match actual catalog');
 }
}
assert.equal(resolve('item','unknown'),null);assert.equal(resolve('bad','ore'),null);
let call;
assert.equal(drawResource({drawImage(...a){call=a;}},'crystal',50,50,24),true);
assert.equal(call.length,9);
assert.deepEqual(call.slice(1),[576,384,192,192,38,38,24,24]);
if(!process.argv.includes('--registry-only')) {
 for(const file of assets){const b=fs.readFileSync(path.join(art,'art',file));assert.equal(b.toString('ascii',0,4),'RIFF');assert.equal(b.toString('ascii',8,12),'WEBP');assert(b.length>10000,file);}
}
console.log('PASS: 323 catalogue entries, 155 unique motifs, 180 colour variants, 8 atlases, real access flags, DOM/Canvas binding.');
