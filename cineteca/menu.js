'use strict';
(()=>{
 const menu=$('menu'),home=$('menuHome'),page=$('menuPage'),back=$('menuBack');
 let previous,homeScroll=0,busy=false;
 function reset(){
  page.replaceChildren();
  page.hidden=back.hidden=true;
  home.hidden=false;
  $('menuTitle').textContent=labels.MENU;
  menu.scrollTop=0;
 }
 $('admin').onclick=()=>{reset();menu.showModal()};
 $('menuClose').onclick=()=>dismissDialog(menu);
 menu.oncancel=e=>{
  e.preventDefault();
  if(!busy)dismissDialog(menu);
 };
 menu.onclose=reset;
 back.onclick=()=>{
  reset();
  menu.scrollTop=homeScroll;
  previous.focus({preventScroll:true});
  const rect=previous.getBoundingClientRect();
  if(rect.top<back.parentElement.getBoundingClientRect().bottom || rect.bottom>menu.getBoundingClientRect().bottom)
   previous.scrollIntoView({block:'center'});
 };
 function action(text,fn){
  const button=node('button',text);
  button.onclick=fn;
  return button;
 }
 function choice(root,title,pairs,current,change){
  const label=node('label',title),select=node('select');
  for(const [value,name] of pairs)select.add(new Option(name,value,false,value===current));
  select.onchange=()=>change(select.value);
  label.append(select);
  root.append(label);
  return select;
 }
 function categoryLegend(title,symbol){
  const legend=node('legend',title),badge=node('i');
  badge.dataset.i=symbol;
  badge.innerHTML=icon(symbol);
  legend.prepend(badge);
  return legend;
 }
 function preferences(root){
  const colors={
   en:['Accent colour','Sky blue','Teal','Violet','Classic red'],
   it:['Colore del tema','Azzurro','Verde petrolio','Viola','Rosso classico'],
   fr:['Couleur du thème','Bleu ciel','Bleu canard','Violet','Rouge classique'],
   de:['Akzentfarbe','Himmelblau','Petrol','Violett','Klassisches Rot'],
   nl:['Accentkleur','Hemelsblauw','Petrol','Violet','Klassiek rood'],
   sv:['Accentfärg','Himmelsblå','Blågrön','Violett','Klassisk röd'],
   no:['Aksentfarge','Himmelblå','Blågrønn','Fiolett','Klassisk rød'],
   da:['Accentfarve','Himmelblå','Blågrøn','Violet','Klassisk rød'],
   fi:['Korostusväri','Taivaansininen','Sinivihreä','Violetti','Klassinen punainen'],
   ru:['Цвет темы','Голубой','Бирюзовый','Фиолетовый','Классический красный']
  };
  const [title,...names]=colors[locale.split('-')[0]]||colors.en;
  const html=document.documentElement;
  function group(name,symbol){
   const box=node('fieldset',null,'prefGroup');
   box.append(categoryLegend(name,symbol));
   root.append(box);
   return box;
  }
  const appearance=group(title,'sun'),samples=node('div',null,'swatches');
  appearance.append(samples);
  palettes.forEach((value,i)=>{
   const label=node('label',names[i]),radio=node('input');
   Object.assign(radio,{type:'radio',name:'palette',value,checked:html.dataset.palette===value});
   radio.onchange=()=>{
    html.dataset.palette=value;
    setting('palette',value);
   };
   label.prepend(radio);
   samples.append(label);
  });
  const sections={
   en:['Display','Sorting'],it:['Visualizzazione','Ordinamento'],de:['Anzeige','Sortierung'],
   fr:['Affichage','Tri'],nl:['Weergave','Sortering'],no:['Visning','Sortering'],
   sv:['Visning','Sortering'],da:['Visning','Sortering'],fi:['Näkymä','Lajittelu'],ru:['Вид','Сортировка']
  };
  const [display,sorting]=sections[locale.split('-')[0]]||sections.en;
  const catalogue=group(display,'grid');
  choice(catalogue,labels.library,[['grid',labels.grid],['list',labels.list],['table',labels.table]],layout,v=>$(v).click());
  choice(catalogue,labels.COVERS,[labels.small,labels.medium,labels.large].map((name,i)=>[String(i),name]),String(coverSize),v=>{
   coverSize=Number(v);
   setting('size',v);
   render();
  });
  const formatLabel=node('label',labels.MEDIATYPE+' (DVD, Blu-ray, 4K UHD)','formatToggle');
  const formatBox=node('input');
  formatBox.type='checkbox';
  formatBox.id='showFormat';
  formatBox.checked=showFormat;
  formatBox.onchange=()=>{
   showFormat=formatBox.checked;
   setting('showFormat',showFormat?'1':'0');
   render();
  };
  formatLabel.prepend(formatBox);
  const resumeLabel=node('label',labels.resumeCatalogue||'Resume where you left off','formatToggle');
  const resumeBox=node('input');
  Object.assign(resumeBox,{id:'resumeCatalogue',type:'checkbox',checked:resumeData()!==null});
  resumeBox.onchange=()=>{resumeBox.checked=toggleResume(resumeBox.checked)};
  resumeLabel.prepend(resumeBox);
  const alphaLabel=node('label',labels.alphabet||'A–Z','formatToggle');
  const alphaBox=node('input');
  Object.assign(alphaBox,{id:'showAlphabet',type:'checkbox',checked:!alphabet.hidden});
  alphaBox.onchange=()=>{
   alphabet.hidden=!alphaBox.checked;
   setting('alphabet',alphaBox.checked?'1':'0');
   initial='';
   render();
  };
  alphaLabel.prepend(alphaBox);
  catalogue.append(formatLabel,alphaLabel,resumeLabel);
  const orderBox=group(sorting,'sort');
  choice(orderBox,labels.sort,[...$('sort').options].map(o=>[o.value,o.text]),$('sort').value,v=>{
   $('sort').value=v;
   setting('sort',v);
   updateSecondary();
   render();
  });
  const second=choice(orderBox,labels.thenSort,[],'',v=>{setting('thenSort',v);render()});
  function updateSecondary(){
   const key=$('sort').value.split('-')[0];
   second.parentNode.hidden=key==='title';
   second.replaceChildren(new Option('—',''));
   for(const option of $('sort').options){
    if(!['title',key].includes(option.value.split('-')[0]))second.add(new Option(option.text,option.value));
   }
   second.value=secondarySort();
  }
  updateSecondary();
  // One box with a tab per view keeps the preferences short.
  const fieldBox=node('fieldset',null,'fieldTabs'),fieldSwitch=node('div',null,'switch statsSwitch');
  fieldBox.append(categoryLegend(labels.shownFields,'table'),fieldSwitch);
  root.append(fieldBox);
  const fieldPanes=[];
  function fieldChoice(title,chosen,storage,view,options=labels.listFields){
   const fields=node('div',null,'listFields');
   const tab=node('button',title);
   tab.type='button';
   fieldPanes.push([tab,fields,view]);
   tab.onclick=()=>{for(const [t,pane] of fieldPanes){t.setAttribute('aria-pressed',String(t===tab));pane.hidden=t!==tab}};
   fieldSwitch.append(tab);
   for(const [key,name] of Object.entries(options)){
    const label=node('label',labels[name]),box=node('input');
    box.type='checkbox';
    box.value=key;
    box.checked=chosen.has(key);
    box.onchange=()=>{
     if(box.checked)chosen.add(key);
     else chosen.delete(key);
     setting(storage,[...chosen].join(','));
     if(layout===view)render();
    };
    label.prepend(box);
    fields.append(label);
   }
   fieldBox.append(fields);
  }
  fieldChoice(labels.list,listFields,'listFields','list');
  fieldChoice(labels.table,tableFields,'tableFields','table',labels.tableFields);
  // Open the tab of the view in use, the list otherwise.
  (fieldPanes.find(([,,view])=>view===layout)??fieldPanes[0])[0].click();
  const toggle=action($('theme').title,()=>{$('theme').click();toggle.textContent=$('theme').title});
  appearance.append(toggle);
 }
 function languages(root){
  const names={en:'English',fr:'Français',de:'Deutsch',no:'Norsk',sv:'Svenska',dk:'Dansk',fi:'Suomi',nl:'Nederlands',it:'Italiano',ru:'Русский'};
  root.className='languageGrid';
  for(const [key,name] of Object.entries(names)){
   const button=action(name,()=>{
    document.cookie='locale='+key+'; Max-Age=315360000; SameSite=Lax';
    location.reload();
   });
   const flag=node('span',null,'flag flag-'+key);
   flag.setAttribute('aria-hidden','true');
   button.prepend(flag);
   button.setAttribute('aria-pressed',String((key==='dk'?'da':key)===locale));
   root.append(button);
  }
 }
 function titleRow(f,meta){
  const button=action(f.title,()=>openFilm(f));
  button.append(node('small',meta));
  return button;
 }
 async function watched(root){
  const history=await get('?viewings');
  const results=node('div'),filters=node('div',null,'watchFilters');
  const users=new Map(),years=new Set();
  for(const row of history){
   users.set(row.uid,[row.firstname,row.lastname].filter(Boolean).join(' ')||labels.UNKNOWN);
   years.add(row.day?.slice(0,4)||labels.UNKNOWN);
  }
  const who=choice(filters,labels.VIEWER,[['',labels.ALL],...users],'',draw);
  const year=choice(filters,labels.YEAR,[['',labels.ALL],...[...years].map(y=>[y,y])],'',draw);
  const monthNames=new Intl.DateTimeFormat(locale,{month:'long'});
  const months=Array.from({length:12},(_,i)=>[String(i+1).padStart(2,'0'),monthNames.format(new Date(2000,i,1))]);
  const month=choice(filters,labels.MONTH,[['',labels.ALL],...months],'',draw);
  const modes=[['recent',labels.LAST],['title',labels.TITLE],['most',labels.MOST]];
  if(history.some(r=>+filmsById.get(r.id)?.reviewfilm>0))modes.push(['best',labels.BEST],['worst',labels.WORST]);
  const sort=choice(filters,labels.sort,modes,'recent',draw);
  root.append(filters,results);
  function draw(){
   const rows=history.filter(r=>(!who.value||String(r.uid)===who.value)
    &&(!year.value||(r.day?.slice(0,4)||labels.UNKNOWN)===year.value)
    &&(!month.value||r.day?.slice(5,7)===month.value));
   const total=rows.reduce((n,r)=>n+Number(filmsById.get(r.id)?.runningtime||0),0);
   const totals=node('div',null,'metrics watchTotals');
   results.replaceChildren(totals);
   for(const [name,value] of [[labels.TOTAL,rows.length],[labels.UNIQUEW,new Set(rows.map(r=>r.id)).size],[labels.TOTRUN,duration(total)||minutes.format(0)]]){
    const row=node('div');
    row.append(node('span',name),node('strong',value));
    totals.append(row);
   }
   const titleOrder=(a,b)=>a.title.localeCompare(b.title,locale);
   if(sort.value==='recent'||sort.value==='title'){
    const events=rows.map(r=>({film:filmsById.get(r.id),r})).filter(e=>e.film);
    if(sort.value==='title')events.sort((a,b)=>titleOrder(a.film,b.film));
    for(const {film,r} of events)results.append(titleRow(film,group(r.day,users.get(r.uid))));
    if(!events.length)results.append(node('p',labels.noTitles,'meta'));
    return;
   }
   const counts=new Map();
   for(const row of rows)counts.set(row.id,(counts.get(row.id)||0)+1);
   const most=sort.value==='most';
   const score=f=>most?counts.get(f.id):Number(f.reviewfilm);
   const order=sort.value==='worst'?1:-1;
   const ranked=films.filter(f=>counts.has(f.id)&&score(f)>0)
    .sort((a,b)=>order*(score(a)-score(b))||titleOrder(a,b));
   for(const f of ranked)results.append(titleRow(f,most?'× '+score(f):score(f)+'/10'));
   if(!ranked.length)results.append(node('p',labels.noTitles,'meta'));
  }
  draw();
 }
 async function gallery(root,rear){
  const covers=rear?await get('?backs'):{};
  const grid=node('div',null,'coverGrid');
  const items=galleryFilms.filter(f=>rear?covers[f.id]:f.cover);
  if(!items.length){root.append(node('p',labels.noImage));return}
  let offset=0;
  const more=action(labels.more,()=>{
   for(const f of items.slice(offset,offset+48)){
    const src=rear?covers[f.id]:f.fullCover||f.cover;
    const b=action('',()=>zoomCover(f,src,rear));
    const details=filmMetadata(f);
    b.setAttribute('aria-label',group(f.title,details));
    b.append(poster(rear?{...f,cover:src}:f,src,rear),node('span',f.title));
    if(details)b.append(node('small',details,'meta'));
    grid.append(b);
   }
   offset+=48;
   more.hidden=offset>=items.length;
  });
  root.append(grid,more);
  more.click();
 }
 function choose(root){
  const result=node('div');
  const filters=[];
  for(const id of Object.keys(types)){
   const select=choice(root,$(id).parentNode.firstChild.textContent,[...$(id).options].map(o=>[o.value,o.text]),$(id).value,()=>result.replaceChildren());
   filters.push([types[id],select]);
  }
  const pick=action(labels.CHOOSERPICK,()=>{
   const matchText=textFilter();
   const pool=films.filter(f=>matchText(f)&&filters.every(([key,s])=>
    !s.value||[f[key]].flat().includes(s.value)));
   const f=pool[Math.floor(Math.random()*pool.length)];
   result.replaceChildren(f?titleRow(f,group(f.productionyear,duration(f.runningtime))):node('p',labels.empty));
  });
  pick.className='primary';
  root.append(pick,result);
 }
 function prepareXml(form){
  const picker=form.elements.collectionXml,drop=picker.closest('label'),info=drop.querySelector('span');
  const sync=()=>{
   drop.hidden=picker.disabled=form.elements.source.value!=='device';
   const file=picker.files[0];
   const error=!file?'':!file.size||!/[.]xml$/i.test(file.name)?labels.invalidXml:
    file.size>256*1024*1024?labels.tooLarge:'';
   picker.setCustomValidity(error);
   info.textContent=error||(file?group(file.name,file.size.toLocaleString(locale)+' B'):'');
  };
  form.onchange=sync;
  drop.ondragover=e=>{e.preventDefault();drop.classList.add('over')};
  drop.ondragleave=()=>drop.classList.remove('over');
  drop.ondrop=e=>{
   e.preventDefault();
   drop.classList.remove('over');
   if(busy)return;
   picker.value='';
   if(e.dataTransfer.files.length===1)picker.files=e.dataTransfer.files;
   sync();
   picker.reportValidity();
  };
  sync();
  return sync;
 }
 async function updateToken(){
  const endpoint='catalogue-update.php';
  const token=await fetch(endpoint,{headers:{'X-Catalogue':'update'},redirect:'error',cache:'no-store'});
  if(!token.ok)throw Error();
  const csrf=await token.text();
  if(!/^[a-f0-9]{64}$/.test(csrf))throw Error();
  return {endpoint,csrf};
 }
 async function sendPluginUpload(body){
  const {endpoint,csrf}=await updateToken();
  return fetch(endpoint,{method:'POST',body,redirect:'error',headers:{'X-Catalogue':'upload','X-CSRF-Token':csrf}});
 }
 async function sendUpdate(body,progress,output){
  const {endpoint,csrf}=await updateToken();
  return new Promise((resolve,reject)=>{
   const xhr=new XMLHttpRequest();
   xhr.open('POST',endpoint);
   xhr.setRequestHeader('X-Catalogue','update');
   xhr.setRequestHeader('X-CSRF-Token',csrf);
   progress.hidden=false;
   progress.max=100;
   progress.value=0;
   xhr.upload.onprogress=e=>{
    if(e.lengthComputable){
     progress.value=Math.floor(100*e.loaded/e.total);
     output.textContent=labels.UPLOADM+' · '+progress.value+'%';
    }
   };
   xhr.upload.onload=()=>{
    progress.removeAttribute('value');
    output.textContent=labels.importing;
   };
   xhr.onerror=xhr.onabort=()=>reject(Error());
   xhr.onload=()=>resolve({ok:xhr.status===200,status:xhr.status,text:()=>xhr.responseText});
   xhr.send(body);
  });
 }
 function importReport(root,form,output,content,failed,log){
  const counts=content.querySelector('#importCounts')?.dataset;
  const complete=counts && !failed && content.querySelector('#theend');
  const panel=node('div',null,'importReport');
  const heading=node('h3',complete?labels.UPDATECOMPLETE:counts?labels.savedCheck:labels.importFailed);
  heading.className=complete?'done':counts?'notice':'problem';
  heading.tabIndex=-1;
  const mark=node('i');
  mark.innerHTML=icon(complete?'success':'warning');
  heading.prepend(mark);
  panel.append(heading);
  if(counts){
   const metrics=node('dl');
   for(const [key,title] of [['total',labels.processed],['added',labels.added],['changed',labels.changed],['removed',labels.removed]]){
    const metric=node('div');
    metric.append(node('dt',title),node('dd',Number(counts[key]).toLocaleString(locale)));
    metrics.append(metric);
   }
   panel.append(metrics);
   if(+counts.years)panel.append(node('p',group(labels.invalidYears,counts.years),'notice'));
   if(+counts.missing)panel.append(node('p',labels.missingSections,'notice'));
   form.reset();
  }
  if(log){
   const details=node('details');
   const text=node('pre',log);
   text.tabIndex=0;
   details.append(node('summary',labels.importDetails),text);
   panel.append(details);
  }
  const button=counts?action(labels.reloadCatalogue,()=>location.reload()):action(labels.backToForm,()=>{
   panel.remove();
   form.hidden=false;
   form.querySelector('input:not([type=hidden])')?.focus();
  });
  button.className='primary';
  panel.append(button);
  form.hidden=true;
  output.textContent='';
  root.append(panel);
  menu.scrollTop=0;
  heading.focus({preventScroll:true});
 }
 // Reuse the installed handler. Never insert server HTML into the live document.
 async function administration(root,upload){
  let form;
  if(upload){
   const response=await fetch('catalogue-update.php',{headers:{'X-Catalogue':'upload'},redirect:'error',cache:'no-store'});
   if(!response.ok)throw Error();
   const template=node('template');
   template.innerHTML=await response.text();
   const source=template.content.querySelector('form');
   if(!source)throw Error();
   form=node('form',null,'menuForm');
   form.method='post';
   for(const input of source.querySelectorAll('input[name]')){
    if(!['file','text','password','hidden','checkbox'].includes(input.type))continue;
    const field=node('input');
    field.type=input.type;
    field.name=input.name;
    if(input.type==='checkbox'){field.checked=input.checked;field.value=input.value}
    if(input.type==='hidden'){field.value=input.value;form.append(field);continue}
    const label=node('label',({auth_login:labels.LOGIN,auth_pass:labels.PASSWORD})[input.name]||input.name);
    label.append(field);
    form.append(label);
   }
   form.append(node('button',labels.UPLOADM,'primary'));
  }else form=$('updateForm').content.firstElementChild.cloneNode(true);
  const output=node('pre');
  output.setAttribute('role','status');
  const progress=node('progress');
  progress.hidden=true;
  progress.setAttribute('aria-label',labels.UPLOADM);
  const sync=upload?null:prepareXml(form);
  root.append(form,progress,output);
  form.onsubmit=async e=>{
   e.preventDefault();
   if(busy)return;
   const body=new FormData(form);
   if(upload&&!body.has('action'))body.set('action','uploadxml');
   const prompts=[labels.IMPORTTITLE+'?'];
   if(!upload)prompts.push(body.get('collectionXml')?.name||labels.serverFile);
   if(body.has('complete'))prompts.push(labels.COMPLETE);
   if(body.has('remove_missing_fromui'))prompts.push(labels.REMOVE);
   if(!upload&&!confirm(prompts.join('\n')))return;
   if(!upload)for(const input of form.querySelectorAll('input'))input.disabled=true;
   busy=back.disabled=$('menuClose').disabled=form.querySelector('button').disabled=true;
   output.textContent=labels.LOADING;
   try{
    const response=upload?await sendPluginUpload(body):
     await sendUpdate(body,progress,output);
    const message={401:labels.denied,403:labels.denied,409:labels.UPDATEINCOMPLETE,413:labels.tooLarge,422:labels.invalidXml};
    if(!upload&&message[response.status]){
     output.textContent=message[response.status];
     return;
    }
    const template=node('template');
    template.innerHTML=await response.text();
    const failed=!response.ok||template.content.querySelector('#phpdvd_ErrorExit');
    template.content.querySelectorAll('script,style,title,#phpdvd_notice,a').forEach(el=>el.remove());
    template.content.querySelectorAll('br').forEach(el=>el.replaceWith('\n'));
    const log=template.content.textContent.trim().replace(/[ \t]+\n/g,'\n').replace(/\n{3,}/g,'\n\n');
    if(!upload){
     importReport(root,form,output,template.content,failed,log);
     return;
    }
    output.textContent=(failed?labels.importFailed+'\n':'')+log;
    if(!failed&&output.textContent)form.reset();
    if(!output.textContent)output.textContent=labels.loadError;
   }catch{output.textContent=upload?labels.loadError:labels.importFailed}
   finally{
    progress.hidden=true;
    for(const input of form.querySelectorAll('input[type=password]'))input.value='';
    if(!upload)for(const input of form.querySelectorAll('input'))input.disabled=false;
    sync?.();
    busy=back.disabled=$('menuClose').disabled=form.querySelector('button').disabled=false;
   }
  };
 }
 function diagnostics(tools,credentials){
  const tr=(it,en)=>locale.startsWith('it')?it:en;
  const title=tr('Diagnostica','Diagnostics');
  const launch=action(title,openReport);
  launch.type='button';
  launch.setAttribute('aria-haspopup','dialog');
  launch.insertAdjacentHTML('afterbegin',icon('diagnostics'));
  tools.append(launch);
  const root=node('div');
  async function openReport(){
   const dialog=node('dialog',null,'diagnosticPanel'),header=node('div',null,'photoHeader');
   const heading=node('h2',title),close=action(labels.CLOSE,()=>dialog.close());
   heading.id='diagnosticTitle';
   dialog.setAttribute('aria-labelledby',heading.id);
   header.append(heading,close);
   const status=node('p',labels.LOADING);
   status.setAttribute('role','status');
   root.replaceChildren(status);
   dialog.append(header,root);
   tools.append(dialog);
   const controller=new AbortController();
   dialog.onclose=()=>{controller.abort();dialog.remove()};
   dialog.showModal();
   const body=new FormData();
   body.set('source','diagnostics');
   for(const input of credentials.querySelectorAll('input[name^="auth_"]'))
    body.set(input.name,input.value);
   try{
    const {endpoint,csrf}=await updateToken();
    const res=await fetch(endpoint,{method:'POST',body,redirect:'error',cache:'no-store',signal:controller.signal,
     headers:{'X-Catalogue':'update','X-CSRF-Token':csrf}});
    if(!res.ok)throw Error();
    const report=await res.json();
    if(dialog.open&&dialog.isConnected)show(report);
   }catch{status.textContent=labels.privacyError}
  }
  function show(data){
   const report=node('div',null,'diagnostics');
   const na=tr('Non disponibile','Unavailable');
   function group(title,values){
    const list=node('dl');
    for(const [name,value] of Object.entries(values))
     list.append(node('dt',name),node('dd',typeof value==='number'?value.toLocaleString(locale):value));
    report.append(node('h3',title),list);
   }
   group(tr('Installazione','Installation'),{phpDVDProfiler:data.version,PHP:data.php,Database:data.database,
    [tr('Dimensione database stimata','Estimated database size')]:data.size===null?na:data.size.toLocaleString(locale)+' MiB'});
   const message=node('p');
   message.setAttribute('role','status');
   const check=action(tr('Verifica aggiornamenti su GitHub','Check for updates on GitHub'),async()=>{
    check.disabled=true;
    message.textContent=labels.LOADING;
    const controller=new AbortController(),timer=setTimeout(()=>controller.abort(),10000);
    try{
     const response=await fetch('https://api.github.com/repos/superciuk65/phpDVDProfiler/releases/latest',
      {credentials:'omit',referrerPolicy:'no-referrer',signal:controller.signal,redirect:'error'});
     if(!response.ok)throw Error();
     const version=(await response.json()).tag_name;
     if(!/^\d+\.\d+\.\d+$/.test(version))throw Error();
     const link=node('a',tr('Ultima stabile','Latest stable')+' · '+version);
     link.href='https://github.com/superciuk65/phpDVDProfiler/releases/tag/'+version;
     link.target='_blank';link.rel='noopener noreferrer';
     message.replaceChildren(link);
    }catch{message.textContent=na}
    finally{clearTimeout(timer);check.disabled=false}
   });
   report.append(check,message);
   const extensions={};
   for(const [name,ok] of Object.entries(data.extensions))extensions[name]=ok?'OK':tr('Mancante','Missing');
   group(tr('Estensioni PHP','PHP extensions'),extensions);
   const folders={};
   for(const [name,ok] of Object.entries(data.directories))
    folders[name]=ok===null?na:ok?tr('Scrivibile','Writable'):tr('Non scrivibile','Not writable');
   group(tr('Cartelle','Directories'),folders);
   group(tr('Collezione completa','Entire collection'),{
    [tr('Profili','Profiles')]:data.profiles,
    [tr('CountAs negativi','Negative CountAs')]:data.negative,
    [tr('Legami orfani o autoreferenziali nei cofanetti','Orphan or self-referencing box links')]:data.links});
   group(tr('Immagini locali mancanti','Missing local artwork'),{
    [tr('Fronte','Front')]:data.artwork?.front??na,[tr('Retro','Back')]:data.artwork?.back??na,
    [tr('Miniature con fronte presente','Thumbnails with existing front')]:data.artwork?.thumb??na});
   root.replaceChildren(report);
  }
 }
 function privacy(root){
  const form=node('form',null,'menuForm'),status=node('p'),fields=node('div');
  form.method='post';
  status.setAttribute('role','status');
  const login=node('button',labels.privacyOpen,'primary');
  for(const input of $('updateForm').content.querySelectorAll('input[name^="auth_"]'))
   form.append(input.parentElement.cloneNode(true));
  const tr=(it,en)=>locale.startsWith('it')?it:en;
  const key='dvd-settings:'+location.pathname;
  const remember=node('input'),label=node('label',tr('Resta connesso in questa scheda (max 2 ore)','Stay signed in on this tab (up to 2 hours)'));
  remember.type='checkbox';
  label.prepend(remember);
  let token='';
  if(form.querySelector('[name=auth_login]')&&$('catalogueMenuScript')?.dataset.settings==='1'){
   try{token=sessionStorage.getItem(key)||'';form.append(label)}catch{}
  }
  form.append(login,fields,status);
  root.append(form);
  let controls=[];
  async function submit(source){
   if(busy)return;
   if(source==='privacyRestore'&&!confirm(labels.privacyRestore+'?'))return;
   const body=new FormData(form);
   body.set('source',source);
   if(token)body.set('auth_session',token);
   else if(remember.checked)body.set('rememberSettings','1');
   if(source==='privacySave')body.set('visibility',controls.map(s=>s.value).join(''));
   busy=back.disabled=$('menuClose').disabled=true;
   form.querySelectorAll('button,input,select').forEach(el=>el.disabled=true);
   status.textContent=labels.LOADING;
   try{
    const {endpoint,csrf}=await updateToken();
    const res=await fetch(endpoint,{method:'POST',body,redirect:'error',cache:'no-store',
     headers:{'X-Catalogue':'update','X-CSRF-Token':csrf}});
    if(!res.ok)throw Error();
    if(source==='settingsLogout'){
     try{sessionStorage.removeItem(key);sessionStorage.removeItem('dvdCoverage1:'+location.pathname)}catch{}
     location.reload();return;
    }
    const data=await res.json();
    if(source!=='privacyRead'){location.reload();return}
    login.remove();
    label.remove();
    for(const input of form.querySelectorAll('input'))input.parentElement.hidden=true;
    if(data.session)token=data.session;
    if(token){
     try{sessionStorage.setItem(key,token)}catch{}
     for(const input of form.querySelectorAll('input[name^="auth_"]'))input.parentElement.remove();
     const hidden=node('input');
     Object.assign(hidden,{name:'auth_session',type:'hidden',value:token});
     const logout=action(tr('Esci dalle impostazioni','Sign out of settings'),()=>submit('settingsLogout'));
     logout.type='button';
     form.prepend(logout,hidden);
    }
    fields.replaceChildren(node('p',labels.privacyHelp,'privacyHelp'));
    const options=[labels.privacyAll,labels.privacyLocal,labels.privacyNone].map((v,i)=>[i,v]);
    controls=[labels.PURCHASEPLACE,labels.PURCHASEPRICE,labels.privacySearch,labels.privacyTags,
     labels.NOTES,labels.LOCATION,labels.SLOT].map(
     (title,i)=>choice(fields,title,i===1||i>=4?options.slice(1):options,data.values[i],()=>{}));
    // Keep the stored field order independent of the visible order.
    const date=choice(fields,labels.PURCHASEDATE,options,data.values[7]??data.values[1],()=>{});
    date.id='purchaseDateVisibility';
    controls.push(date);
    const headings={
     en:['Purchases','Tags and notes','Storage'],it:['Acquisti','Tag e note','Archiviazione'],
     fr:['Achats','Tags et notes','Rangement'],de:['Käufe','Tags und Notizen','Aufbewahrung'],
     nl:['Aankopen','Tags en notities','Opbergen'],sv:['Inköp','Taggar och anteckningar','Förvaring'],
     no:['Kjøp','Tagger og notater','Oppbevaring'],da:['Køb','Tags og noter','Opbevaring'],
     fi:['Ostokset','Tunnisteet ja muistiinpanot','Säilytys'],ru:['Покупки','Метки и заметки','Хранение']
    };
    const titles=headings[locale.split('-')[0]]||headings.en;
    function privacyGroup(title,symbol,indices){
     const box=node('fieldset',null,'prefGroup privacyGroup');
     box.append(categoryLegend(title,symbol),...indices.map(i=>controls[i].parentElement));
     fields.append(box);
    }
    privacyGroup(titles[0],'purchases',[0,7,1]);
    privacyGroup(titles[1],'tags',[2,3,4]);
    privacyGroup(titles[2],'shelf',[5,6]);
    fields.append(node('button',labels.privacySave,'primary'));
    if(data.saved){
     const restore=action(labels.privacyRestore,()=>submit('privacyRestore'));
     restore.type='button';
     fields.append(restore);
    }
    status.textContent='';
    controls[0].focus();
    if(!form.nextElementSibling)queueMicrotask(()=>{
     const tools=node('div',null,'adminTools');
     root.prepend(tools);
     diagnostics(tools,form);
     if(typeof missingPhotos==="function")missingPhotos(tools,updateToken,form);
     brand(root,form);
     menu.scrollTop=0;
    });
   }catch{
    if(source==='settingsLogout'){
     status.textContent=tr('Uscita non confermata. Riprova.','Sign-out not confirmed. Try again.');
     return;
    }
    if(token){
     try{sessionStorage.removeItem(key);sessionStorage.removeItem('dvdCoverage1:'+location.pathname)}catch{}
     if(source!=='privacyRead'){location.reload();return}
     token='';
     status.textContent=tr('Accesso non disponibile. Accedi di nuovo.','Session unavailable. Sign in again.');return;
    }
    for(const input of form.querySelectorAll('input'))input.parentElement.hidden=false;
    status.textContent=labels.privacyError;
   }
   finally{
    busy=back.disabled=$('menuClose').disabled=false;
    form.querySelectorAll('button,input,select').forEach(el=>el.disabled=false);
   }
  }
  form.onsubmit=e=>{e.preventDefault();submit(controls.length?'privacySave':'privacyRead')};
  if(token)submit('privacyRead');
 }
 // Appearance section shown under Privacy once the administrator has logged in there.
 function brand(root,credentials){
  const form=node('form',null,'menuForm brandForm'),status=node('p'),fields=node('div');
  form.method='post';
  status.setAttribute('role','status');
  for(const input of credentials.querySelectorAll('input[name^="auth_"]')){
   const copy=node('input');
   Object.assign(copy,{type:'hidden',name:input.name,value:input.value});
   form.append(copy);
  }
  form.append(node('h3',labels.brand),fields,status);
  root.append(form);
  const errors={iconWrite:labels.iconWrite,name:labels.brandBadName,image:labels.brandBadImage,size:labels.brandTooBig,write:labels.brandNotWritable};
  let data=null,mode='keep',preview=null,iconReady;
  const canvas=node('canvas');
  canvas.width=canvas.height=512;
  canvas.style.cssText='width:72px;height:72px;border-radius:16px;box-shadow:0 0 0 1px var(--border)';
  async function paintIcon(src){
   const image=new Image();
   image.src=src||'gfx/app-icon-512.png';
   await image.decode();
   if(image.src!==canvas.dataset.source)return;
   const ctx=canvas.getContext('2d');
   ctx.fillStyle='#fff';
   ctx.fillRect(0,0,512,512);
   const scale=(src?448:512)/Math.max(image.naturalWidth,image.naturalHeight);
   const w=Math.round(image.naturalWidth*scale),h=Math.round(image.naturalHeight*scale);
   ctx.drawImage(image,(512-w)/2,(512-h)/2,w,h);
  }
  function editor(){
   const sample=node('div',null,'brandSample'),mark=node('span',null,'brandMark'),title=node('strong');
   sample.append(mark,title);
   const nameLabel=node('label',labels.brandName),name=node('input');
   Object.assign(name,{name:'brand_name',value:data.name,placeholder:data.configName,maxLength:data.maxName,autocomplete:'off'});
   name.oninput=()=>{title.textContent=name.value.trim()||data.configName};
   nameLabel.append(name);
   const drop=node('label',labels.brandLogo,'xmlDrop'),file=node('input'),picked=node('span');
   Object.assign(file,{type:'file',name:'brand_file',accept:'image/png,image/jpeg,image/webp,image/svg+xml,.svg'});
   drop.append(file,node('b',labels.brandChoose),node('small',labels.brandFormats),picked);
   picked.setAttribute('aria-live','polite');
   const standard=action(labels.brandDefault,()=>{file.value='';picked.textContent='';show('none')});
   standard.type='button';
   function show(next,url){
    mode=next;
    if(preview)URL.revokeObjectURL(preview);
    preview=url&&next==='upload'?url:null;
    const src=next==='upload'?url:next==='keep'?data.logo:'';
    if(src){const img=node('img');img.alt='';img.src=src;mark.replaceChildren(img)}
    else mark.replaceChildren(document.querySelector('header .brand svg').cloneNode(true));
    standard.hidden=!src;
    const iconSrc=data.canRenderIcon?src:'';
    canvas.dataset.source=new URL(iconSrc||'gfx/app-icon-512.png',document.baseURI).href;
    iconReady=paintIcon(iconSrc).then(()=>true,()=>false);
   }
   file.onchange=()=>{
    const chosen=file.files[0];
    status.textContent='';
    if(!chosen){show('keep');return}
    if(chosen.size>data.maxBytes||!(/^image\/(png|jpeg|webp|svg\+xml)$/.test(chosen.type)||/\.svg$/i.test(chosen.name))){
     status.textContent=chosen.size>data.maxBytes?labels.brandTooBig:labels.brandBadImage;
     file.value='';picked.textContent='';
     show('keep');
     return;
    }
    picked.textContent=chosen.name;
    show('upload',URL.createObjectURL(chosen));
   };
   drop.ondragover=e=>{e.preventDefault();drop.classList.add('over')};
   drop.ondragleave=()=>drop.classList.remove('over');
   drop.ondrop=e=>{
    e.preventDefault();
    drop.classList.remove('over');
    if(!e.dataTransfer.files.length)return;
    file.files=e.dataTransfer.files;
    file.onchange();
   };
   const appSample=node('div',null,'brandSample');
   appSample.append(canvas,node('span',locale.startsWith('it')?'Icona sulla Home':'Home Screen icon'));
   fields.replaceChildren(sample,node('p',labels.brandHelp),nameLabel,drop,appSample,standard);
   if(!data.writable){
    file.disabled=true;
    drop.classList.add('disabled');
    fields.insertBefore(node('p',labels.brandNotWritable,'brandWarning'),drop);
   }
   fields.append(node('button',labels.privacySave,'primary'));
   if(data.saved){
    const restore=action(labels.privacyRestore,()=>submit('brandRestore'));
    restore.type='button';
    fields.append(restore);
   }
   name.oninput();
   show('keep');
  }
  function icons(){
   const panel=node('fieldset',null,'formatIcons');
   panel.append(node('legend',labels.FORMATS+' · SVG'),node('p',labels.iconHelp));
   for(const [format,title] of [['dvd','DVD'],['bluray','Blu-ray'],['4k','4K UHD']]){
    const label=node('label',title),file=node('input');
    Object.assign(file,{type:'file',accept:'image/svg+xml,.svg'});
    label.append(file);
    const save=action(labels.privacySave+' · '+title,()=>submit('brandIcon',format,file.files[0]));
    save.disabled=true;
    file.onchange=()=>save.disabled=!file.files.length;
    panel.append(label,save);
    if(data.icons?.includes(format)){
     const reset=action(labels.privacyRestore+' · '+title,()=>{
      if(confirm(labels.privacyRestore+' · '+title+'?'))submit('brandIcon',format,null);
     });
     panel.append(reset);
    }
   }
   root.append(panel);
   panel.append(iconStatus);
  }
  const iconStatus=node('p');
  iconStatus.setAttribute('role','status');
  async function submit(source,format,file){
   const status=format?iconStatus:form.querySelector('[role="status"]');
   if(busy)return;
   if(source==='brandRestore'&&!confirm(labels.privacyRestore+'?'))return;
   const body=new FormData(form);
   body.set('source',source);
   if(source==='brandSave')body.set('brand_logo',mode);
   if(mode!=='upload')body.delete('brand_file');
   if(format){
    body.delete('brand_file');
    body.set('format',format);
    if(file)body.set('brand_file',file);
    else body.set('reset_icon','1');
   }
   busy=back.disabled=$('menuClose').disabled=true;
   const disabled=[...form.querySelectorAll('button,input')].filter(el=>!el.disabled);
   disabled.forEach(el=>el.disabled=true);
   status.textContent=labels.LOADING;
   try{
    if(source==='brandSave'&&data.canRenderIcon&&(mode==='upload'||(mode==='keep'&&data.logo))){
     if(!await iconReady)throw Error('image');
     body.set('app_icon',canvas.toDataURL('image/png').split(',')[1]);
    }
    const {endpoint,csrf}=await updateToken();
    const res=await fetch(endpoint,{method:'POST',body,redirect:'error',cache:'no-store',
     headers:{'X-Catalogue':'update','X-CSRF-Token':csrf}});
    if(res.status===413)throw Error('size');
    if(res.status===422)throw Error((await res.json()).error);
    if(!res.ok)throw Error();
    const reply=await res.json();
    if(source!=='brandRead'){location.reload();return}
    data=reply;
    status.textContent='';
    editor();
    icons();
   }catch(e){
    status.textContent=errors[e.message]||labels.privacyError;
   }
   finally{
    busy=back.disabled=$('menuClose').disabled=false;
    disabled.forEach(el=>{if(el.isConnected)el.disabled=false});
   }
  }
  form.onsubmit=e=>{e.preventDefault();if(data)submit('brandSave')};
  return submit('brandRead');
 }
 function about(root){
  const content=$('aboutApp').content.cloneNode(true);
  content.querySelectorAll('[data-i]').forEach(i=>i.innerHTML=icon(i.dataset.i));
  root.append(content);
 }
 const pages={about,privacy,preferences,languages,watched,choose,front:r=>gallery(r,false),back:r=>gallery(r,true),
  update:r=>administration(r,false),upload:r=>administration(r,true)};
 for(const button of home.querySelectorAll('[data-page]'))button.onclick=async()=>{
  const key=button.dataset.page;
  if(key==='stats'){menu.close();$('stats').click();return}
  homeScroll=menu.scrollTop;
  previous=button;
  home.hidden=true;
  page.hidden=back.hidden=false;
  $('menuTitle').textContent=button.textContent;
  menu.scrollTop=0;
  back.focus();
  const root=node('div');
  page.replaceChildren(root);
  const loading=node('p',labels.LOADING);
  root.append(loading);
  try{await pages[key](root)}catch{root.replaceChildren(node('p',labels.loadError))}
  loading.remove();
 };
 if(location.hash==='#import' && home.querySelector('[data-page="update"]')){
  history.replaceState(null,'',location.pathname+location.search);
  $('admin').click();
  home.querySelector('[data-page="update"]').click();
 }
})();
