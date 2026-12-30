'use strict';
const $ = id => document.getElementById(id);
// Keep the built-in icon until the browser has loaded the custom image.
const logo=$('siteLogo');
if(logo){
 const showLogo=()=>{logo.hidden=!logo.naturalWidth};
 logo.addEventListener('load',showLogo);
 if(logo.complete)showLogo();
}
const labels=JSON.parse($('catalogueLabels').textContent);
const locale=document.documentElement.lang;
const titleCount=n=>labels.TITLES+' · '+n.toLocaleString(locale);
const hours=new Intl.NumberFormat(locale,{style:'unit',unit:'hour',unitDisplay:'short'});
const minutes=new Intl.NumberFormat(locale,{style:'unit',unit:'minute',unitDisplay:'short'});
const paths = {
 filmStrip:'M3 3h18v18H3zM7 3v18M17 3v18M3 8h4m10 0h4M3 16h4m10 0h4M3 12h18',
 success:'M22 12a10 10 0 1 1-20 0 10 10 0 1 1 20 0ZM7 12l3 3 7-7',
 warning:'M12 3 2 21h20ZM12 10v4m0 3v.2',
 purchases:'M4 8h16l1 13H3L4 8ZM8 10V7a4 4 0 0 1 8 0v3',
 tags:'M3 3h9l10 10-9 9L3 12ZM9 8a1 1 0 1 1-2 0 1 1 0 1 1 2 0Z',
 diagnostics:'M2 12h5l3-9 4 18 3-9h5',
 portraits:'M6 3h12a3 3 0 0 1 3 3v12a3 3 0 0 1-3 3H6a3 3 0 0 1-3-3V6a3 3 0 0 1 3-3ZM15 9a3 3 0 1 1-6 0 3 3 0 0 1 6 0ZM6 20v-1a6 5 0 0 1 12 0v1',
 menu:'M3 6h18M3 12h18M3 18h18',
 shelf:'M4 4v16M9 4v16m5-15 6 14M3 8h2m3 8h2',
 stats:'M5 20V10m7 10V4m7 16v-7',
 out:'M14 4h6v6m0-6L10 14m0-10H5v15h15v-5',
 moon:'M20 15A9 9 0 0 1 9 4a9 9 0 1 0 11 11Z',
 sun:'M17 12a5 5 0 1 1-10 0 5 5 0 1 1 10 0M12 1v2m0 18v2M1 12h2m18 0h2M4 4l1.5 1.5m13 13L20 20M4 20l1.5-1.5m13-13L20 4',
 search:'M18 10.5a7.5 7.5 0 1 1-15 0 7.5 7.5 0 1 1 15 0ZM16 16l5 5',
 filter:'M3 7h3m5 0h10M3 17h10m5 0h3M11 7a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0ZM18 17a2.5 2.5 0 1 1-5 0 2.5 2.5 0 1 1 5 0Z',
 sort:'M8 20V4L4 8m4-4 4 4m4-4v16l4-4m-4 4-4-4',
 grid:'M3 3h7v7H3zM14 3h7v7h-7zM3 14h7v7H3zM14 14h7v7h-7z',
 list:'M4 5h1m4 0h11M4 12h1m4 0h11M4 19h1m4 0h11',
 table:'M3 4h18v16H3zM3 9h18M3 14.5h18M10 9v11',
 close:'M6 6l12 12M6 18 18 6',
 refresh:'M20 5v5h-5M20 10a8.5 8.5 0 1 0 .5 4'
};
function icon(key) {
 return '<svg aria-hidden="true" width="20" height="20" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="'+paths[key]+'"/></svg>';
}
document.querySelectorAll('[data-i]').forEach(i => i.innerHTML=icon(i.dataset.i));
function node(tag,text,cls) {
 const el=document.createElement(tag);
 if (cls) el.className=cls;
 if (text!=null) el.textContent=text;
 return el;
}
function setting(key,value) {
 try {
  if(value===undefined) return localStorage.getItem('cineteca.'+key);
  localStorage.setItem('cineteca.'+key,value);
 } catch {}
}
function theme(dark) {
 document.documentElement.classList.toggle('dark',dark);
 // The installed app paints the system status bar with this colour.
 document.querySelector('meta[name="theme-color"]')?.setAttribute("content",dark?'#242525':'#ffffff');
 $('theme').innerHTML=icon(dark?'sun':'moon');
 $('theme').title=dark?labels.light:labels.dark;
 $('theme').setAttribute('aria-label',$('theme').title);
}
const palettes=['sky','teal','violet','classic'];
const savedPalette=setting('palette');
document.documentElement.dataset.palette=palettes.includes(savedPalette)?savedPalette:'sky';
theme(setting('theme')==='dark');
$('refresh')?.addEventListener("click",()=>location.reload());
$('theme').onclick=()=>{
 const dark=!document.documentElement.classList.contains('dark');
 theme(dark);
 setting('theme',dark?'dark':'light');
};
const fold=s=>(s||'').normalize('NFD').replace(/\p{M}/gu,'').toLocaleLowerCase(locale);
const types={genre:'genres',format:'format',year:'productionyear',audio:'audio',subtitles:'subtitles',
 origin:'countries',edition:'edition',classification:'classification',medium:'media',editionCount:'editionCount'};
