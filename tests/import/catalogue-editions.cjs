// Run with Node.js. Extract only the pure matching function from the browser script.
const assert=require('node:assert/strict');
const fs=require('node:fs');
const src=fs.readFileSync(__dirname+'/../../cineteca/app.js','utf8');
const start=src.indexOf('function indexEditions(');
const indexEditions=require('node:vm').runInNewContext('('+src.slice(start,src.indexOf('function appendFormats(',start))+')');
const profile={ownedProfile:'1',title:'Il porto',originaltitle:'The Harbour',productionyear:'1998',primedirector:'Test Person',isTV:false};
const rows=[
 {},{title:'Porto',parentIds:['box']},{originaltitle:''},
 {hasVisibleChildren:true},{productionyear:'2001'},{primedirector:'Other Person'},
 {originaltitle:'Another Film'},{ownedProfile:'0'},{isTV:true,primedirector:''},{productionyear:'0000'},
 {isTV:true,title:'Stagione 2'},{productionyear:'0000'}
].map((row,id)=>({...profile,...row,id:String(id)}));
indexEditions(rows);
assert.deepEqual([...rows[0].otherIds].sort(),['1']);
assert.deepEqual([...rows[1].otherIds],['0']);
assert.equal(rows[0].editionCount,'2+');
for(const row of rows.slice(2))assert.equal(row.otherIds,undefined);
const pair=[{...profile,id:'a'},{...profile,id:'b',originaltitle:''}];
indexEditions(pair);
assert.deepEqual([...pair[0].otherIds],['b']);
console.log('PASS edition matches, conflicting metadata, ownership, box sets, TV and invalid years');

// A TV movie can have different secondary genres across editions.
for(const tv of [[],[2],[0,1]]){
 const copies=['DVD','Blu-ray','4K'].map((format,i)=>({
  ...profile,id:String(i),format,title:'Duel',originaltitle:i===1?'Duel':'',
  productionyear:'1971',primedirector:'Steven Spielberg',
  primegenre:i===1?'Action':'Suspense/Thriller',isTV:tv.includes(i)
 }));
 indexEditions(copies);
 for(const f of copies){
  assert.deepEqual([...f.otherIds||[]].sort(),copies.filter(o=>o!==f).map(o=>o.id));
  assert.equal(f.editionCount,'2+');
 }
}
for(const change of [{title:'Stagione 2'},{primedirector:''},{productionyear:'1999'},{originaltitle:'Other'}]){
 const mixed=[{...profile,id:'a'},{...profile,id:'b',isTV:true,...change}];
 indexEditions(mixed);
 assert(mixed.every(f=>!f.otherIds));
}
console.log('PASS mixed TV tags, symmetric three-way links and conflicting metadata');
