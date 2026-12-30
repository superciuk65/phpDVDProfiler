// Run with node tests/import/catalogue-compact.cjs
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const source=fs.readFileSync(__dirname+'/../../cineteca/app.js','utf8');
const code=source.slice(source.indexOf('function catalogueRows('),source.indexOf("get('?catalogo=compact1"));
const decode=vm.runInNewContext(code+'\ncatalogueRows');
const original=[{id:'collection',countas:0,hasVisibleChildren:true},
 {id:'disc',countas:1,parentIds:['collection'],genres:['Commedia'],released:null},
 {id:'other',countas:1,hasVisibleChildren:false}];
assert.equal(decode(original),original);
assert.deepEqual(decode({fields:[],rows:[]}),[]);
const rows=decode({
 fields:[['id','countas','hasVisibleChildren'],['id','countas','parentIds','genres','released']],
 rows:[[0,['collection',0,true]],[1,['disc',1,['collection'],['Commedia'],null]],[0,['other',1,false]]]
});
assert.deepEqual(JSON.parse(JSON.stringify(rows)),original);
assert(!('purchasedate' in rows[0]));
assert(!('released' in rows[0]));
console.log('PASS compact and legacy catalogue responses');
