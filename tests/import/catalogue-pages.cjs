// Run with node tests/import/catalogue-pages.cjs
const assert=require('node:assert/strict');
const fs=require('node:fs');
const vm=require('node:vm');
const source=fs.readFileSync(__dirname+'/../../cineteca/app.js','utf8');
const code=source.slice(source.indexOf('function appendPage('),source.indexOf('function render('));
for(const layout of ['grid','list','table']){
 function row(name){
  const element={name,alt:false};
  element.classList={
   contains:key=>key==='alt'&&element.alt,
   toggle:(key,value)=>{element.alt=value}
  };
  return element;
 }
 const container={rows:[],querySelector(){return this},append(page){this.rows.push(...page);this.lastElementChild=this.rows.at(-1)}};
 const heading=(month,count)=>row(month+count);
 const context={layout,document:{createDocumentFragment:()=>Object.assign([],{append(el){this.push(el)}})},
  galleryFilms:['A','A','A','B','B'].map((month,i)=>({month,i})),limit:2,
  monthTotals:new Map([['A',3],['B',2]]),periodKey:x=>x,periodLabel:x=>x,
  tableHeading:heading,periodHeading:heading,tableRow:f=>row(f.i),tile:f=>row(f.i),$:()=>container};
 vm.runInNewContext(code,context);
 for(const start of [0,2,4]){
  context.limit=start+2;
  context.appendPage(start,'month');
 }
 assert.deepEqual(container.rows.map(r=>r.name),['A3',0,1,2,'B2',3,4]);
 if(layout==='table')assert.deepEqual(container.rows.map(r=>r.alt),[false,true,false,true,false,true,false]);
 assert.equal(container.hidden,true);
}
console.log('PASS pagination across month boundaries in all three views');