for(const id of ['supplier','tags','locks','releaseYear','purchaseYear'])if($(id))types[id]=id;
let coverSize=Number(setting('size')??1);
if(![0,1,2].includes(coverSize))coverSize=1;
const layouts=['grid','list','table'];
let films=[],limit=48,layout=layouts.includes(setting('view'))?setting('view'):'grid',selected;
// The compact table shows many more rows per page than the cover views.
const pageSize=()=>layout==='table'?200:48;
function poster(f,src=f.cover,rear=false) {
 const box=node('span',null,'poster');
 if(src) {
  const img=node('img');
  img.alt=''; img.loading='lazy';
  img.onerror=()=>{
   if(f.cover && src!==f.cover){
    src=f.cover;
    img.src=src;
   }else box.replaceChildren(iconNode());
  };
  img.src=src;
  box.append(img);
  const banner=rear?f.backBanner:f.frontBanner;
  if(banner){
   const strip=node('img',null,'mediaBanner');
   strip.alt='';
   strip.loading='lazy';
   strip.onerror=()=>strip.remove();
   strip.src=banner;
   box.append(strip);
  }
 } else box.append(iconNode());
 return box;
}
function iconNode(){
 const el=node('span',labels.noImage,'placeholder');
 el.insertAdjacentHTML('afterbegin',icon('shelf'));
 return el;
}
function duration(n) {
 return +n ? [Math.floor(n/60)?hours.format(Math.floor(n/60)):'',n%60?minutes.format(n%60):''].filter(Boolean).join(' ') : '';
}
function group(...parts){return parts.filter(Boolean).join('  ·  ')}
const listDefaults=['productionyear','primegenre','primedirector','runningtime'];
const listFields=new Set(setting('listFields')?.split(',')??listDefaults);
const listDate=new Intl.DateTimeFormat(locale,{timeZone:'UTC'});
function listValue(f,key){
 const value=f[key];
 if(!listFields.has(key)||value==null||value==='')return '';
 if(key==='runningtime')return duration(value);
 if(key==='released'||key==='purchasedate'){
  if(!/^\d{8}$/.test(value))return '';
  const date=new Date(value.slice(0,4)+'-'+value.slice(4,6)+'-'+value.slice(6));
  return isNaN(date)?'':labels[labels.listFields[key]]+' '+listDate.format(date);
 }
 if(key==='collectionnumber')return +value?'#'+value:'';
 if(key==='reviewfilm')return +value?value+'/10':labels.unrated;
 if(key==='wishpriority')return labels.PRIORITY+' '+value;
 return value;
}
// Compact table: one row per title, columns chosen in the menu and kept in the browser.
const tableDefaults=['primegenre','purchasedate'];
const tableFields=new Set(setting('tableFields')?.split(',')??tableDefaults);
const tableDate=new Intl.DateTimeFormat(locale,{day:'2-digit',month:'short',year:'numeric',timeZone:'UTC'});
function tableColumns(){
 return Object.keys(labels.tableFields).filter(k=>tableFields.has(k));
}
function tableValue(f,key){
 const value=f[key];
 if(value==null||value==='')return '';
 if(key==='runningtime')return duration(value);
 if(key==='released'||key==='purchasedate'){
  if(!/^\d{8}$/.test(value))return '';
  const date=new Date(value.slice(0,4)+'-'+value.slice(4,6)+'-'+value.slice(6));
  return isNaN(date)?'':tableDate.format(date);
 }
 if(key==='collectionnumber')return +value?'#'+value:'';
 if(key==='reviewfilm')return +value?value+'/10':'';
 return String(value);
}
function sortByColumn(key){
 const options=[...$('sort').options].map(o=>o.value).filter(v=>v.split('-')[0]===key);
 if(!options.length)return;
 const current=$('sort').value;
 // A second click on the same column flips the direction.
 $('sort').value=current.split('-')[0]===key?options.find(v=>v!==current)??current:options[0];
 setting('sort',$('sort').value);
 render();
}
function tableHead(key,direction){
 const head=node('thead'),row=node('tr');
 for(const column of ['title',...tableColumns()]){
  const name=column==='title'?labels.TITLE:labels[labels.tableFields[column]];
  const cell=node('th',null,'col-'+column);
  cell.scope='col';
  // Columns without a sort option (the format icons) get a plain heading.
  if(![...$('sort').options].some(o=>o.value.split('-')[0]===column)){
   cell.append(node('span',name,'plainHead'));
   row.append(cell);
   continue;
  }
  const button=node('button',name);
  if(column===key){
   cell.setAttribute('aria-sort',direction==='asc'?'ascending':'descending');
   button.append(node('span',direction==='asc'?'▲':'▼','sortMark'));
  }
  button.onclick=()=>sortByColumn(column);
  cell.append(button);
  row.append(cell);
 }
 head.append(row);
 return head;
}
function formatIndicator(f,tag='td'){
 const cell=node(tag,null,tag==='td'?'col-format':'detailFormat'),icon=labels.formatIcons[f.builtinmediatype];
 // Custom media types have no classic icon: show their name instead.
 if(f.custommediatype||!icon){cell.textContent=f.format||'';return cell}
 const img=node('img',null,icon.split('?')[0].endsWith('.svg')?'vector':'');
 img.src=icon;
 img.alt=img.title=f.format;
 img.onerror=()=>cell.replaceChildren(f.format);
 cell.append(img);
 return cell;
}
function tableRow(f){
 const row=node('tr'),title=node('th',null,'col-title'),open=node('button',f.title);
 title.scope='row';
 if(f.hasVisibleChildren)open.append(node('span','›','boxMark'));
 open.onclick=e=>{e.stopPropagation();openFilm(f)};
 title.append(open);
 row.append(title);
 for(const column of tableColumns())row.append(column==='format'?formatIndicator(f):node('td',tableValue(f,column),'col-'+column));
 row.onclick=()=>openFilm(f);
 return row;
}
function tableHeading(label,count){
 const row=node('tr',null,'tablePeriod'),cell=node('th');
 cell.scope='colgroup';
 cell.colSpan=1+tableColumns().length;
 cell.append(node('span',label),node('span','('+count.toLocaleString(locale)+')','periodCount'));
 row.append(cell);
 return row;
}
function filmTable(key,direction){
 const table=node('table',null,'filmTable');
 table.append(tableHead(key,direction),node('tbody'));
 return table;
}
let showFormat=setting('showFormat')!=='0';
function filmMetadata(f,list=false) {
 return group(list?listValue(f,'productionyear'):f.productionyear,
              list?listValue(f,'primegenre'):f.primegenre,showFormat?f.format:'');
}
function tile(f) {
 const b=node('button',null,'tile');
 const p=poster(f,layout==='grid'?f.fullCover||f.cover:f.cover);
 const body=node('span',null,'caption');
 body.append(node('strong',f.title));
 const meta=(...keys)=>{
  const text=group(...keys.map(k=>listValue(f,k)));
  if(text)body.append(node('span',text,'meta'));
 };
 const details=filmMetadata(f,layout==='list');
 if(details)body.append(node('span',details,'meta'));
 if(f.hasVisibleChildren)body.append(node('span',labels.BOXSET+' ›','boxLink'));
 if(layout==='list'){
  meta('primedirector','runningtime');
  meta(...Object.keys(labels.listFields).filter(k=>!listDefaults.includes(k)));
 }
 b.append(p,body);
 if(f.format)p.setAttribute('aria-hidden','true');
 b.onclick=()=>openFilm(f);
 return b;
}
let creditIds=null, searchTimer, pendingSearch;
const personFields=['actor','director','crewName'];
// Only the catalogue controls belong here. Never store administration fields.
const alphabet=node('div',null,'alphabet');
alphabet.setAttribute('role','group');
alphabet.setAttribute('aria-label',labels.alphabet||'A–Z');
alphabet.hidden=setting('alphabet')!=='1';
$('films').before(alphabet);
let initial='';
function titleInitial(f){
 const first=fold(f.sortInitial?.trim()||f.title).trim().charAt(0).toUpperCase();
 return /^[A-Z]$/.test(first)?first:/^[0-9]$/.test(first)?'0–9':'#';
}
for(const letter of ['', '0–9', ...'ABCDEFGHIJKLMNOPQRSTUVWXYZ','#']){
 const button=node('button',letter||labels.ALL);
 button.type='button';
 button.value=letter;
 button.onclick=()=>{initial=letter;render()};
 alphabet.append(button);
}
const resumeKey='cineteca.resume:'+new URL('.',location.href).pathname;
const resumeFields=['query','titleOnly','editionText',...personFields,...Object.keys(types)];
const resumeShelf=$('menu').dataset.shelf;
let resumeReady=false,resumeTarget=null,catalogueY=0;
function resumeData(){
 try{
  const saved=JSON.parse(localStorage.getItem(resumeKey));
  if(Array.isArray(saved))return saved;
 }catch{}
 return null;
}
function toggleResume(enabled){
 try{
  if(enabled){
   localStorage.setItem(resumeKey,'[]');
   saveCatalogue();
  }else{
   localStorage.removeItem(resumeKey);
   resumeTarget=null;
  }
 }catch{}
 return resumeData()!==null;
}
function saveCatalogue(){
 if(!resumeReady||resumeShelf==='invalid'||resumeTarget)return;
 const records=resumeData();
 if(!records)return;
 const fields={};
 for(const id of resumeFields)if($(id).value)fields[id]=$(id).value;
 const state={shelf:resumeShelf,initial,fields,limit,y:$('catalog').hidden?catalogueY:scrollY,panel:!$('panel').hidden};
 try{
  localStorage.setItem(resumeKey,JSON.stringify([state,...records.filter(r=>r?.shelf!==resumeShelf)]));
 }catch{}
}
function restoreCatalogue(){
 resumeReady=true;
 const state=resumeData()?.find(r=>r?.shelf===resumeShelf);
 if(!state?.fields){render();return}
 let changed=false;
 for(const id of resumeFields){
  const value=state.fields[id],el=$(id);
  if(typeof value!=='string'||!value)continue;
  if(el.tagName==='SELECT'&&![...el.options].some(o=>o.value===value)){
   changed=true;
   continue;
  }
  el.value=value;
 }
 if(!alphabet.hidden&&films.some(f=>f.initial===state.initial))initial=state.initial;
 if(state.panel===true&&$('panel').hidden)$('filters').click();
 if(!changed){
  resumeTarget={limit:Number.isSafeInteger(state.limit)?Math.min(state.limit,films.length):0,
   y:Number.isFinite(state.y)?Math.max(0,state.y):0};
 }
 if(personFields.some(id=>$(id).value.trim()))searchCredits();
 else render();
}
window.addEventListener('pagehide',saveCatalogue);
document.addEventListener('visibilitychange',()=>{
 if(document.hidden)saveCatalogue();
});
function searchCredits(){
 clearTimeout(searchTimer);
 pendingSearch?.abort();
 const params=new URLSearchParams();
 for(const id of personFields){
  const value=$(id).value.trim();
  if(value)params.set(id,value);
 }
 const status=$('searchStatus');
 if(!params.toString()){
  pendingSearch=null;
  creditIds=null;
  status.textContent='';
  render();
  return;
 }
 const request=new AbortController();
 pendingSearch=request;
 status.textContent=labels.searching;
 creditIds=new Set();
 render();
 searchTimer=setTimeout(async()=>{
  try{
   const ids=await get('?credits&'+params,request.signal);
   if(request.signal.aborted)return;
   creditIds=new Set(ids);
   status.textContent='';
   pendingSearch=null;
   render();
  } catch {
   if(!request.signal.aborted)status.textContent=labels.searchError;
  }
 },300);
}
for(const id of personFields)$(id).oninput=searchCredits;
let galleryFilms=[];
function textFilter() {
 const title=fold($('titleOnly').value.trim());
 const edition=fold($('editionText').value.trim());
 const term=fold($('query').value.trim());
 const parts=term.split(/\s+/);
 const director=parts.length>1?[...parts.slice(1),parts[0]].join(' '):'';
 return f=>(!creditIds||creditIds.has(f.id))
  &&(f.search.includes(term)||(director&&f.directorSearch.includes(director)))
  &&(!title||f.titles.some(v=>title.startsWith('^')?v.startsWith(title.slice(1)):v.includes(title)))
  &&f.editionSearch.includes(edition);
}
const sortCollator=new Intl.Collator(locale,{sensitivity:'base',numeric:true});
function secondarySort(){
 const value=setting('thenSort')||'';
 const key=value.split('-')[0];
 return key!=='title'&&key!==$('sort').value.split('-')[0]&&[...$('sort').options].some(o=>o.value===value)?value:'';
}
function sortComparator(key,direction){
 const text=['primedirector','primegenre','classification'].includes(key);
 const missing=v=>v==null||v===''||(!text&&key!=='reviewfilm'&&Number(v)===0);
 return (a,b)=>{
  const x=a[key],y=b[key];
  if(missing(x)||missing(y))return Number(missing(x))-Number(missing(y));
  const delta=text?sortCollator.compare(x,y):Number(x)-Number(y);
  return direction==='asc'?delta:-delta;
 };
}
// Date sorts are split into month sections, like the classic list did.
const periodFields=new Set(['purchasedate','released']);
const periodFormat=new Intl.DateTimeFormat(locale,{month:'long',year:'numeric',timeZone:'UTC'});
function periodKey(value){
 return /^\d{8}$/.test(value||'')&&+value.slice(0,4)>0&&+value.slice(4,6)>0?value.slice(0,6):'';
}
function periodLabel(key){
 if(!key)return labels.UNKNOWN;
 const text=periodFormat.format(new Date(Date.UTC(+key.slice(0,4),+key.slice(4,6)-1,1)));
 return text.charAt(0).toLocaleUpperCase(locale)+text.slice(1);
}
function periodHeading(label,count){
 const heading=node('h2',null,'period');
 heading.append(node('span',label),node('span','('+count.toLocaleString(locale)+')','periodCount'));
 return heading;
}
// A new result set starts a new page sequence. Keep existing nodes on More.
let monthTotals=null;
function appendPage(start,key){
 const table=layout==='table';
 const container=table?$('films').querySelector('tbody'):$('films');
 const page=document.createDocumentFragment();
 let odd=container.lastElementChild?.classList.contains('alt')||false;
 let previous=start&&monthTotals?periodKey(galleryFilms[start-1][key]):null;
 for(const film of galleryFilms.slice(start,limit)){
  if(monthTotals){
   const month=periodKey(film[key]);
   if(month!==previous){
    const heading=table?tableHeading:periodHeading;
    page.append(heading(periodLabel(month),monthTotals.get(month)));
    previous=month;
    odd=false;
   }
  }
  const el=table?tableRow(film):tile(film);
  if(table)el.classList.toggle('alt',odd=!odd);
  page.append(el);
 }
 container.append(page);
 $('more').hidden=galleryFilms.length<=limit;
}
function render(){
 limit=pageSize();
 const target=!pendingSearch&&resumeTarget;
 if(target)limit=Math.max(limit,target.limit);
 const keys=Object.keys(types).filter(k=>$(k).value).map(k=>[types[k],$(k).value]);
 $('clearQuery').hidden=!$('query').value;
 $('badge').textContent=keys.length+['titleOnly','editionText',...personFields].filter(id=>$(id).value.trim()).length||'';
 const matchText=textFilter();
 const matches=films.filter(f=>matchText(f)
  &&keys.every(([field,wanted])=>{
  const value=f[field];
  return Array.isArray(value)?value.includes(wanted):value===wanted;
 }));
 // A match anywhere inside a set brings its outer box into the results.
 if(!alphabet.hidden){
  const available=new Set(matches.map(f=>f.initial));
  for(const button of alphabet.children){
   button.disabled=!!button.value&&button.value!==initial&&!available.has(button.value);
   button.setAttribute('aria-pressed',String(initial===button.value));
  }
 }
 const results=new Set(initial?matches.filter(f=>f.initial===initial):matches);
 for(const film of results){
  for(const parent of film.parentIds||[])results.add(filmsById.get(parent));
 }
 const items=films.filter(f=>results.has(f) && !contained.has(f.id));
 const [key,direction]=$('sort').value.split('-');
 if(key==='title'){
  // Keep the DVD Profiler sort title supplied by the server.
  if(direction==='desc')items.reverse();
 }else{
  const primary=sortComparator(key,direction);
  const secondary=secondarySort().split('-');
  const tie=secondary[0]?sortComparator(...secondary):null;
  items.sort((a,b)=>primary(a,b)||(tie?tie(a,b):0));
 }
 galleryFilms=items;
 $('films').className=layout+' size'+coverSize;
 monthTotals=null;
 if(periodFields.has(key)){
  monthTotals=new Map();
  for(const film of items){
   const month=periodKey(film[key]);
   monthTotals.set(month,(monthTotals.get(month)||0)+1);
  }
 }
 $('films').replaceChildren();
 if(layout==='table')$('films').append(filmTable(key,direction));
 appendPage(0,key);
 $('count').textContent=pendingSearch?'…':titleCount(items.length);

 $('empty').hidden=!!items.length||!!pendingSearch;
 if(target){
  resumeTarget=null;
  window.scrollTo(0,target.y);
 }
 for(const id of layouts) $(id).setAttribute('aria-pressed',String(layout===id));
}
for(const id of layouts) $(id).onclick=()=>{layout=id;setting('view',id);render()};
$('more').onclick=()=>{
 if(limit>=galleryFilms.length)return;
 const start=limit;
 limit+=pageSize();
 appendPage(start,$('sort').value.split('-')[0]);
};
$('editionText').oninput=$('titleOnly').oninput=$('query').oninput=()=>render();
$('clearQuery').onclick=()=>{
 $('query').value='';
 $('query').focus();
 render();
};
document.querySelectorAll('#catalog select').forEach(el=>el.onchange=()=>{
 if(el.id==='sort')setting('sort',el.value);
 render();
});
const previousSort=setting('sort');
const legacySort=['title-asc','title-desc','productionyear-desc','productionyear-asc','runningtime-desc','collectionnumber-asc'];
$('sort').value=legacySort[previousSort]||previousSort||'title-asc';
if($('sort').selectedIndex<0)$('sort').selectedIndex=0;
$('filters').onclick=()=>{
 $('panel').hidden=!$('panel').hidden;
 $('filters').setAttribute('aria-expanded',String(!$('panel').hidden));
};
$('reset').onclick=()=>{initial='';$('editionText').value=$('titleOnly').value='';Object.keys(types).forEach(k=>$(k).selectedIndex=0);personFields.forEach(id=>$(id).value='');searchCredits()};
$('clear').onclick=()=>{$('query').value='';$('reset').click()};
async function get(url,signal) {
 const endpoint=new URL(url,location.href);
 endpoint.searchParams.set('shelf',$('menu').dataset.shelf);
 const response=await fetch(endpoint,{signal});
 if(!response.ok) throw Error();
 return response.json();
}
function zoomCover(f,src,rear,sides){
 const dialog=$('zoom'),large=$('large');
 const picture=poster({...f,cover:src},src,rear);
 const cover=picture.querySelector('img');
 function fit(){
  if(!large.contains(picture))return;
  const banner=picture.querySelector('.mediaBanner');
  const ratio=img=>img?.naturalWidth?img.naturalHeight/img.naturalWidth:0;
  // Both images share the same width. CSS keeps their combined height in view.
  dialog.style.setProperty('--cover-ratio',1/((ratio(cover)||1.5)+ratio(banner)));
 }
 for(const img of picture.querySelectorAll('img')){
  img.loading='eager';
  img.addEventListener('load',fit);
  img.addEventListener('error',fit);
 }
 large.replaceChildren(picture);
 fit();
 if(!dialog.open)dialog.showModal();
 // The sheet may open before the opposite image finishes loading.
 const opposite=rear?sides?.front:sides?.back;
 if(!opposite)return;
 function enableFlip(){
  if(!dialog.open||large.firstChild!==picture||!opposite.naturalWidth)return;
  const flip=node('button',null,'flipCover');
  flip.type='button';
  flip.title=rear?labels.zoomFront:labels.zoomBack;
  flip.setAttribute('aria-label',flip.title);
  flip.onclick=()=>{
   const focused=document.activeElement===flip;
   zoomCover(f,opposite.currentSrc||opposite.src,!rear,sides);
   if(focused)large.querySelector('button')?.focus({preventScroll:true});
  };
  large.replaceChildren(flip);
  flip.append(picture);
 }
 if(opposite.complete)enableFlip();
 else opposite.addEventListener('load',enableFlip,{once:true});
}
$('shrink').onclick=()=>dismissDialog($('zoom'));
$('zoom').onclick=e=>{if(e.target===$('zoom')) dismissDialog($('zoom'))};
function filmLink(f){
 // Share only the current shelf and profile, never unrelated URL parameters.
 const url=new URL('index.php',location.href);
 url.searchParams.set('shelf',$('menu').dataset.shelf);
 url.searchParams.set('profile',f.id);
 return url;
}
function copyFilmLink(side,f){
 const button=node('button',labels.copyLink);
 button.id='copyFilmLink';
 button.setAttribute('aria-live','polite');
 side.append(button);
 let timer,field;
 button.onclick=async()=>{
  const link=filmLink(f).href;
  try{
   await navigator.clipboard.writeText(link);
   field?.remove();
   button.textContent=labels.linkCopied;
   clearTimeout(timer);
   timer=setTimeout(()=>button.textContent=labels.copyLink,2200);
  }catch{
   if(!button.isConnected)return;
   field??=node('input',null,'filmLink');
   field.readOnly=true;
   field.value=link;
   field.setAttribute('aria-label',labels.copyLink);
   button.after(field);
   field.focus();
   field.select();
  }
 };
}
function artwork(f,d){
 const side=node('div',null,'sleeve');
 const cover=d.cover||f.fullCover||f.cover;
 const front=poster(f,cover);
 const sides={front:front.querySelector('img')};
 const controls=node('div',null,'coverActions');
 side.append(front,controls);
 function control(short,label,src,rear=false){
  const button=node('button',short);
  button.insertAdjacentHTML('afterbegin',icon('search'));
  button.setAttribute('aria-label',label);
  button.title=label;
  button.onclick=()=>zoomCover(f,src,rear,sides);
  controls.append(button);
  return button;
 }
 if(front.querySelector('img')){
  const show=control(labels.coverFront,labels.zoomFront,cover);
  front.onclick=()=>show.click();
  front.style.cursor='zoom-in';
  front.querySelector('img')?.addEventListener('error',()=>{show.disabled=true;show.hidden=true});
 }
 if(d.back){
  const probe=new Image();
  sides.back=probe;
  probe.onload=()=>control(labels.coverBack,labels.zoomBack,d.back,true);
  probe.src=d.back;
 }
 copyFilmLink(side,f);
 const votes=Object.entries(d.reviews);
 if(votes.length){
  side.append(node('h3',labels.ratings));
  const names={film:labels.reviews.F,video:labels.reviews.V,audio:labels.reviews.A,extras:labels.reviews.E};
  for(const [key,value] of votes){
   const row=node('div',null,'vote');
   row.append(node('span',names[key]),node('strong',value?value+'/10':labels.unrated));
   side.append(row);
  }
 }
 return side;
}
const roles={Director:labels.DIRECTION,Screenwriter:labels.SCREENWRITER,Writer:labels.WRITER,Producer:labels.PRODUCER,Composer:labels.COMPOSER,Cinematographer:labels.CINEMATOGRAPHER,'Director of Photography':labels.DIRECTOROFPHOTOGRAPHY,Editor:labels.FILMEDITOR};
function job(a,kind){
 if(kind==='cast')return group(a.role,+a.voice?labels.VOICE:'',+a.uncredited?labels.UNCREDITED:'')||labels.CAST;
 return a.customrole||lookup(roles,a.creditsubtype)||a.credittype;
}
function portrait(a){
 const avatar=node('span',a.actorname.trim().split(/\s+/).slice(0,2).map(s=>s[0]).join(''),'avatar');
 if(a.photo){
  const img=node('img');
  img.alt='';
  img.onload=()=>avatar.replaceChildren(img);
  img.src=a.photo;
 }
 return avatar;
}
// Only animate dismissals. Switching directly between dialogs stays synchronous.
function dismissDialog(dialog){
 if(!dialog.open || dialog.classList.contains('closing'))return;
 dialog.classList.add('closing');
 const fade=dialog.getAnimations?.().find(a=>a.transitionProperty==='opacity');
 let done=false;
 const timeout=setTimeout(finish,200);
 function finish(){
  if(done)return;
  done=true;
  clearTimeout(timeout);
  dialog.close();
  dialog.classList.remove('closing');
 }
 if(fade?.finished)fade.finished.then(finish,finish);
 else finish();
}
for(const dialog of [$('detail'),$('person'),$('zoom')]){
 dialog.addEventListener('cancel',event=>{
  event.preventDefault();
  dismissDialog(dialog);
 });
}
$('returnFilm').onclick=()=>dismissDialog($('person'));
async function filmography(a,kind){
 const current=$('detail').open?selected.id:null;
 $('returnFilm').textContent=current?'‹ '+labels.backFilm:'‹ '+labels.backStats;
 const heading=node('h2',a.actorname);
 heading.id='personName';
 const avatar=portrait(a);
 $('personHeader').replaceChildren(avatar,heading);
 const list=node('div',labels.LOADING);
 $('works').replaceChildren(list);
 $('person').showModal();
 $('person').scrollTop=0;
 try {
  const rows=kind==='director'&&!a.caid
   ?films.filter(f=>f.primedirector===a.actorname).map(f=>({id:f.id,creditsubtype:'Director'}))
   :await get('?'+new URLSearchParams({person:a.caid,kind,...a.exclusions}));
  // Update only this dialog instance, even if another person was opened meanwhile.
  if(!a.photo && rows[0]?.photo)avatar.replaceWith(portrait({...a,photo:rows[0].photo}));
  const byId=new Map(films.map(f=>[f.id,f]));
  const titles=new Map();
  for(const row of rows){
   if(!byId.has(row.id))continue;
   if(!titles.has(row.id))titles.set(row.id,new Set());
   titles.get(row.id).add(job(row,kind));
  }
  list.replaceChildren(node('h3',titleCount(titles.size)));
  for(const [id,jobs] of titles){
   const f=byId.get(id);
   list.append(workButton(f,group(f.productionyear,...jobs),current));
  }
 } catch {list.textContent=labels.worksError}
}
function people(parent,rows,kind){
 if(!rows.length)return;
 const grid=node('div',null,'people');
 parent.append(grid);
 for(const a of rows){
  const item=node('button',null,'credit');
  const text=node('span',a.actorname);
  text.append(node('small',job(a,kind)));
  item.append(portrait(a),text);
  item.setAttribute('aria-haspopup','dialog');
  item.onclick=()=>filmography(a,kind==='crew'&&a.creditsubtype==='Director'?'director':kind);
  grid.append(item);
 }
}
function language(name){return lookup(labels.languages,name)}
function lookup(map,key){
 return Object.prototype.hasOwnProperty.call(map,key)?map[key]:key;
}
// DVD Profiler markup is untrusted. Only create emphasis and line breaks.
function overview(text){
 const paragraph=node('p');
 const stack=[paragraph];
 const parts=text.replace(/&lt;(\/?(?:b|i|strong|em)|br\s*\/?)&gt;/gi,'<$1>')
                 .split(/(<\/?(?:b|i|strong|em)>|<br\s*\/?>)/i);
 for(const [index,part] of parts.entries()){
  const current=stack[stack.length-1];
  if(index%2===0){current.append(part);continue}
  const tag=part.toLowerCase();
  if(tag.startsWith('<br')){current.append(node('br'));continue}
  const name=/<\/?(?:b|strong)>/.test(tag)?'strong':'em';
  if(tag.startsWith('</')){
   if(current.localName===name)stack.pop();
  }else if(stack.length<32){
   const el=node(name);
   current.append(el);
   stack.push(el);
  }
 }
 return paragraph;
}
function companyLinks(names,current){
 const links=document.createDocumentFragment();
 for(const name of new Set(names.map(n=>n.trim()).filter(Boolean))){
  if(links.childNodes.length)links.append(', ');
  const button=node('button',name,'companyLink');
  button.setAttribute('aria-haspopup','dialog');
  button.onclick=async()=>{
   const loading=node('p',labels.LOADING);
   openGroup(name,labels.backFilm);
   $('works').replaceChildren(loading);
   try{
    const ids=await get('?'+new URLSearchParams({company:name}));
    if(!loading.isConnected||!$('person').open)return;
    const items=ids.map(id=>filmsById.get(id)).filter(Boolean);
    fillGroup(items,current);
    $('works').prepend(node('h3',titleCount(items.length)));
   }catch{loading.textContent=labels.worksError}
  };
  links.append(button);
 }
 return links.childNodes.length?links:null;
}
function flaggedRows(items){
 const rows=document.createDocumentFragment();
 for(const [text,file,title] of items){
  if(!text)continue;
  const row=node('span',null,'flagRow');
  if(file && /^(loc[0-9]+[.]gif|[a-z]{2}[.]png)$/.test(file)){
   const img=node('img');
   img.alt=title||'';
   img.title=title||text;
   img.onerror=()=>img.remove();
   img.src='gfx/'+file;
   row.append(img);
  }
  row.append(node('span',text));
  rows.append(row);
 }
 return rows.childNodes.length?rows:null;
}
function languageFlag(name){
 const code=labels.languageFlags[name];
 return code?code+'.png':null;
}
// Compare only visible owned profiles. Keep separate releases and box contents intact.
function indexEditions(rows){
 const buckets=new Map();
 const key=value=>(value||'').normalize('NFC').trim().replace(/\s+/gu,' ').replace(/[’‘]/g,"'").toLowerCase();
 for(const f of rows){
  if(!+f.ownedProfile||f.hasVisibleChildren||!/^\d{4}$/.test(f.productionyear)||+f.productionyear<1888)continue;
  const title=key(f.title),original=key(f.originaltitle),director=key(f.primedirector);
  if(!title)continue;
  const seen=new Set();
  for(const name of new Set([title,original].filter(Boolean))){
   const id=f.productionyear+'|'+name;
   if(!buckets.has(id))buckets.set(id,[]);
   const bucket=buckets.get(id);
   for(const other of bucket){
    if(seen.has(other.f.id))continue;
    if(original&&other.original&&original!==other.original)continue;
    if(director&&other.director&&director!==other.director)continue;
    // TV movies can be tagged as Television on only one release.
    if((f.isTV||other.f.isTV)&&title!==other.title)continue;
    if(f.isTV!==other.f.isTV&&(!director||director!==other.director))continue;
    seen.add(other.f.id);
    (f.otherIds??=[]).push(other.f.id);
    (other.f.otherIds??=[]).push(f.id);
   }
   bucket.push({f,title,original,director});
  }
 }
 // An incomplete profile must not bridge two conflicting identities.
 const byId=new Map(rows.map(f=>[f.id,f])),ambiguous=new Set();
 for(const f of rows){
  if(!(f.otherIds?.length>1))continue;
  for(const field of ['originaltitle','primedirector']){
   if(key(f[field]))continue;
   const known=new Set(f.otherIds.map(id=>key(byId.get(id)[field])).filter(Boolean));
   if(known.size>1)ambiguous.add(f.id);
  }
 }
 for(const f of rows){
  if(!f.otherIds)continue;
  f.otherIds=f.otherIds.filter(id=>!ambiguous.has(id));
  if(ambiguous.has(f.id)||!f.otherIds.length)delete f.otherIds;
  else f.editionCount='2+';
 }
}
function appendFormats(suffix,f){
 const formats=!f.custommediatype && labels.detailFormats?.[f.builtinmediatype];
 if(formats){
  suffix.title=f.format;
  for(const [builtinmediatype,format] of formats){
   suffix.append(formatIndicator({builtinmediatype,format},'span'));
  }
 }else suffix.append(formatIndicator(f,'span'));
}
function editionLink(f){
 const link=node('button',null,'work editionLink');
 const info=node('span',f.title);
 const parents=(f.parentIds||[]).map(id=>filmsById.get(id)?.title).filter(Boolean);
 const detail=group(f.description,f.edition,f.releaseYear,+f.collectionnumber>0?'#'+f.collectionnumber:'');
 if(detail)info.append(node('small',detail));
 if(parents.length)info.append(node('small',group(labels.parent,parents.join(', '))));
 link.append(poster(f),info);
 if(f.format){
  const formats=node('span',null,'editionFormats');
  appendFormats(formats,f);
  link.append(formats);
 }
 link.onclick=()=>openFilm(f);
 return link;
}
function sections(f,d,extra){
 $('info').firstChild.replaceWith(artwork(f,d));
 function panel(label,count){
  const box=node('details',null,'filmPanel');
  const summary=node('summary',label);
  if(count)summary.append(node('span',String(count),'panelCount'));
  box.append(summary);
  extra.append(box);
  return box;
 }
 function facts(label,rows){
  const fields=rows.filter(([,value])=>value);
  if(!fields.length)return;
  const list=node('dl');
  for(const [key,value] of fields){
   const dd=node('dd');
   dd.append(value);
   list.append(node('dt',key),dd);
  }
  panel(label).append(list);
 }
 for(const [label,ids] of [[labels.parent,d.parents],[labels.children,d.children]]){
  const related=ids.map(id=>filmsById.get(id)).filter(Boolean);
  if(related.length)extra.append(node('h3',label));
  for(const title of related){
   const link=node('button',title.title+'  ›','related');
   link.onclick=()=>openFilm(title);
   extra.append(link);
  }
 }
 const directors=new Map();
 for(const a of d.crew){
  if(a.creditsubtype==='Director'&&a.actorname&&!directors.has(a.caid))directors.set(a.caid,a);
 }
 if(!directors.size&&f.primedirector)directors.set(null,{actorname:f.primedirector});
 if(directors.size){
  const line=node('p',labels.DIRECTION+' · ','filmDirection');
  for(const a of directors.values()){
   if(line.childElementCount)line.append(', ');
   const button=node('button',a.actorname,'companyLink');
   button.setAttribute('aria-haspopup','dialog');
   button.onclick=()=>filmography(a,'director');
   line.append(button);
  }
  extra.append(line);
 }
 if(d.overview)extra.append(node('h3',labels.OVERVIEW),overview(d.overview));
 facts(labels.edition,[
  [labels.ORIGINALTITLE,f.originaltitle!==f.title?f.originaltitle:''],
  [labels.GENRES,f.genres.join(', ')],
  [labels.COUNTRYOFORIGIN,flaggedRows((f.countries.length?f.countries:[d.countryoforigin]).map(name=>[name,labels.countryFlags[name]]))],
  [labels.STUDIOS,companyLinks(d.studios,f.id)],
  [labels.MEDIACOMPANIES,companyLinks(d.distributors,f.id)],
  [labels.LOCALE,flaggedRows([[f.edition,'loc'+(parseInt(f.id.split('.')[1],10)||0)+'.gif']])],
  [labels.RELEASEDATE,d.released],
  [labels.RATINGS,f.classification||d.rating],
  [labels.REGIONSONDVD,d.regions.join(', ')],
  ['UPC / EAN',d.upc],
  [labels.PURCHASEPLACE,f.supplier==='Unknown'?'':f.supplier],
  [labels.PURCHASEDATE,d.bought],
  [labels.PURCHASEPRICE,d.purchaseprice],
  [labels.SRP,d.listprice],
  [labels.TAGS,d.tags?.join('\n')],
  [labels.NUMBER,+f.collectionnumber>0?f.collectionnumber:'']
 ]);
 if(f.otherIds?.length){
  const editions=panel(labels.otherEditions,f.otherIds.length);
  for(const id of f.otherIds)editions.append(editionLink(filmsById.get(id)));
 }
 const discs=d.discs.map(a=>{
  const side=k=>group(a['discdescside'+k],+a['duallayeredside'+k]?labels.DUALLAYERED:'');
  const both=+a.dualsided||a.discdescsideb;
  const storage=group(a.location?.trim() && labels.LOCATION+' '+a.location.trim(),
   a.slot?.trim() && labels.SLOT+' '+a.slot.trim());
  const description=group(labels.disc+' '+a.discno,both?'A — '+side('a'):side('a'),both?'B — '+side('b'):'');
  return storage?description+'\n'+storage:description;
 }).join('\n');
 facts(labels.technical,[
  [labels.reviews.V,group(d.formatvideostandard,d.formataspectratio?d.formataspectratio+':1':'',...d.video)],
  [labels.reviews.A,flaggedRows(d.audio.map(a=>[group(language(a.audiocontent),a.audioformat,a.audiochannels),languageFlag(a.audiocontent)]))],
  [labels.SUBTITLES,flaggedRows(d.subtitles.map(name=>[language(name),languageFlag(name)]))],
  [labels.EXTRAS,d.features.join('  ·  ')],
  [labels.DISCS,discs]
 ]);
 const links=panel(labels.MYLINKS);
 const hosts=new Set();
 function addLink(name,href){
  let url;
  try{url=new URL(href)}catch{return}
  if(!['http:','https:'].includes(url.protocol)||url.username||url.password)return;
  hosts.add(url.hostname);
  const a=node('a',name||url.hostname,'filmUrl');
  a.href=url.href;
  a.target='_blank';
  a.rel='noopener noreferrer';
  links.append(a);
 }
 // Invelos expects the full profile ID, including any locality suffix.
 const profile=encodeURIComponent(f.id);
 addLink(labels.CONTRIBUTORS,'https://www.invelos.com/dvdpro/userinfo/ProfileContributors.aspx?UPC='+profile);
 addLink(labels.PROFILELINKS,'https://www.invelos.com/ProfileLinks.aspx?UPC='+profile);
 for(const link of d.links||[])addLink(link.name,link.url);
 const hasDomain=domain=>[...hosts].some(h=>h===domain||h.endsWith('.'+domain));
 if(!hasDomain('imdb.com')){
  const ids=new Set();
  for(const match of (d.notes||'').matchAll(/<\s*imdb(?:\s+number\s*=\s*["']?|\s*=\s*|\s*>\s*)(?:tt)?(\d{5,10})["']?\s*(?:<\/imdb|\/)?\s*>/gi))ids.add(match[1]);
  if(ids.size)for(const id of ids)addLink('IMDb · tt'+id,'https://www.imdb.com/title/tt'+id+'/');
  else addLink('IMDb','https://www.imdb.com/find/?s=tt&q='+encodeURIComponent(f.originaltitle||f.title));
 }
 if(!hasDomain('wikipedia.org'))addLink('Wikipedia','https://'+locale+'.wikipedia.org/w/index.php?search='+encodeURIComponent(f.title));
 if(d.notes?.trim())panel(labels.NOTES).append(node('p',d.notes));
 if(d.eastereggs?.trim())panel(labels.EASTEREGGS).append(overview(d.eastereggs));
 for(const [label,rows,kind] of [[labels.CAST,d.cast,'cast'],[labels.CREDITS,d.crew,'crew']]){
  if(rows.length)people(panel(label,rows.length),rows,kind);
 }
}
// Keep the original DOM so expanded sections and loaded lists survive a return.
const filmTrail=[];
const filmBack=node('button',null,'filmBack');
filmBack.hidden=true;
$('detail').prepend(filmBack);
function updateFilmBack(){
 const last=filmTrail.at(-1);
 filmBack.hidden=!last;
 filmBack.textContent=last?'‹ '+(last.list?.name||last.film.title):'';
}
filmBack.onclick=()=>{
 const previous=filmTrail.pop();
 if(!previous)return;
 const {film,list}=previous;
 updateFilmBack();
 if(film){
  selected=film;
  if(new URLSearchParams(location.search).has('profile'))
   history.replaceState(history.state,'',filmLink(film));
  $('info').replaceChildren(...previous.content);
  (previous.focus||$('close')).focus({preventScroll:true});
  $('info').scrollTop=previous.top;
 }else $('detail').close();
 if(list){
  $('returnFilm').textContent=list.back;
  $('personHeader').replaceChildren(...list.header);
  $('works').replaceChildren(...list.works);
  $('person').showModal();
  list.button.focus({preventScroll:true});
  $('person').scrollTop=list.top;
 }
};
async function openFilm(f,list=null) {
 const detail=$('detail');
 if(!detail.open)filmTrail.length=0;
 if(detail.open||list){
  filmTrail.push({film:detail.open?selected:null,list,top:$('info').scrollTop,
   focus:$('info').querySelector(':focus'),content:detail.open?[...$('info').childNodes]:[]});
  if(filmTrail.length>12)filmTrail.shift();
 }
 updateFilmBack();
 selected=f;
 if(new URLSearchParams(location.search).has('profile'))
  history.replaceState(history.state,'',filmLink(f));
 const content=node('div',null,'description');
 const title=node('h2',f.title); title.id='name';
 const meta=node('p',group(f.productionyear,f.primegenre,duration(f.runningtime)),'meta');
 if(f.format){
  const suffix=node('span',null,'formatSuffix');
  if(meta.textContent)suffix.append(' · ');
  appendFormats(suffix,f);
  meta.append(suffix);
 }
 content.append(title,meta);
 if(f.description)content.append(node('p',f.description,'editionName'));
 const extra=node('div',labels.LOADING);
 content.append(extra);
 $('info').replaceChildren(poster(f,f.fullCover||f.cover),content);
 if(!$('detail').open) $('detail').showModal();
 $('close').focus();
 $('info').scrollTop=0;
 try {
  const d=await get('?film='+encodeURIComponent(f.id));
  if(selected!==f) return;
  extra.replaceChildren();
  sections(f,d,extra);
 } catch {extra.textContent=labels.detailError}
}
$('detail').addEventListener('close',()=>{
 if(!$('detail').open){filmTrail.length=0;updateFilmBack()}
 const url=new URL(location.href);
 if(!$('detail').open && url.searchParams.has('profile')){
  url.searchParams.delete('profile');
  history.replaceState(history.state,'',url);
 }
});
$('close').onclick=()=>dismissDialog($('detail'));
$('detail').onclick=e=>{if(e.target===$('detail')) dismissDialog(e.target)};
function workButton(f,description,current=null){
 const button=node('button',null,'work');
 const label=node('span',f.title);
 label.append(node('small',description));
 button.append(poster(f),label);
 if(f.id===current)button.setAttribute('aria-current','true');
 button.onclick=()=>{
  const list=$('person').open?{
   name:$('personName').textContent,back:$('returnFilm').textContent,button,
   header:[...$('personHeader').childNodes],works:[...$('works').childNodes],top:$('person').scrollTop
  }:null;
  if(list)$('person').close();
  if(f.id!==current)openFilm(f,list);
 };
 return button;
}
function section(stats){
 if(stats&&!$('catalog').hidden)catalogueY=scrollY;
 $('summary').hidden=!stats;
 $('catalog').hidden=stats;
 for(const id of ['library','stats']) $(id).setAttribute('aria-current',id===(stats?'stats':'library')?'page':'false');
}
$('library').onclick=()=>section(false);
let catalogueReady=false,rankingsLoaded=false;
$('stats').onclick=()=>{
 section(true);
 if(catalogueReady)summary();
};
const share=new Intl.NumberFormat(locale,{style:'percent',maximumFractionDigits:1});
function statRow(panel,label,count,open,color,base=films.length,flag){
 const button=node('button',null,'statRow');
 const line=node('span',null,'line');
 if(flag){
  const img=node('img');
  img.alt='';
  const country=flag.endsWith('.gif');
  img.width=country?26:14;
  img.height=14;
  img.onerror=()=>img.remove();
  img.src='gfx/'+flag;
  line.append(img);
 }
 if(color){
  const dot=node('span',null,'formatDot');
  dot.style.background=color;
  line.append(dot);
 }
 line.append(node('span',label),node('strong',count.toLocaleString(locale)+' · '+share.format(count/base)));
 const bar=node('progress');
 bar.max=base;
 bar.value=count;
 bar.setAttribute('aria-hidden','true');
 button.append(line);
 if(!color)button.append(bar);
 button.setAttribute('aria-haspopup','dialog');
 button.onclick=open;
 panel.append(button);
}
function showGroup(label,items){
 openGroup(label,labels.backStats);
 fillGroup(items);
}
function openGroup(label,back){
 $('returnFilm').textContent='‹ '+back;
 const heading=node('h2',label);
 heading.id='personName';
 $('personHeader').replaceChildren(heading);
 $('person').showModal();
 $('person').scrollTop=0;
}
function fillGroup(items,current=null){
 const more=node('button',labels.more,'related');
 let offset=0;
 $('works').replaceChildren(more);
 more.onclick=()=>{
  for(const f of items.slice(offset,offset+48)){
   more.before(workButton(f,group(f.productionyear,f.format),current));
  }
  offset+=48;
  more.hidden=offset>=items.length;
 };
 more.click();
}
function rankingRows(panel,entries,kind,limit,exclusions={}){
 panel.replaceChildren();
 if(!entries.length){
  panel.textContent=labels.noCredits;
  return;
 }
 const names=new Map(),seen=new Map();
 for(const a of entries)names.set(a.actorname,(names.get(a.actorname)||0)+1);
 for(const a of entries.slice(0,limit)){
  const name=a.actorname||labels.UNKNOWN;
  const index=(seen.get(a.actorname)||0)+1;
  seen.set(a.actorname,index);
  const label=names.get(a.actorname)>1?name+' ('+index+')':name;
  statRow(panel,label,Number(a.titles),()=>filmography({...a,actorname:label,exclusions},kind));
 }
}
function companyRows(list,companies,limit){
 list.replaceChildren();
 const sorted=[...companies].sort(([a,x],[b,y])=>y.size-x.size||a.localeCompare(b,locale));
 for(const [name,items] of sorted.slice(0,limit)){
  statRow(list,name,items.size,()=>showGroup(name,[...items].sort((a,b)=>a.title.localeCompare(b.title,locale))));
 }
 if(!sorted.length)list.textContent=labels.noTitles;
}
async function peopleStats(root,exclusions={},top=10){
 root.replaceChildren();
 const loading=node('p',labels.LOADING);
 root.append(loading);
 try{
  const data=await get('?'+new URLSearchParams({rankings:'people',...exclusions}));
  const companies={studios:new Map(),distributors:new Map()};
  for(const row of data.companies||[]){
   const map=+row.distributor?companies.distributors:companies.studios;
   const f=filmsById.get(row.id);
   if(!f)continue;
   if(!map.has(row.name))map.set(row.name,new Set());
   map.get(row.name).add(f);
  }
  const filters=node('div',null,'switch statsSwitch');
  for(const [key,title] of [['noTV',labels.noTV],['noVoice',labels.noVoice]]){
   const filter=node('button',title);
   filter.setAttribute('aria-pressed',String(!!exclusions[key]));
   filter.onclick=()=>{
    const next={...exclusions};
    if(next[key])delete next[key];else next[key]='1';
    peopleStats(root,next,top);
   };
   filters.append(filter);
  }
  const controls=node('div',null,'switch statsSwitch topCounts');
  const panels=node('div',null,'panels peoplePanels');
  const categories={cast:labels.ACTORS,director:labels.DIRECTORS,writer:labels.writers,
   producer:labels.producers,composer:labels.composers,camera:labels.cinematographers,
   studios:labels.STUDIOS,distributors:labels.MEDIACOMPANIES};
  const lists=new Map();
  for(const [kind,label] of Object.entries(categories)){
   const panel=node('article');
   const list=node('div');
   panel.append(node('h2',label),list);
   panels.append(panel);
   lists.set(kind,list);
  }
  for(const limit of [10,25,50,100]){
   const button=node('button','Top '+limit);
   button.onclick=()=>{
    for(const option of controls.children)option.setAttribute('aria-pressed',String(option===button));
    for(const [kind,list] of lists){
     top=limit;
     if(companies[kind])companyRows(list,companies[kind],limit);
     else rankingRows(list,data[kind],kind,limit,exclusions);
     list.scrollTop=0;
    }
   };
   controls.append(button);
  }
  controls.children[[10,25,50,100].indexOf(top)].click();
  root.replaceChildren(node('p',labels.chartsNote,'meta'),filters,controls,panels);
 }catch{
  const retry=node('button',labels.rankingError,'statRow');
  retry.onclick=()=>{retry.remove();peopleStats(root,exclusions,top)};
  root.replaceChildren(retry);
 }
}
async function loadRankings(){
 rankingsLoaded=true;
 try{
  const data=await get('?rankings');
  for(const kind of ['cast','director']){
   rankingRows($(kind+'Ranking'),data[kind],kind,10);
  }
 }catch{
  rankingsLoaded=false;
  for(const kind of ['cast','director']){
   $(kind+'Ranking').textContent=labels.rankingError;
  }
 }
}
function profileChart(panels,label,items,keys,order,flags){
 const panel=node('article');
 panel.append(node('h2',label));
 panels.append(panel);
 const groups=new Map();
 for(const f of items){
  const unique=new Set(keys(f).filter(Boolean));
  if(!unique.size)unique.add(labels.UNKNOWN);
  for(const key of unique){
   if(!groups.has(key))groups.set(key,[]);
   groups.get(key).push(f);
  }
 }
 const sorted=[...groups].sort(order||((a,b)=>b[1].length-a[1].length||a[0].localeCompare(b[0],locale)));
 for(const [key,rows] of sorted){
  statRow(panel,key,rows.length,()=>showGroup(group(label,key),rows),null,items.length,flags?.get(key));
 }
 if(!items.length)panel.append(node('p',labels.noTitles,'meta'));
}
async function technicalStats(root){
 root.replaceChildren(node('p',labels.LOADING));
 try{
  const specs=new Map(Object.entries(await get('?technical')));
  const spec=f=>specs.get(String(f.id))||{};
  const panels=node('div',null,'panels cinemaPanels technicalPanels');
  const flags=new Map();
  function languages(values){
   return values.map(value=>{
    const name=language(value);
    const code=labels.languageFlags[value];
    if(/^[a-z]{2}$/.test(code))flags.set(name,code+'.png');
    return name;
   });
  }
  profileChart(panels,labels.FORMATS,films,f=>[f.format]);
  profileChart(panels,labels.MEDIALANGUAGES,films,f=>languages(f.audio),null,flags);
  profileChart(panels,labels.SUBTITLES,films,f=>languages(f.subtitles),null,flags);
  profileChart(panels,labels.AUDIOFORMAT,films,f=>spec(f).codecs||[]);
  profileChart(panels,labels.channels,films,f=>spec(f).channels||[]);
  profileChart(panels,labels.REGIONSONDVD,films,f=>spec(f).regions||[]);
  profileChart(panels,labels.videoStandard,films,f=>[spec(f).video]);
  profileChart(panels,labels.ASPECTRATIO,films,f=>{
   const ratio=spec(f).aspect?.trim();
   if(!ratio||Number(ratio)===0)return [];
   return [ratio.includes(':')?ratio:ratio+':1'];
  });
  profileChart(panels,labels.colorMode,films,f=>spec(f).colors||[]);
  profileChart(panels,labels.DISCS,films,f=>[spec(f).discs],
   ([a],[b])=>(+a||Infinity)-(+b||Infinity));
  root.replaceChildren(node('p',labels.technicalNote,'meta'),panels);
 }catch{
  const retry=node('button',group(labels.technical,labels.retryTechnical),'statRow');
  retry.onclick=()=>technicalStats(root);
  root.replaceChildren(retry);
 }
}
function cinemaStats(root,timed){
 const records=node('div',null,'cinemaRecords');
 const year=f=>/^\d{4}$/.test(f.productionyear)&&+f.productionyear>0?+f.productionyear:0;
 const dated=films.filter(year);
 function record(label,items,value,compare,format){
  const button=node('button');
  button.append(node('span',label));
  if(items.length){
   const best=items.reduce((n,f)=>compare(n,value(f)),value(items[0]));
   const matches=items.filter(f=>value(f)===best);
   button.append(node('strong',format(best)),node('small',matches.length===1?matches[0].title:titleCount(matches.length)));
   button.setAttribute('aria-haspopup','dialog');
   button.onclick=()=>showGroup(group(label,format(best)),matches);
  }else{
   button.disabled=true;
   button.append(node('strong','—'));
  }
  records.append(button);
 }
 record(labels.oldest,dated,year,Math.min,String);
 record(labels.newest,dated,year,Math.max,String);
 record(labels.SHORTEST,timed,f=>+f.runningtime,Math.min,duration);
 record(labels.LONGEST,timed,f=>+f.runningtime,Math.max,duration);
 const panels=node('div',null,'panels cinemaPanels');
 const ranges=[60,90,120,150,180];
 const bands=['< 60','60–89','90–119','120–149','150–179','≥ 180'].map(s=>s+' min');
 profileChart(panels,labels.RUNTIME,timed,f=>[bands[ranges.filter(limit=>+f.runningtime>=limit).length]],
  ([a],[b])=>bands.indexOf(a)-bands.indexOf(b));
 profileChart(panels,labels.COUNTRYOFORIGIN,films,f=>f.countries||[],null,new Map(Object.entries(labels.countryFlags||{})));
 profileChart(panels,labels.GENRES,films,f=>f.genres);
 profileChart(panels,labels.years,films,f=>[year(f)],([a],[b])=>(+b||0)-(+a||0));
 const lengths=node('div',null,'panels');
 const exclude=node('button',labels.noTV,'related');
 function drawLengths(noTV){
  exclude.setAttribute('aria-pressed',String(noTV));
  lengths.replaceChildren();
  const subset=timed.filter(f=>!noTV||!f.isTV);
  for(const [label,order] of [[labels.LONGEST,-1],[labels.SHORTEST,1]]){
   const panel=node('article');
   panel.append(node('h2',label+' · Top 10'));
   for(const f of [...subset].sort((a,b)=>order*(a.runningtime-b.runningtime)).slice(0,10))
    panel.append(workButton(f,duration(f.runningtime)));
   if(!subset.length)panel.append(node('p',labels.noTitles));
   lengths.append(panel);
  }
 }
 exclude.onclick=()=>drawLengths(exclude.getAttribute('aria-pressed')!=='true');
 drawLengths(false);
 root.append(records,node('p',labels.cinemaNote,'meta'),panels,exclude,lengths);
}
async function purchaseStats(root){
 root.replaceChildren(node('p',labels.LOADING));
 try{
  const data=await get('?costs');
  const panels=node('div',null,'panels costPanels');
  const amount=new Intl.NumberFormat(locale,{minimumFractionDigits:2,maximumFractionDigits:3});
  for(const key of ['paid','list']){
   for(const row of data[key]||[]){
    const panel=node('article');
    const currency=row.currency||labels.UNKNOWN;
    const money=value=>amount.format(value)+' '+currency;
    panel.append(node('h2',key==='paid'?labels.spent:labels.listTotal),
     node('strong',money(row.total)),
     node('p',group(labels.profilesTotal+' '+row.profiles,labels.meanPrice+' '+money(row.average)),'meta'));
    if(row.top?.length){
     panel.append(node('h3',labels.highest));
     for(const entry of row.top){
      const f=filmsById.get(entry.id);
      if(f)panel.append(workButton(f,money(entry.paid)));
     }
    }
    panels.append(panel);
   }
  }
  root.replaceChildren(node('p',labels.costNote,'meta'),panels);
  if(!panels.childElementCount)root.append(node('p',labels.noTitles));
 }catch{
  const retry=node('button',labels.retryTechnical,'related');
  retry.onclick=()=>purchaseStats(root);
  root.replaceChildren(node('p',labels.detailError),retry);
 }
}
function summary(){
 const timed=films.filter(f=>!f.hasVisibleChildren && +f.runningtime>0);
 const total=timed.reduce((n,f)=>n+Number(f.runningtime),0);
 const root=$('summary');
 // Keep the selected statistics tab and retry failed rankings on return.
 if(root.firstElementChild){
  if(films.length&&!rankingsLoaded)loadRankings();
  return;
 }
 root.replaceChildren(node('h1',labels.stats));
 if(!films.length){
  root.append(node('p',labels.noTitles,'meta'));
  return;
 }
 const controls=node('div',null,'switch statsSwitch');
 const overview=node('div'),cinema=node('div'),rankings=node('div'),technical=node('div');
 technical.hidden=true;
 rankings.hidden=true;
 cinema.hidden=true;
 const costs=node('div');
 costs.hidden=true;
 const tabs=[[labels.statsOverview,overview,'stats'],[labels.cinema,cinema,'filmStrip'],
  [labels.peopleStats,rankings,'portraits'],[labels.technical,technical,'filter']];
 if(labels.canSeeCosts)tabs.push([labels.purchases,costs,'purchases']);
 for(const [label,pane,symbol] of tabs){
  const button=node('button',label),mark=node('i');
  mark.dataset.i=symbol;
  mark.innerHTML=icon(symbol);
  button.prepend(mark);
  button.setAttribute('aria-pressed',String(!pane.hidden));
  button.onclick=()=>{
   if(pane===cinema&&!cinema.childElementCount)cinemaStats(cinema,timed);
   if(pane===rankings&&!rankings.childElementCount)peopleStats(rankings);
   if(pane===technical&&!technical.childElementCount)technicalStats(technical);
   if(pane===costs&&!costs.childElementCount)purchaseStats(costs);
   costs.hidden=pane!==costs;
   technical.hidden=pane!==technical;
   rankings.hidden=pane!==rankings;
   overview.hidden=pane!==overview;
   cinema.hidden=pane!==cinema;
   for(const tab of controls.children)tab.setAttribute('aria-pressed',String(tab===button));
  };
  controls.append(button);
 }
 root.append(controls,overview,cinema,rankings,technical,costs);
 const metrics=node('div',null,'metrics');
 const counted=films.reduce((sum,f)=>sum+Number(f.countas??1),0);
 const sets=films.filter(f=>f.hasVisibleChildren).length;
 for(const [label,value] of [
  [labels.countedTitles,counted.toLocaleString(locale)],
  [labels.catalogueCards,(films.length-contained.size).toLocaleString(locale)],
  [labels.setsTotal,sets.toLocaleString(locale)],
  [labels.profilesTotal,films.length.toLocaleString(locale)],
  [labels.TOTRUNTIME,duration(total)||'—'],[labels.average,timed.length?duration(Math.round(total/timed.length)):'—']]){
  const metric=node('div');
  metric.append(node('span',label),node('strong',value));
  metrics.append(metric);
 }
 overview.append(metrics,node('p',labels.durationNote+' '+labels.chartsNote,'meta'));
 const panels=node('div',null,'panels');
 for(const [label,key] of [[labels.FORMATS,'format'],[labels.decades,'decade'],[labels.genres,'primegenre'],[labels.ACTORS+' · Top 10','cast'],[labels.DIRECTORS+' · Top 10','director'],[labels.years,'productionyear']]){
  const panel=node('article');
  panel.append(node('h2',label));
  panels.append(panel);
  if(key==='cast'||key==='director'){
   const body=node('div',labels.LOADING);
   body.id=key+'Ranking';
   panel.append(body);
   continue;
  }
  const groups=new Map();
  for(const f of films){
   const year=Number(f.productionyear);
   const value=key==='decade'?Math.floor(year/10)*10:key==='productionyear'?year:f[key];
   const k=String(value||labels.UNKNOWN);
   if(!groups.has(k))groups.set(k,[]);
   groups.get(k).push(f);
  }
  const chronological=key==='decade'||key==='productionyear';
  const entries=[...groups].sort(([a,x],[b,y])=>chronological?(+b||0)-(+a||0):y.length-x.length);
  const palette=['var(--accent)','#358886','#d6a443','#7371af','#67984e','#bb6389','#5385be','#96735b'];
  const stops=[];
  let offset=0;
  for(const [k,items] of entries){
   let color;
   if(key==='format'){
    color=palette[stops.length%palette.length];
    const start=offset;
    offset+=items.length;
    stops.push(color+' '+start*100/films.length+'% '+offset*100/films.length+'%');
   }
   const name=key==='decade' && +k?k+'–'+(+k+9):k;
   statRow(panel,name,items.length,()=>showGroup(name,items),color);
  }
  if(stops.length){
   const ring=node('div',null,'formatRing');
   ring.style.background='conic-gradient('+stops.join(',')+')';
   ring.setAttribute('aria-hidden','true');
   ring.append(node('span',films.length.toLocaleString(locale)));
   panel.querySelector('h2').after(ring);
  }
 }
 overview.append(panels);
 if(!root.hidden)loadRankings();
}
const filmsById=new Map(),contained=new Set();
function catalogueRows(data){
 // Older servers return an array of complete objects.
 if(Array.isArray(data))return data;
 const {fields,rows}=data;
 for(let i=0;i<rows.length;i++){
  const [layout,values]=rows[i],keys=fields[layout],film={};
  for(let j=0;j<keys.length;j++)film[keys[j]]=values[j];
  rows[i]=film;
 }
 return rows;
}
get('?catalogo=compact1').then(data=>{
 films=catalogueRows(data);
 const children=new Map();
 for(const f of films){
  filmsById.set(f.id,f);
  for(const id of f.parentIds||[]){
   if(!children.has(id))children.set(id,[]);
   children.get(id).push(f.id);
  }
 }
 // Only collapse titles reachable from a visible root. Cyclic orphan sets stay accessible.
 const queue=films.filter(f=>!f.parentIds?.length).map(f=>f.id);
 for(const id of queue){
  for(const child of children.get(id)||[]){
   if(contained.has(child))continue;
   contained.add(child);
   queue.push(child);
  }
 }
 for(const f of films){
  f.initial=titleInitial(f);
  f.titles=[f.title,f.originaltitle].filter(Boolean).map(fold);
  f.releaseYear=f.released?.slice(0,4);
  f.purchaseYear=f.purchasedate?.slice(0,4);
  f.editionSearch=fold(f.description);
  f.directorSearch=fold(f.primedirector);
  f.search=group(...f.titles,f.directorSearch);
  // Match individual discs in combo editions as well as the exact format.
  f.media=f.custommediatype?[f.custommediatype]:(f.format||'').split(' + ');
  f.isTV=[f.primegenre,...(f.genres||[])].some(g=>g?.toLowerCase()==='television');
  const genres=[f.primegenre,...(f.genres||[])].filter(Boolean).map(g=>lookup(labels.genreNames,g).trim());
  f.genres=[...new Set(genres.filter(Boolean))];
  f.primegenre=lookup(labels.genreNames,f.primegenre);
  f.audio=f.audio||[];
  f.subtitles=f.subtitles||[];
 }
 indexEditions(films);
 $('editionCountLabel').hidden=!films.some(f=>f.otherIds);
 for(const [id,key] of Object.entries(types)){
  const display=id==='audio'||id==='subtitles'?language:v=>v;
  const values=[...new Set(films.flatMap(f=>f[key]).filter(Boolean))].sort((a,b)=>display(a).localeCompare(display(b),locale));
  if(id==='year'||id.endsWith('Year'))values.reverse();
  $(id).add(new Option(labels.ALL,''));
  values.forEach(v=>$(id).add(new Option(display(v),v)));
 }
 restoreCatalogue();
 catalogueReady=true;
 if(!$('summary').hidden)summary();
 const requested=new URLSearchParams(location.search).get('profile');
 if(requested!==null){
  const film=filmsById.get(requested);
  if(film)openFilm(film);
  else $('error').textContent=labels.detailError;
 }

}).catch(()=>{$('error').textContent=labels.loadError});
