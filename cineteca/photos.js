'use strict';
function missingPhotos(parent,updateToken,formLogin){
 const tr=(it,en)=>{
  if(locale.startsWith('it'))return it;
  const text=labels.photoText?.[en.trim()];
  return text?en.replace(en.trim(),()=>text):en;
 };
 const root=node('dialog'),panel=node('div'),status=node('div',null,'photoStatus');
 const title=tr('Gestore fotografie','Photo manager');
 const launch=node('button',title,'photoLaunch'),header=node('div',null,'photoHeader');
 const heading=node('h2',title),close=node('button',tr('Chiudi','Close'));
 heading.id='photoHeading';
 root.setAttribute('aria-labelledby',heading.id);
 launch.insertAdjacentHTML('afterbegin',icon('portraits'));
 launch.type=close.type='button';
 launch.setAttribute('aria-haspopup','dialog');
 launch.onclick=()=>root.showModal();
 close.onclick=()=>root.close();
 header.append(heading,close);
 root.append(header);
 parent.prepend(launch,root);
 const errors={
  expired:tr('Sessione scaduta. Riapri Privacy e accedi di nuovo.','Session expired. Reopen Privacy and sign in again.'),
  baseline:tr('Base non salvata. Controlla lo spazio nel browser.','Baseline not saved. Check browser storage.'),
  storage:tr('Verifica i permessi della tabella dvd_tmdb_links.','Check dvd_tmdb_links permissions.'),
  key:tr('Controlla la chiave o il token TMDB.','Check your TMDB key or token.'),
  limit:tr('Limite TMDB raggiunto. Riprova più tardi.','TMDB rate limit reached. Try later.'),
  missingImage:tr('Foto non più disponibile (404).','Photo unavailable (404).'),
  missingRecord:tr('Scheda TMDB non trovata (404).','TMDB record not found (404).'),
  certificate:tr('Certificato HTTPS di TMDB non verificato. Controlla data, ora e certificati CA di PHP.','TMDB certificate verification failed. Check the clock and PHP CA certificates.'),
  caFile:tr('PHP non riesce a leggere il file dei certificati. Verifica curl.cainfo in php.ini.','Cannot read the CA file. Check curl.cainfo in php.ini.'),
  dns:tr('Il server non riesce a risolvere il nome del sito TMDB. Controlla il DNS.','TMDB DNS lookup failed.'),
  proxyDns:tr('Il server non trova il proxy configurato.','Proxy DNS lookup failed.'),
  connect:tr('Connessione HTTPS a TMDB non riuscita. Verifica rete, firewall e proxy.','Cannot connect to TMDB over HTTPS. Check network, firewall and proxy.'),
  tls:tr('Connessione TLS a TMDB non riuscita. Verifica OpenSSL e proxy.','TLS handshake failed. Check OpenSSL and proxy.'),
  transfer:tr('Trasferimento dati con TMDB interrotto.','TMDB transfer interrupted.'),
  connection:tr('Connessione tra server e TMDB interrotta.','Server connection to TMDB failed.'),
  timeout:tr('Tempo di risposta TMDB scaduto.','TMDB timed out.'),
  upstream:tr('Errore temporaneo TMDB (5xx).','Temporary TMDB error (5xx).'),
  rejected:tr('Richiesta rifiutata da TMDB.','TMDB rejected the request.'),
  hosting:tr('Il sito non risponde o ha restituito un errore temporaneo.','Site unavailable or temporary server error.'),
  service:tr('TMDB non disponibile. Controlla la connessione HTTPS del server.','Cannot reach TMDB. Check server HTTPS access.'),
  transport:tr('Abilita cURL o gli stream HTTPS di PHP.','Enable cURL or PHP HTTPS streams.'),
  gd:tr('Abilita PHP GD.','Enable PHP GD.'),
  image:tr('Immagine JPEG non valida.','Invalid JPEG.'),
  verify:tr('Impossibile verificare il file dopo la scrittura.','Could not verify the saved file.'),
  write:tr('Controlla cartella e permessi di scrittura dei ritratti.','Check portrait folder and write permissions.'),
  ambiguous:tr('Omonimi non distinguibili. Foto non salvata.','Ambiguous name. Photo not saved.'),
  filename:tr('Nome file non valido.','Invalid filename.'),
  size:tr('Dimensione TMDB non valida.','Invalid TMDB size.'),
  changed:tr('Dati cambiati o foto già presente. Ripeti la ricerca.','Data changed or photo already present. Search again.')
 };
 root.className='photoPanel';
 status.setAttribute('role','status');
 root.append(status,panel);
 const notice=node('small',labels.tmdbNotice);
 notice.lang='en';
 const logo=node('img');
 Object.assign(logo,{src:'gfx/tmdb-logo.svg',alt:'TMDB',width:136});
 notice.prepend(logo);
 root.append(notice);
 let session=null,expired=false;
 async function openSession(){
  const {endpoint,csrf}=await updateToken();
  const body=new FormData(formLogin);
  body.set('source','photos');
  body.set('op','open');
  const headers={'X-Catalogue':'update','X-CSRF-Token':csrf};
  const response=await fetch(endpoint,{method:'POST',body,redirect:'error',cache:'no-store',headers});
  if(response.status===401||response.status===403)throw Error('expired');
  if(!response.ok)throw Error('hosting');
  const {token}=await response.json();
  if(!/^[a-f0-9]{64}$/.test(token))throw Error('expired');
  return {endpoint,headers:{...headers,'X-Photo-Token':token}};
 }
 function revoke(){
  const pending=session;
  session=null;
  if(!pending)return;
  pending.then(({endpoint,headers})=>{
   const body=new URLSearchParams({source:'photos',op:'close'});
   return fetch(endpoint,{method:'POST',body,headers,keepalive:true,redirect:'error',cache:'no-store'});
  }).catch(()=>{});
 }
 root.addEventListener('close',revoke);
 window.addEventListener('pagehide',revoke);
 const removed=new MutationObserver(()=>{
  if(root.isConnected)return;
  removed.disconnect();
  window.removeEventListener('pagehide',revoke);
  revoke();
 });
 removed.observe($('menuPage'),{childList:true});
 let locked=false;
 async function run(task){
  if(locked)return;
  locked=true;
  const before=document.activeElement;
  panel.inert=true;
  status.textContent=labels.LOADING;
  try{
   const message=await task();
   status.textContent=message||'';
  }catch(e){
   status.textContent=errors[e.message]||labels.privacyError;
   status.scrollIntoView({block:'nearest'});
  }finally{
   locked=false;
   panel.inert=false;
   if(before?.isConnected)before.focus({preventScroll:true});
  }
 }
 async function request(values){
  const body=new FormData();
  body.set('source','photos');
  for(const [k,v] of Object.entries(values))body.set(k,v);
  if(expired||!root.open||!root.isConnected)throw Error('expired');
  const pending=session??=openSession();
  let grant;
  try{grant=await pending}catch(error){
   if(session===pending)session=null;
   if(error.message==='expired')expired=true;
   throw error;
  }
  if(session!==pending||!root.open||!root.isConnected)throw Error('expired');
  const response=await fetch(grant.endpoint,{method:'POST',body,redirect:'error',cache:'no-store',headers:grant.headers});
  if(response.status===401||response.status===403){
   if(session===pending){expired=true;revoke()}
   throw Error('expired');
  }
  const retry=response.headers.get('Retry-After');
  const delay=retry?(/^\d+$/.test(retry)?Number(retry):Math.ceil((Date.parse(retry)-Date.now())/1000)):0;
  if(response.status===500){
   const data=await response.json().catch(()=>null);
   const ref=typeof data?.reference==='string'&&/^[a-f0-9]{12}$/.test(data.reference)?data.reference:'';
   throw Object.assign(Error('hosting'),{http:500,ref,delay});
  }
  if(response.status===422||response.status===429||response.status===408||response.status>=500){
   const code=response.status===422?(await response.json()).error:response.status===429?'limit':'hosting';
   throw Object.assign(Error(code),{delay,http:response.status===422?null:response.status});
  }
  if(!response.ok)throw Object.assign(Error('hosting'),{http:response.status});
  const data=await response.json();
  if(delay>0)data.delay=delay;
  return data;
 }
 function button(text,fn){
  const el=node('button',text);
  el.type='button';
  el.onclick=()=>run(fn);
  return el;
 }
 function field(title,input){
  const label=node('label',title);
  label.append(input);
  return label;
 }
 const filters=node('form'),kind=node('select'),name=node('input'),min=node('input'),results=node('div');
 kind.add(new Option(labels.CAST,'cast'));
 kind.add(new Option(labels.CREDITS,'crew'));
 Object.assign(min,{type:'number',min:1,value:1,required:true});
 Object.assign(name,{type:'search',maxLength:100});
 filters.append(field(tr('Gruppo','Group'),kind),field(tr('Numero minimo di film in collezione','Minimum titles'),min),
  field(tr('Nome in DVD Profiler','DVD Profiler name'),name),node('button',tr('Cerca in collezione','Find missing photos'),'primary'));
 name.placeholder=tr('Nome o cognome','First or last name');
 function photoSection(text){
  const section=node('section',null,'photoSection');
  section.append(node('h3',text));
  return section;
 }
 function photoTools(parent){
  const tools=photoSection(tr('Copertura e connessione','Coverage and connection'));
  addCoverage(tools);
  connectionTest(tools);
  parent.append(tools);
 }
 const list=node('div');
 const manual=photoSection(tr('Ricerca per persona','Search by person'));
 manual.append(filters,results);
 list.append(manual);
 filters.onsubmit=e=>{e.preventDefault();run(()=>load())};
 async function load(after=0){
  const filter={kind:kind.value,min:min.value,q:name.value.trim()};
  const data=await request({op:'list',after,...filter});
  panel.replaceChildren(list);
  results.replaceChildren();
  if(!data.items.length)results.append(node('p',tr('Nessuna foto mancante in questo gruppo.','No missing photos in this batch.')));
  for(const entry of data.present||[]){
   const change=button(group(entry.name,tr('Sostituisci foto','Replace portrait')),()=>select(entry,filter.kind,change));
   change.append(node('small',entry.path));
   change.className='photoRow';
   results.append(change);
  }
  for(const entry of data.items){
   const b=button(group(entry.name,entry.year||''),()=>select(entry,filter.kind,b));
   b.className='photoRow';
   b.append(node('small',entry.total+' · '+entry.titles.join(', ')));
   results.append(b);
  }
  if(data.after)results.append(button(tr('Controlla i prossimi 60','Check next 60'),()=>load(data.after)));
  root.scrollTop=0;
 }
  if($('photoScript').dataset.bulk==='1'){
   const start=node('button',tr('Scarica foto affidabili in serie','Download all confident matches'));
   start.type='button';
   start.dataset.bulk='1';
   start.onclick=()=>{if(filters.reportValidity())batch({kind:kind.value,min:min.value,q:name.value.trim()})};
   filters.append(start);
  }
 const reasons={
  movie:tr('Film non riconosciuto','Unidentified movie'),role:tr('Il ruolo coincide, il nome è diverso','Role only'),
  review:tr('Da verificare','Needs review'),multiple:tr('Più candidati','Multiple candidates'),
  noPhoto:tr('Profilo TMDB senza fotografia','No TMDB photo'),unlisted:tr('Nome non trovato nei crediti TMDB del film','Name missing from credits'),
  noCandidatePhoto:tr('Nessuna foto tra i candidati TMDB','No photos among TMDB candidates'),
  noResult:tr('Nessun risultato','No results'),credits:tr('Nessun film in comune confermato','Unconfirmed credits'),
  spelling:tr('Il nome e gli alias TMDB non coincidono','Name mismatch'),birth:tr('Anno di nascita diverso','Birth year mismatch'),
  ambiguous:tr('Più profili con lo stesso nome in DVD Profiler','Local namesake'),missingImage:tr('Immagine assente','Missing image'),
  missingRecord:tr('Profilo assente','Missing profile'),filename:tr('Nome file non valido','Invalid filename'),
  image:tr('Immagine non valida','Invalid image'),changed:tr('Profilo cambiato','Changed profile')
 };
 const reasonLabel=key=>key?(reasons[key]||errors[key]||reasons.review):'';
 // Fetch details only for visible suggestions, never during the film scan.
 const previews=new Map();
 let previewTail=Promise.resolve();
 function latinName(value){
  return !!value&&/\p{Script=Latin}/u.test(value)&&!/[\p{L}]/u.test(value.replace(/\p{Script=Latin}/gu,''));
 }
 function reviewHint(p){
  if(p.reason==='role'&&p.suggestion)return '';
  return p.hint!==p.name&&latinName(p.hint)?p.hint:'';
 }
 function whenVisible(card,load){
  if(typeof IntersectionObserver==='undefined')load();
  else{
   const observer=new IntersectionObserver(entries=>{
    if(!card.isConnected||entries.some(e=>e.isIntersecting)){
     observer.disconnect();
     if(card.isConnected)load();
    }
   },{root});
   observer.observe(card);
  }
 }
 function searchName(c,selected,card,img,link,aliases){
  const names=new Set([c.name,c.original].filter(Boolean));
  function display(data){
   if(data){
    if(data.name)names.add(data.name);
    for(const alias of data.aliases)if(alias)names.add(alias);
   }
   const primary=[...names].find(latinName)||c.name;
   img.alt=primary;
   link.textContent=primary+' ↗';
   const other=[...names].filter(name=>name!==primary);
   aliases.hidden=!other.length;
   aliases.replaceChildren(node('summary','Alias · '+other.length),node('div',other.join(' · ')));
   return primary;
  }
  if(latinName(display()))return;
  const cached=previews.get(selected.ref);
  if(cached?.id===c.id&&cached.image===c.image){display(cached);return}
  whenVisible(card,()=>{
   previewTail=previewTail.then(async()=>{
    if(!card.isConnected||!root.open)return;
    try{
     const data=await request({...selected,op:'spellings'});
     if(card.isConnected)display(data);
    }catch{
     // Keep the search result usable if optional details are unavailable.
    }
   });
  });
 }
 function reviewRow(p,caption,finish){
  const row=node('div');
  let searchName=latinName(p.hint)?p.hint:p.name;
  const manual=button(caption,()=>select({...p,hint:searchName},p.kind,row,()=>finish(true)));
  manual.className='photoRow';
  row.append(manual);
  if(p.reason!=='role'||!p.suggestion){
   if(p.hint&&p.hint!==p.name&&!latinName(p.hint)){
    const original=node('details');
    original.append(node('summary','TMDB'),node('div',p.hint));
    row.append(original);
   }
   return row;
  }
  const target={ref:p.ref,person:p.person,kind:p.kind,candidate:p.suggestion};
  const card=node('article'),img=node('img'),info=node('div'),out=node('div',null,'photoOutcome');
  out.setAttribute('role','status');
  img.alt=searchName;
  img.referrerPolicy='no-referrer';
  const save=button(tr('Conferma e salva','Confirm and save'),async()=>{
   try{
    if(!img.naturalWidth)throw Error('image');
    const reply=await request({...target,op:'roleSave',image:img.dataset.path});
    if(reply.namesakes){out.textContent=errors.ambiguous;return}
    if(!reply.saved)throw Error('changed');
    previews.delete(p.ref);
    row.remove();
    finish(true);
    return tr('Salvata ','Saved ')+reply.saved+(reply.linked===false?' · '+errors.storage:'');
   }catch(e){out.textContent=errors[e.message]||labels.privacyError}
  });
  save.disabled=true;
  const ignore=button(tr('Ignora','Ignore'),async()=>{
   try{
    await request({...target,op:'roleIgnore'});
    previews.delete(p.ref);
    row.remove();
    finish(false);
   }catch(e){out.textContent=errors[e.message]||labels.privacyError}
  });
  const actions=node('div',null,'roleActions');
  actions.append(save,ignore);
  const names=node('div',labels.LOADING);
  info.append(names,actions,out);
  card.append(img,info);
  row.append(card);
  const load=()=>{previewTail=previewTail.then(async()=>{
   if(!card.isConnected||!root.open)return;
   try{
    let data=previews.get(p.ref);
    if(data?.id!==p.suggestion){
     data={...await request({...target,op:'rolePreview'}),id:p.suggestion};
     if(previews.size>=120)previews.delete(previews.keys().next().value);
     previews.set(p.ref,data);
    }
    const spellings=[...new Set([data.name,p.hint,...data.aliases].filter(Boolean))];
    const latin=spellings.find(latinName);
    const display=latin||data.name||p.hint||'TMDB #'+data.id;
    searchName=latin||p.name;
    img.alt=display;
    const link=node('a',group(display,data.year||'')+' ↗');
    Object.assign(link,{href:'https://www.themoviedb.org/person/'+data.id,target:'_blank',rel:'noopener noreferrer'});
    names.replaceChildren(link);
    const aliases=spellings.filter(a=>a!==display);
    if(aliases.length){
     const details=node('details');
     details.append(node('summary','Alias · '+aliases.length),node('div',aliases.join(' · ')));
     names.append(details);
    }
    const conflict=p.year&&data.year&&p.year!==data.year;
    if(conflict)out.textContent=tr('Anno diverso','Year mismatch')+' · DVD Profiler '+p.year;
    img.onload=()=>{save.disabled=!!conflict};
    img.onerror=()=>{out.textContent=errors.image};
    img.dataset.path=data.image;
    img.src='https://image.tmdb.org/t/p/w185'+data.image;
   }catch(e){names.textContent=errors[e.message]||labels.privacyError}
  })};
  whenVisible(card,load);
  return row;
 }
 async function savedPage(after=0,q=''){
  const page=await request({op:'review',after,q});
  const filter=node('select');
  filter.add(new Option(tr('Tutti i motivi','All reasons'),''));
  for(const [key,label] of Object.entries(reasons))filter.add(new Option(label,key));
  filter.value=q;
  filter.onchange=()=>run(()=>savedPage(0,filter.value));
  panel.replaceChildren(button('‹ '+title,filmHome),field(tr('Motivo','Reason'),filter));
  for(const p of page.items){
   panel.append(reviewRow(p,group(p.name,p.titles[0],reasonLabel(p.reason),reviewHint(p)),()=>{}));
  }
  if(!page.items.length)panel.append(node('p',tr('Nessuna verifica in questa pagina','No reviews on this page')));
  if(after)panel.append(button(tr('Prima pagina','First page'),()=>savedPage(0,q)));
  if(page.after)panel.append(button(tr('Pagina successiva','Next page'),()=>savedPage(page.after,q)));
  root.scrollTop=0;
 }
 // Only work completed in this session contributes to the estimate.
 function scanClock(counts){
  const label=node('small');
  let elapsed=0,start=null,timer;
  const seconds=()=> (elapsed+(start===null?0:performance.now()-start))/1000;
  function duration(value){
   const n=Math.floor(value),minutes=Math.floor(n/60);
   if(minutes>=60)return Math.floor(minutes/60)+' h '+minutes%60+' min';
   return (minutes?minutes+' min ':'')+n%60+' s';
  }
  function update(){
   const [done,left]=counts(),time=seconds();
   let estimate='';
   if(start!==null&&left>0){
    estimate=done>=5&&time>=5
     ?tr('Tempo residuo stimato ','Estimated remaining ')+duration(Math.ceil(time*left/done))
     :tr('Stima in corso…','Estimating…');
   }
   label.textContent=group(tr('Tempo attivo ','Active time ')+duration(time),estimate);
  }
  function pause(){
   if(start===null)return;
   elapsed+=performance.now()-start;
   start=null;
   clearInterval(timer);
   update();
  }
  function resume(){
   if(start!==null)return;
   start=performance.now();
   timer=setInterval(()=>{if(!root.open||!root.isConnected)pause();else update()},1000);
   update();
  }
  return {label,seconds,update,pause,resume};
 }
 async function deepPeople(scope,minimum){
  if(!confirm(tr('Inviare a TMDB i nomi in sospeso e salvare le foto confermate?','Send pending names to TMDB and save confirmed portraits?')))return;
  let stop=false,paused=false,total=0,skipped=0,checked=0,saved=0,retries=0,deferred=0,consecutive=0;
  let deadline=0,nextStart=0,limit=3,healthy=0,failure=null,inFlight=0;
  const clock=scanClock(()=>{
   const done=checked+skipped+deferred;
   return [done,total-done];
  });
  const waiters=new Set();
  const wake=()=>{for(const resolve of waiters)resolve();waiters.clear()};
  const active=()=>!stop&&!failure&&root.open&&root.isConnected;
  async function ready(){
   if(paused&&active()){
    status.textContent=tr('In pausa','Paused');
    await new Promise(resolve=>waiters.add(resolve));
   }
   return active();
  }
  function paint(){
   const done=checked+skipped+deferred;
   bar.max=total||1;
   bar.value=total?done:1;
   count.textContent=tr('Voci in coda ','Queue ')+done+' / '+total+' · '+(total?Math.floor(done*100/total):100)+'%';
   clock.update();
   const minutes=clock.seconds()/60;
   const rate=minutes>0?checked/minutes:0;
   progress.textContent=group(checked>=3?rate.toFixed(1)+tr(' persone/min',' people/min'):'',tr('Esaminate ','Examined ')+checked,tr('Saltate ','Skipped ')+skipped,tr('Salvate ','Saved ')+saved,
    tr('Tentativi extra ','Retries ')+retries,tr('Rinviate ','Deferred ')+deferred);
  }
  async function recover(values){
   for(let attempt=0;await ready();attempt++){
    while(active()){
     const delay=Math.max(deadline,nextStart)-Date.now();
     // Retries from workers already running must also respect the reduced limit.
     if(delay<=0&&inFlight<limit)break;
     await new Promise(resolve=>setTimeout(resolve,delay>0?Math.min(delay,200):100));
     if(!await ready())return;
    }
    if(!active())return;
    if(values.op==='deep')nextStart=Date.now()+100;
    inFlight++;
    try{return await request(values)}
    catch(e){
     if(e instanceof TypeError||e instanceof SyntaxError)e=Error('hosting');
     if(!['limit','service','connection','dns','connect','transfer','timeout','upstream','hosting'].includes(e.message))throw e;
     const seconds=Math.max(e.delay||0,(e.message==='limit'?15:2)*2**attempt);
     if(attempt>=3||seconds>300){
      if(values.op!=='deep'||e.message==='limit'||e.delay||++consecutive>=3)throw e;
      deferred++;
      paint();
      return null;
     }
     status.textContent=(e.http?'HTTP '+e.http+(e.ref?' #'+e.ref:''):errors[e.message])+' '+tr('Nuovo tentativo tra ','Retry in ')+seconds+' s ('+(attempt+1)+'/3)';
     deadline=Math.max(deadline,Date.now()+seconds*1000);
     limit=1;healthy=0;
     if(active()){retries++;if(total)paint()}
    }finally{inFlight--}
   }
  }
  const pause=node('button',tr('Pausa','Pause')),progress=node('p'),bar=node('progress'),count=node('strong');
  bar.setAttribute('aria-label',tr('Avanzamento ricerca','Search progress'));
  const back=button('‹ '+title,()=>{finish();filmHome()});
  function finish(){clock.pause();stop=true;wake()}
  root.onclose=finish;
  back.hidden=true;
  pause.onclick=()=>{
   paused=!paused;
   back.hidden=!paused;
   pause.textContent=paused?tr('Riprendi','Resume'):tr('Pausa','Pause');
   status.textContent=paused?tr('Pausa dopo la richiesta in corso','Pausing after the current request'):labels.LOADING;
   if(paused)clock.pause();
   else{clock.resume();wake()}
  };
  const outcomes=node('details'),totals=new Map();
  outcomes.hidden=true;
  outcomes.append(node('summary',tr('Motivi foto non salvate','Unsaved portraits by reason')));
  function recordReason(key){
   const item=totals.get(key)??{line:node('p'),count:0};
   if(!totals.has(key)){
    totals.set(key,item);
    outcomes.append(item.line);
   }
   item.line.textContent=group(reasonLabel(key),String(++item.count));
   outcomes.hidden=false;
  }
  panel.replaceChildren(count,bar,clock.label,progress,pause,back,outcomes);
  clock.resume();
  status.textContent=tr('Conteggio delle voci in coda…','Counting queued entries…');
  const filter={op:'review',bulk:1,kind:scope,min:minimum};
  try{
   const snapshot=await recover({...filter,batch:'snapshot'});
   if(!active())return;
   if(!Array.isArray(snapshot.queue))throw Error('service');
   total=snapshot.queue.length;
   paint();
   for(let start=0;start<total&&await ready();start+=60){
    const ids=snapshot.queue.slice(start,start+60);
    const page=await recover({...filter,batch:JSON.stringify(ids)});
    if(!active())return;
    skipped+=ids.length-page.items.length;
    paint();
    let cursor=0;
    async function worker(slot){
     try{
      while(cursor<page.items.length&&await ready()){
       if(slot>=limit||cursor>=page.items.length)return;
       const entry=page.items[cursor++];
       status.textContent=entry.name;
       const reply=await recover({op:'deep',ref:entry.ref});
       if(!active())return;
       if(!reply)continue;
       consecutive=0;
       if(++healthy>=20&&limit<3){limit++;healthy=0}
       if(reply.saved)saved++;
       else if(!reply.skipped)recordReason(reply.reason||'review');
       if(reply.skipped)skipped++;else checked++;
       paint();
      }
     }catch(e){failure??=e;wake()}
    }
    await Promise.all([worker(0),worker(1),worker(2)]);
    if(stop)return;
    if(failure)throw failure;
   }
   if(active())status.textContent=!total?tr('Nessuna voce da esaminare','Nothing queued'):deferred?tr('Ripeti la ricerca per le persone rinviate','Run again for deferred people'):tr('Ricerca completata','Search complete');
  }catch(e){
   if(!stop&&root.open&&root.isConnected)status.textContent=group(errors[e.message]||labels.privacyError,e.http?'HTTP '+e.http:'');
  }finally{clock.pause();pause.remove();back.hidden=false}
 }
 function connectionTest(parent){
  const result=node('p');
  result.setAttribute('role','status');
  parent.append(button(tr('Verifica connessione a TMDB','Test TMDB connection'),async()=>{
   result.textContent=labels.LOADING;
   try{
    const reply=await request({op:'connectionTest'});
    result.textContent=tr('API TMDB raggiungibile. Chiave accettata.','TMDB API reachable. Key accepted.')+' ('+reply.transport+')';
   }catch(e){result.textContent=errors[e.message]||labels.privacyError}
   result.scrollIntoView({block:'nearest'});
  }),result);
 }
 function addCoverage(parent){
  const integer=new Intl.NumberFormat(locale,{useGrouping:'always'});
  const percent=new Intl.NumberFormat(locale,{minimumFractionDigits:1,maximumFractionDigits:1});
  const number=integer.format;
  const ratio=(covered,total)=>group(number(covered)+' / '+number(total),total?percent.format(100*covered/total)+'%':'—');
  const threshold=min=>tr('Almeno ','At least ')+min+tr(' film',' movies');
  const missing=n=>tr('Mancanti ','Missing ')+number(n);
  async function showMissing(kind,band,absent,refresh){
   const previous=Array.from(panel.children),scroll=root.scrollTop;
   const heading=kind==='cast'?labels.CAST:labels.CREDITS;
   const title=node('h3'),rows=node('div'),navigation=node('div');
   const ids=Array.from(absent.keys()).filter(id=>absent.get(id)>=band.min)
    .sort((a,b)=>absent.get(b)-absent.get(a)||a-b);
   const back=button('‹ '+tr('Calcola copertura fotografica','Calculate portrait coverage'),()=>{
    panel.replaceChildren(...previous);root.scrollTop=scroll;
   });
   const updateTitle=()=>title.textContent=group(heading,band.min>1?threshold(band.min):'',missing(band.total-band.covered));
   async function loadPage(offset){
    const page=ids.slice(offset,offset+40);
    const data=await request({op:'list',kind,min:band.min,batch:JSON.stringify(page)});
    const entries=new Map(data.items.map(item=>[item.person,item]));
    rows.replaceChildren();
    for(const id of page){
     const entry=entries.get(id);
     if(!entry||!absent.has(id))continue;
     const row=button(group(entry.name,entry.year||tr('Anno ignoto','Unknown year'),number(entry.total)+tr(' film',' movies')),
      ()=>select(entry,kind,row,undefined,person=>{
       if(!absent.has(person))return;
       const count=absent.get(person);
       absent.delete(person);
       refresh(count);
       updateTitle();
       for(const item of Array.from(rows.children))if(item.dataset.person===String(person))item.remove();
      }));
     row.dataset.person=String(id);
     row.className='photoRow';
     row.append(node('small',entry.titles.join(' · ')));
     rows.append(row);
    }
    if(!rows.childElementCount)rows.append(node('p',tr('Nessun risultato','No results')));
    navigation.replaceChildren();
    if(offset)navigation.append(button('‹ '+tr('Indietro','Previous page'),()=>loadPage(offset-40)));
    if(offset+40<ids.length)navigation.append(button(tr('Pagina successiva','Next page')+' ›',()=>loadPage(offset+40)));
    root.scrollTop=0;
   }
   await loadPage(0);
   updateTitle();
   panel.replaceChildren(back,title,node('small',tr('Correggi nomi, anni e crediti in DVD Profiler. Qui puoi assegnare solo fotografie.','Edit names, years and credits in DVD Profiler. Only photos can be assigned here.')),rows,navigation);
  }
  const report=node('div'),start=node('button',tr('Calcola copertura fotografica','Calculate portrait coverage'));
  report.setAttribute('role','status');
  start.type='button';
  const key='dvdCoverage1:'+location.pathname;
  const restore=node('button');
  restore.type='button';
  let snapshot=null;
  try{
   const saved=JSON.parse(sessionStorage.getItem(key));
   if(saved?.time>Date.now()-7200000&&saved.cast)snapshot=saved;
   else sessionStorage.removeItem(key);
  }catch{}
  function offer(){
   restore.hidden=!snapshot;
   const complete=snapshot?.crew?.after===null;
   restore.textContent=group(complete?tr('Ultima copertura','Last coverage report'):tr('Riprendi','Resume'),
    snapshot?new Date(snapshot.time).toLocaleTimeString(locale,{hour:'2-digit',minute:'2-digit'}):'');
  }
  offer();
  start.onclick=()=>calculate(false);
  restore.onclick=()=>calculate(true);
  async function calculate(resuming){
   if(start.disabled)return;
   if(!resuming){
    snapshot=null;
    try{sessionStorage.removeItem(key)}catch{}
   }
   const state=snapshot||{};
   let lastWrite=0;
   function persist(){
    state.time=Date.now();
    snapshot=state;
    lastWrite=state.time;
    try{sessionStorage.setItem(key,JSON.stringify(state))}catch{}
   }
   start.disabled=true;
   restore.hidden=true;
   const cancel=node('button',tr('Interrompi','Stop'));
   cancel.type='button';
   cancel.onclick=()=>cancel.remove();
   report.replaceChildren(cancel);
   const active=()=>root.open&&cancel.isConnected;
   const ready=[];
   let row,summary='',small=false;
   try{
    for(const kind of ['cast','crew']){
     const prior=state[kind];
     let {after=0,covered=0,total=0}=prior||{};
     summary=kind==='cast'?labels.CAST:labels.CREDITS;
     row=node('p',group(summary,labels.LOADING));
     const details=node('details');
     const absent=new Map(prior?.absent);
     details.append(node('summary',tr('Presenze in collezione','Collection appearances')));
     const bands=[2,5,10,20].map(min=>{
      const line=node('p');
      details.append(line);
      return {min,line,covered:prior?.bands[min].covered||0,total:prior?.bands[min].total||0};
     });
     report.append(row,details);
     function checkpoint(){
      state[kind]={after,covered,total,absent:Array.from(absent),
       bands:Object.fromEntries(bands.map(b=>[b.min,{covered:b.covered,total:b.total}]))};
      persist();
     }
     let dirty=false;
     try{
      while(after!==null){
       let data;
       for(let attempt=0;;attempt++){
        if(!active())return;
        try{
         data=await request({op:'coverage',kind,after,...(small?{batch:'small'}:{})});
         if(!data||!Number.isInteger(data.scanned)||!Number.isInteger(data.covered)||
            data.covered<0||data.covered>data.scanned||
            (data.after!==null&&(!Number.isSafeInteger(data.after)||data.after<=after)))throw new SyntaxError();
         break;
        }catch(e){
         const temporary=e instanceof TypeError||e instanceof SyntaxError||
          (e.message==='hosting'&&(!e.http||e.http===408||e.http>=500));
         if(!temporary||attempt>=2||!active()||e.delay>10)throw e;
         small=true;
         const seconds=Math.max(e.delay||0,2**attempt);
         row.textContent=group(summary,tr('Nuovo tentativo tra ','Retry in ')+seconds+' s');
         await new Promise(resolve=>setTimeout(resolve,seconds*1000));
        }
       }
       if(!active())return;
       for(const [id,count] of data.absent||[])absent.set(id,count);
       for(const band of bands){
        const counts=data.bands?.[band.min];
        if(!counts){details.hidden=true;continue}
        band.total+=counts.scanned;band.covered+=counts.covered;
        band.line.textContent=group(threshold(band.min),ratio(band.covered,band.total),missing(band.total-band.covered));
       }
       covered+=data.covered;total+=data.scanned;after=data.after;
       summary=group(kind==='cast'?labels.CAST:labels.CREDITS,ratio(covered,total));
       row.textContent=group(summary,after?labels.LOADING:missing(total-covered));
       dirty=true;
       if(Date.now()-lastWrite>=5000){checkpoint();dirty=false}
      }
     }finally{if(dirty)checkpoint()}
     const all=[{min:1,line:row,covered,total},...bands];
     function refresh(savedCount=0){
      for(const band of all){
       if(savedCount>=band.min)band.covered++;
       const left=band.total-band.covered;
       const caption=band.min>1?threshold(band.min):(kind==='cast'?labels.CAST:labels.CREDITS);
       band.line.className='coverageRow';
       band.line.replaceChildren(node('span',group(caption,ratio(band.covered,band.total))));
       if(!left||!absent.size){band.line.append(missing(left));continue}
       const open=button(missing(left),()=>showMissing(kind,band,absent,refresh));
       open.className='coverageMissing';
       open.setAttribute('aria-label',group(caption,missing(left)));
       band.line.append(open);
      }
      if(savedCount){covered=all[0].covered;checkpoint()}
     }
     ready.push(refresh);
    }
   }catch(e){
    if(active()){
     const detail=e instanceof SyntaxError?tr('Risposta del sito non valida','Invalid site response'):
      e instanceof TypeError?tr('Errore di rete o richiesta bloccata','Network error or blocked request'):
      errors[e.message]||errors.hosting;
     row.textContent=group(summary,detail,e.http?'HTTP '+e.http:'',e.ref?'#'+e.ref:'');
    }
   }
   finally{
    if(!cancel.isConnected)report.replaceChildren();
    else for(const refresh of ready)refresh();
    cancel.remove();start.disabled=false;
    offer();
    if(report.childElementCount&&snapshot?.crew?.after===null)restore.hidden=true;
   }
  }
  parent.append(start,report,restore);
 }
 function ignoreControl(film){
  const caption=()=>film.ignored?tr('Riammetti nelle scansioni','Include in scans'):tr('Ignora nelle prossime scansioni','Ignore in future scans');
  const toggle=button(caption(),async()=>{
   const result=await request({op:film.ignored?'restoreMovie':'ignoreMovie',film:film.id});
   film.ignored=result.ignored;
   toggle.textContent=caption();
  });
  return toggle;
 }
 function movieLink(film){
  const box=node('details'),input=node('input'),result=node('div');
  const type=node('select'),season=node('input');
  type.add(new Option(tr('Film','Movie'),'movie'));
  type.add(new Option(tr('Serie TV','TV series'),'tv'));
  Object.assign(input,{type:'text',maxLength:500,placeholder:'ID / URL TMDB'});
  Object.assign(season,{type:'text',inputMode:'numeric',maxLength:4});
  const seasonField=field(tr('Stagione (facoltativa)','Season (optional)'),season);
  let revision=0;
  function refresh(){
   revision++;
   result.replaceChildren();
   seasonField.hidden=type.value!=='tv';
  }
  input.oninput=()=>{
   const match=input.value.trim().match(/^https?:\/\/(?:www\.)?themoviedb\.org\/(movie|tv)\/([1-9]\d{0,8})(?:-[^/?#\s]+)?(?:\/season\/(0|[1-9]\d{0,3}))?\/?(?:[?#].*)?$/i);
   if(match&&(!match[3]||match[1].toLowerCase()==='tv')){
    type.value=match[1].toLowerCase();
    input.value=match[2];
    season.value=match[3]||'';
   }
   refresh();
  };
  type.onchange=season.oninput=refresh;
  refresh();
  const check=button(tr('Verifica ID','Check ID'),async()=>{
   result.replaceChildren();
   const version=revision,candidate=input.value.trim(),number=type.value==='tv'?season.value.trim():'';
   if(!/^[1-9][0-9]{0,8}$/.test(candidate)||number&&!/^(0|[1-9]\d{0,3})$/.test(number))return tr('ID, URL o stagione non validi.','Invalid ID, URL or season.');
   const target={film:film.id,candidate,media:type.value+(number?'/'+number:'')};
   const data=await request({...target,op:'previewMovie'});
   if(version!==revision)return;
   const title=group(type.selectedOptions[0].text,number,data.title,data.original!==data.title?data.original:'',data.date);
   const link=node('a',title+' ↗');
   Object.assign(link,{href:'https://www.themoviedb.org/'+type.value+'/'+candidate+(number?'/season/'+number:''),target:'_blank',rel:'noopener noreferrer'});
   const apply=button(tr('Conferma associazione','Confirm match'),async()=>{
    if(!confirm(group(film.title,film.id)+' → '+title+' (#'+candidate+')?'))return;
    await request({...target,op:'linkMovie',ticket:data.ticket});
    result.replaceChildren(node('p',tr('Associazione salvata. Ripeti la scansione.','Match saved. Scan again.')));
   });
   result.append(link,node('p',data.current?tr('ID precedente ','Previous ID ')+data.currentMedia+' #'+data.current:''),apply);
  });
  box.append(node('summary',tr('Associa tramite TMDB','Link via TMDB')),field('TMDB',type),field('ID / URL TMDB',input),seasonField,check,result);
  return box;
 }
 function readBaseline(){
  try{
   const data=JSON.parse(localStorage.getItem(resumeKey+'.baseline'));
   if(Array.isArray(data)&&data.every(value=>/^[a-f0-9]{64}$/.test(value)))return new Set(data);
  }catch{}
  return null;
 }
 function saveBaseline(stamps){
  if(!stamps.every(value=>/^[a-f0-9]{64}$/.test(value)))throw Error('service');
  try{
   localStorage.setItem(resumeKey+'.baseline',JSON.stringify(stamps));
   localStorage.removeItem(resumeKey+'.delta');
  }catch{throw Error('baseline')}
 }
 function filmHome(){
  panel.replaceChildren();
  status.textContent='';
  const form=node('form'),query=node('input'),hits=node('div');
  Object.assign(query,{type:'search',required:true,maxLength:100,placeholder:tr('Titolo o titolo originale','Title or original title')});
  form.append(field(tr('Singolo film','Single movie'),query),node('button',tr('Cerca in collezione','Search collection')));
  const start=node('button',tr('Scarica le foto mancanti di cast e troupe per tutti i film','Entire collection · Cast and crew'),'primary');
  start.onclick=()=>filmBatch(null,0);
  const collection=photoSection(tr('Scansione della collezione','Collection scan'));
  const movies=photoSection(tr('Ricerca per film','Search by movie'));
  const frequent=photoSection(tr('Ricerca prioritaria','Priority search'));
  const pending=photoSection(tr('Ricerca approfondita','Deep search'));
  const review=photoSection(tr('Verifica e caricamento manuale','Review and manual upload'));
  collection.append(start);
  const previous=readBaseline();
  if(previous){
   let next=0;
   try{next=Number(localStorage.getItem(resumeKey+'.delta'))}catch{}
   const delta=node('button',tr('Solo film nuovi o modificati','New or changed movies only'));
   if(Number.isSafeInteger(next)&&next>0)delta.textContent+=' · '+tr('Riprendi dal film ','Resume at movie ')+(next+1);
   else next=0;
   delta.onclick=()=>filmBatch(null,next,false,null,previous);
   collection.append(delta);
  }else collection.append(button(tr('Usa la collezione attuale come base','Use current collection as baseline'),async()=>{
   if(!confirm(tr('Considerare i film attuali già esaminati in questo browser senza scaricare foto?','Mark current movies as scanned in this browser without downloading photos?')))return;
   const result=await request({op:'films',bulk:1});
   saveBaseline(result.items.map(f=>f.stamp));
   filmHome();
  }));
  movies.append(form,hits);
  const ignored=node('div');
  const ignoredButton=button(tr('Profili ignorati','Ignored profiles'),async()=>{
   const {items}=await request({op:'ignoredMovies'});
   hits.replaceChildren();
   ignored.replaceChildren();
   if(!items.length)ignored.append(node('p',tr('Nessun risultato','No results')));
   for(const film of items)ignored.append(node('p',group(film.title,film.productionyear,film.id)),ignoreControl(film));
  });
  const retry=node('button',tr('Cerca di nuovo i film non riconosciuti da TMDB','Retry unidentified movies'));
  retry.onclick=()=>filmBatch(null,0,true);
  movies.append(retry);
  try{
   const keys=JSON.parse(localStorage.getItem(resumeKey+'.deep.keys'));
   const next=Number(localStorage.getItem(resumeKey+'.deep'));
   if(Array.isArray(keys)&&Number.isSafeInteger(next)&&next>=0&&next<keys.length&&
      keys.every(key=>typeof key==='string'&&/^[a-f0-9]{64}$/.test(key))){
    movies.append(button(tr('Riprendi film non riconosciuti','Resume unidentified movies')+' · '+next+' / '+keys.length,
     ()=>filmBatch(null,0,true,keys.slice(next))));
   }
  }catch{}
  const priority=node('button',tr('Cerca foto mancanti · Cast e Credits con almeno 5 presenze','Find missing portraits · Cast and crew with 5+ appearances'));
  priority.onclick=()=>deepPeople('priority',5);
  frequent.append(priority);
  const deep=node('button',tr('Cerca su TMDB i nomi rimasti senza foto','Deep search by person'));
  const scope=node('select');
  scope.add(new Option(tr('Attori e registi','Cast and directors'),'leads'));
  scope.add(new Option(tr('Tutto il cast e la troupe','All cast and crew'),'all'));
  const minimum=node('select');
  minimum.add(new Option(tr('Tutti, anche con un solo film','Everyone, including single credits'),'1'));
  for(const n of [2,3,5,10])minimum.add(new Option(tr('Almeno ','At least ')+n+tr(' film',' movies'),String(n)));
  deep.onclick=()=>deepPeople(scope.value,minimum.value);
  review.append(button(tr('Controlla le foto da associare a mano','Saved reviews'),()=>savedPage()));
  pending.append(field(tr('Chi includere nella ricerca per nome','Deep search'),scope),field(tr('Presenze in collezione','Collection appearances'),minimum),deep);
  let checkpoint=0;
  try{checkpoint=Number(localStorage.getItem(resumeKey))}catch{}
  if(Number.isSafeInteger(checkpoint)&&checkpoint>0){
   const resume=node('button',tr('Riprendi dal film ','Resume at movie ')+(checkpoint+1));
   resume.onclick=()=>filmBatch(null,checkpoint);
   collection.append(resume);
  }
  movies.append(ignoredButton,ignored);
  review.append(button(tr('Cerca una persona o carica una foto','Search by person'),()=>panel.replaceChildren(list)));
  panel.append(collection,movies,frequent,pending,review);
  photoTools(panel);
  root.scrollTop=0;
  form.onsubmit=e=>{
   e.preventDefault();
   run(async()=>{
    const {items}=await request({op:'films',q:query.value.trim()});
    ignored.replaceChildren();
    hits.replaceChildren();
    if(!items.length)return tr('Nessun titolo trovato','No title found');
    for(const film of items){
     const choice=node('button',group(film.title,film.productionyear,film.id));
     choice.onclick=()=>filmBatch(film,0);
     hits.append(choice,movieLink(film));
     if(film.container)hits.append(node('small',tr('Contenitore escluso automaticamente','Container automatically skipped')));
     if(!film.container||film.ignored)hits.append(ignoreControl(film));
    }
   });
  };
 }
 function filmBatch(single,offset,deepMovies=false,remaining=null,previous=null){
  const checkpointKey=deepMovies?resumeKey+'.deep':previous?resumeKey+'.delta':resumeKey;
  let stamps=null;
  if(!confirm(tr('Inviare a TMDB titoli e anni dei film con foto mancanti e scaricare i ritratti riconosciuti?','Send titles and years for movies missing portraits to TMDB and download matching portraits?')))return;
  const progress=node('progress'),summary=node('p'),current=node('p'),pause=node('button'),review=node('div');
  const back=button(tr('Torna alla ricerca','Back to search'),filmHome);
  const clock=scanClock(()=>[completed,(films?.length??0)-offset]);
  panel.replaceChildren(progress,summary,clock.label,current,pause,back,review);
  let films=single?[single]:null,paused=false,running=false,done=false,saved=0;
  let exclusions='',lastIssue='',retries=0,waitUntil=0,filmMs=0,photoMs=0,skipped=0,hits=0,remote=0,completed=0;
  const timing={image:0,metadata:0,write:0,php:0,auth:0,startup:0,sql:0,sqlCount:0};
  const stats=node('small');
  const diagnostics=node('details');
  diagnostics.append(node('summary',tr('Dettagli tecnici','Technical details')),stats);
  current.after(diagnostics);
  const savedRefs=new Set();
  const rows=new Map(),unmatched=new Set();
  const groups={review:tr('Da verificare','Review'),noPhoto:tr('Profilo TMDB senza fotografia','No TMDB photo'),
   unlisted:tr('Nome non trovato nei crediti','No credit match'),movie:tr('Film non riconosciuti','Unmatched films')};
  const buckets={};
  for(const [key,label] of Object.entries(groups)){
   const box=node('details'),head=node('summary'),body=node('div');
   box.append(head,body);review.append(box);
   const bucket={box,head,body,label,entries:new Map(),limit:60};
   buckets[key]=bucket;
   if(key!=='movie')box.ontoggle=()=>render(bucket);
  }
  function paint(){
   clock.update();
   const seconds=clock.seconds();
   const rate=seconds>0?60*completed/seconds:0;
   stats.textContent=group(tr('Ricerche TMDB ','TMDB lookups ')+remote,tr('Riutilizzate ','Reused ')+hits,tr('Film senza ricerche ','Films skipped ')+skipped,
    tr('Tentativi extra ','Retries ')+retries,tr('Tempi cumulativi delle richieste parallele','Cumulative parallel request times'),tr('Ricerche ','Lookups ')+(filmMs/1000).toFixed(1)+' s',
    tr('Foto ','Photos ')+(photoMs/1000).toFixed(1)+' s',lastIssue);
   if(timing.php){
    const sec=value=>(Math.max(0,value)/1000).toFixed(1)+' s';
    stats.append(node('br'),group(tr('Download JPEG ','JPEG downloads ')+sec(timing.image),
     tr('Dati persona ','Person details ')+sec(timing.metadata),tr('Scrittura ','Writing ')+sec(timing.write),
     tr('Avvio PHP ','Startup ')+sec(timing.startup),tr('Autenticazione ','Authentication ')+sec(timing.auth),
     tr('SQL foto ','Photo SQL ')+sec(timing.sql),tr('Query totali ','Total queries ')+timing.sqlCount,
     tr('Altro PHP ','Other PHP ')+sec(timing.php-timing.image-timing.metadata-timing.write-timing.startup-timing.auth-timing.sql),
     tr('Attesa esterna a PHP ','Outside PHP ')+sec(photoMs-timing.php)));
   }
   progress.max=films?.length||1;
   progress.value=offset;
   summary.textContent=group(rate?rate.toFixed(1)+tr(' film/min',' movies/min'):'',tr('Film ','Movies ')+offset+' / '+(films?.length??'…')+(films?.length?' ('+Math.floor(offset*100/films.length)+'%)':''),tr('Salvate ','Saved ')+saved,exclusions);
   for(const bucket of Object.values(buckets)){
    const {box,head,body,label,entries}=bucket;
    const count=bucket===buckets.movie?body.childElementCount:entries.size;
    box.hidden=!count;
    head.textContent=label+' · '+count;
    if(!running&&box.open&&bucket!==buckets.movie)render(bucket);
   }
   pause.textContent=running?tr('Pausa','Pause'):tr('Riprendi','Resume');
   pause.hidden=done;
   pause.disabled=running&&paused;
   back.hidden=review.inert=running;
  }
  function render(bucket){
   const {box,body,entries,limit}=bucket;
   body.replaceChildren();
   if(!box.open||running)return;
   for(const {p,reason} of entries.values()){
    body.append(reviewRow(p,group(p.name,p.titles[0],reason),wasSaved=>{
     if(wasSaved){savedRefs.add(p.ref);saved++}
     clearRow(p);
     paint();
    }));
    if(body.childElementCount===limit)break;
   }
   if(entries.size>limit)body.append(button(tr('Mostra altri','Show more'),()=>{bucket.limit+=60;render(bucket)}));
  }
  function clearRow(p){
   rows.get(p.ref)?.entries.delete(p.ref);rows.delete(p.ref);
  }
  function check(p,reason,state='review'){
   if(rows.has(p.ref)&&state!=='review')return;
   clearRow(p);
   rows.set(p.ref,buckets[state]);
   buckets[state].entries.set(p.ref,{p,reason});
  }
  function singleIssue(film,items){
   if(unmatched.has(film.id))return;
   unmatched.add(film.id);
   const box=node('details');
   box.append(node('summary',group(film.title,film.productionyear)));
   box.ontoggle=()=>{
    if(!box.open||box.childElementCount>1)return;
    box.append(movieLink(film),ignoreControl(film));
    for(const p of items){
     if(savedRefs.has(p.ref))continue;
     const row=button(p.name,()=>select(p,p.kind,row,()=>{savedRefs.add(p.ref);clearRow(p);saved++;paint()}));
     box.append(row);
    }
   };
   buckets.movie.body.append(box);
  }
  async function process(){
   clock.resume();
   running=true;paused=false;status.textContent='';paint();
   // Only prepare future films. Commit photos and checkpoints in catalogue order.
   const prepared=new Map(),waiting=[];
   let active=0,blocked=null;
   async function recover(values){
    const completedItems=[];
    let batch=values.op==='portraits'?JSON.parse(values.batch):null;
    for(let attempt=0;;attempt++){
     while(Date.now()<waitUntil){
      if(paused||blocked||!root.open||!root.isConnected)return null;
      await new Promise(resolve=>setTimeout(resolve,Math.min(250,waitUntil-Date.now())));
     }
     if(paused||blocked||!root.open||!root.isConnected)return null;
     const begin=performance.now();
     try{
      const data=await request(batch?{...values,batch:JSON.stringify(batch)}:values);
      if(!batch)return data;
      if(data.timing)for(const key of Object.keys(timing))timing[key]+=data.timing[key]||0;
      const failed=data.items.findIndex(r=>['limit','service','connection','dns','connect','transfer','timeout','upstream'].includes(r.error));
      if(failed<0)return {items:completedItems.concat(data.items)};
      completedItems.push(...data.items.slice(0,failed));
      batch=batch.slice(failed);
      throw Object.assign(Error(data.items[failed].error),{delay:data.delay});
     }catch(error){
      let detail=error.http?'HTTP '+error.http+(error.ref?' #'+error.ref:''):errors[error.message];
      if(error instanceof TypeError || error instanceof SyntaxError){
       detail=error instanceof SyntaxError?tr('Risposta del sito non valida','Invalid site response'):tr('Errore di rete o richiesta bloccata','Network error or blocked request');
       error=Error('hosting');
      }
      if(!['limit','service','connection','dns','connect','transfer','timeout','upstream','hosting'].includes(error.message))throw error;
      lastIssue=tr('Ultimo errore — ','Last error — ')+detail+' ('+values.op+')';
      const seconds=Math.max(error.delay||0,(error.message==='limit'?15:2)*2**attempt);
      if(attempt>=3 || seconds>300)throw error;
      waitUntil=Math.max(waitUntil,Date.now()+seconds*1000);
      retries++;
      status.textContent=detail+' '+tr('Nuovo tentativo tra ','Retry in ')+seconds+' s ('+(attempt+1)+'/3)';
     }finally{
      if(batch)photoMs+=performance.now()-begin;
      else filmMs+=performance.now()-begin;
      if(Date.now()>=waitUntil&&!blocked&&!paused)status.textContent='';
     }
    }
   }
   async function limited(values){
    if(active===3)await new Promise(resolve=>waiting.push(resolve));
    else active++;
    try{
     if(blocked)throw blocked;
     if(paused||!root.open||!root.isConnected)return null;
     return await recover(values);
    }catch(error){
     if(['film','deepFilm'].includes(values.op)&&error.message==='missingRecord')return {items:[],missingRecord:true};
     blocked=error;throw error;
    }
    finally{if(waiting.length)waiting.shift()();else active--}
   }
   let inventory=[],base=offset;
   function ready(i){
    const missing=inventory[i-base];
    return missing && missing.every(ref=>savedRefs.has(ref));
   }
   function prepare(){
    for(let i=offset;i<Math.min(offset+3,films.length);i++){
     if(!single && i>=base+inventory.length)break;
     if(prepared.has(i)||ready(i))continue;
     const options={op:deepMovies?'deepFilm':'film',film:films[i].id,bulk:single?0:1};
     if(!single){
      const refs=inventory[i-base].filter(ref=>!savedRefs.has(ref));
      if(refs.length<=60)options.batch=JSON.stringify(refs);
     }
     prepared.set(i,limited(options).catch(error=>({error})));
    }
   }
   try{
    if(!films){
     const result=await limited({op:deepMovies?'deepFilms':'films',bulk:deepMovies?0:1,resume:remaining?1:0});
     if(!result)return;
     films=result.items;
     if(!deepMovies){
      stamps=films.map(f=>f.stamp);
      if(previous)films=films.filter(f=>!previous.has(f.stamp));
     }
     const pending=remaining?new Set(remaining):null;
     const skippedProfiles=Object.entries(result.excluded||{}).filter(([key])=>!pending||pending.has(key));
     const manual=skippedProfiles.filter(([,reason])=>reason==='manual').length;
     const boxes=skippedProfiles.length-manual;
     exclusions=group(manual?tr('Profili ignorati','Ignored profiles')+' '+manual:'',
      boxes?tr('Cofanetti esclusi','Skipped containers')+' '+boxes:'');
     if(pending){
      films=films.filter(f=>pending.has(f.resumeKey));
     }
     try{
      if(deepMovies){
       localStorage.removeItem(checkpointKey+'.keys');
       localStorage.setItem(checkpointKey,'0');
       localStorage.setItem(checkpointKey+'.keys',JSON.stringify(films.map(f=>f.resumeKey)));
      }
      if(offset && localStorage.getItem(checkpointKey+'.version')!==result.version)offset=0;
      localStorage.setItem(checkpointKey,String(offset));
      localStorage.setItem(checkpointKey+'.version',result.version);
     }catch{offset=0}
    }
    if(offset>films.length)offset=0;
    while(offset<films.length&&!paused&&root.open&&root.isConnected){
     const film=films[offset];
     if(!single && offset>=base+inventory.length){
      base=offset;
      const batch=films.slice(base,base+32).map(f=>String(f.id));
      const result=await limited({op:'inventory',batch:JSON.stringify(batch)});
      if(!result||paused||!root.open||!root.isConnected)break;
      if(result.items.length!==batch.length)throw Error('service');
      inventory=result.items;
     }
     if(ready(offset)&&!prepared.has(offset)){
      skipped++;completed++;offset++;
      try{localStorage.setItem(checkpointKey,String(offset))}catch{}
      paint();
      continue;
     }
     current.textContent=film.title;
     prepare();
     const data=await prepared.get(offset);
     if(blocked||data?.error)throw blocked||data.error;
     if(!data||paused||!root.open||!root.isConnected)break;
     hits+=data.hits||0;
     remote+=data.requests||0;
     data.items=data.items.filter(p=>!savedRefs.has(p.ref));
     const jobs=[];
     if(data.unmatched||data.missingRecord)singleIssue(film,data.items);
     else for(const p of data.items){
      if(p.ticket)jobs.push(p);
      else check(p,group(reasonLabel(p.reason),reviewHint(p)),p.state);
     }
     const jobCount=jobs.length;
     let processed=0;
     const errorsForRow=['missingImage','missingRecord','review','filename','ambiguous','image','birth'];
     async function worker(){
      while(jobs.length&&!paused&&root.open&&root.isConnected){
       const chunk=jobs.splice(0,4);
       const batch=chunk.map(({kind,person,ref,candidate,image,ticket})=>({kind,person,ref,candidate,image,ticket}));
       try{
        const reply=await limited({op:'portraits',film:film.id,batch:JSON.stringify(batch)});
        if(!reply)return;
        for(const [i,result] of reply.items.entries()){
         const p=chunk[i];
         if(result.saved){
          savedRefs.add(p.ref);clearRow(p);saved++;
          if(!result.linked)throw Error('storage');
         }else if(['changed','exists'].includes(result.error))clearRow(p);
         else if(errorsForRow.includes(result.error))check(p,result.error==='birth'?tr('Anno diverso','Year mismatch'):errors[result.error]);
         else throw Error(result.error);
         processed++;
        }
        if(reply.items.length!==chunk.length)throw Error('service');
        current.textContent=group(film.title,processed+' / '+jobCount);
        paint();
       }catch(e){paused=true;throw e}
      }
     }
     const outcomes=await Promise.allSettled([worker(),worker(),worker()]);
     const failed=outcomes.find(r=>r.status==='rejected');
     if(failed)throw failed.reason;
     if(paused||!root.open||!root.isConnected)break;
     prepared.delete(offset);
     completed++;offset++;
     if(!single)try{localStorage.setItem(checkpointKey,String(offset))}catch{}
     paint();
    }
    done=offset===films.length;
    if(done){
     if(stamps)saveBaseline(stamps);
     current.textContent=previous&&!films.length?tr('Nessun film nuovo o modificato','No new or changed movies'):tr('Scansione completata','Scan complete');
     if(!single)try{
      if(deepMovies)localStorage.removeItem(checkpointKey+'.keys');
      localStorage.removeItem(checkpointKey);
      localStorage.removeItem(checkpointKey+'.version');
     }catch{}
    }
   }catch(e){status.textContent=errors[e.message]||labels.privacyError}
   finally{
    await Promise.allSettled(prepared.values());
    clock.pause();
    running=false;paint();
   }
  }
  pause.onclick=()=>{if(running){paused=true;clock.pause();paint()}else process()};
  root.onclose=()=>{paused=true;clock.pause()};
  process();
 }
 const resumeKey='dvdPhotos12:'+location.pathname;
 if($('photoScript').dataset.bulk==='1'){
  list.prepend(button('‹ '+tr('Ricerca per film','Search by movie'),filmHome));
  filmHome();
 }else{panel.append(list);photoTools(list)}
 function batch(filter){
  if(!confirm(tr('Inviare a TMDB i nomi senza foto e scaricare le corrispondenze affidabili?','Send missing names to TMDB and download confident matches?')))return;
  const pause=node('button'),bar=node('progress'),summary=node('p'),review=node('div');
  const reasons={
   multiple:tr('Più candidati','Multiple candidates'),birth:tr('Anno di nascita diverso','Birth year mismatch'),
   spelling:tr('Il nome e gli alias TMDB non coincidono','Name mismatch'),credits:tr('Film, anno o gruppo non confermati','Title, year or group unconfirmed'),
   review:tr('Conferma necessaria','Confirmation needed'),none:tr('Foto non trovata','Photo not found'),
   ambiguous:tr('Omonimi in collezione','Local namesakes'),filename:errors.filename,changed:errors.changed
  };
  const pending=[];
  let total=0,after=0,scanned=0,present=0,saved=0,none=0,checked=0,paused=false,running=false,complete=false;
  const retry=button(tr('Torna ai filtri','Back to filters'),()=>load());
  pause.type='button';
  const clock=scanClock(()=>[checked+present,total-checked-present]);
  panel.replaceChildren(bar,summary,clock.label,pause,retry,review);
  function paint(){
   clock.update();
   bar.max=Math.max(total,scanned,1);
   bar.value=checked+present;
   summary.textContent=[
    tr('Esaminate','Scanned')+' '+(checked+present)+' / '+(total||scanned),tr('Presenti','Existing')+' '+present,
    tr('Salvate','Saved')+' '+saved,tr('Da verificare','Review')+' '+(review.childElementCount-none),
    tr('Non trovate','Missing')+' '+none
   ].join(' · ');
   pause.textContent=paused?tr('Riprendi','Resume'):tr('Pausa','Pause');
   pause.hidden=complete;
   retry.hidden=!complete&&!paused;
   review.inert=running;
  }
  async function process(){
   clock.resume();
   running=true;
   paused=false;
   status.textContent='';
   paint();
   try{
    while(!paused&&root.isConnected&&root.open){
     if(!pending.length){
      if(after===null){complete=true;break}
      const page=await request({...filter,op:'list',after,bulk:1});
      if(page.total!=null)total=page.total;
      pending.push(...page.items);
      after=page.after;
      scanned+=page.scanned;
      present+=page.scanned-page.items.length;
      paint();
      continue;
     }
     const started=performance.now();
     const pair=pending.splice(0,2);
     const outcomes=await Promise.allSettled(pair.map(entry=>
      request({kind:filter.kind,person:entry.person,ref:entry.ref,op:'auto'})));
     let failure;
     for(const [i,outcome] of outcomes.entries()){
      const entry=pair[i];
      if(outcome.status==='fulfilled'){
       saved++;
       if(!outcome.value.linked)failure=Error('storage');
      }else{
       const e=outcome.reason;
       if(!Object.hasOwn(reasons,e.message)){
        pending.unshift(entry);
        failure=e;
        continue;
       }
       const absent=e.message==='none';
       if(absent)none++;
       const row=button(entry.name+' · '+reasons[e.message],
        ()=>select(entry,filter.kind,row,()=>{if(absent)none--;saved++;paint()}));
       row.className='photoRow';
       review.append(row);
      }
      checked++;
     }
     paint();
     if(failure)throw failure;
     if(pending.length || after!==null)await new Promise(resolve=>setTimeout(resolve,Math.max(0,600-performance.now()+started)));
    }
   }catch(e){status.textContent=errors[e.message]||labels.privacyError}
   finally{clock.pause();running=false;paused=!complete;pause.disabled=false;paint()}
  }
  pause.onclick=()=>{
   if(running){paused=true;clock.pause();pause.disabled=true}
   else process();
  };
  root.onclose=()=>{paused=true;clock.pause()};
  process();
 }
 function select(entry,groupName,row,onSaved,onAssigned){
  const previous=Array.from(panel.children),scroll=root.scrollTop;
  const target={kind:groupName,person:entry.person,ref:entry.ref};
  const form=node('form'),input=node('input'),choices=node('div');
  Object.assign(input,{type:'search',value:entry.hint||entry.name,required:true,maxLength:100});
  form.append(field(tr('Nome da cercare su TMDB','Search name on TMDB'),input),
   node('button',tr('Cerca su TMDB','Search TMDB'),'primary'));
  const file=node('input'),preview=node('canvas'),upload=node('details');
  Object.assign(file,{type:'file',accept:'image/jpeg,image/png,image/webp'});
  preview.hidden=true;
  function saveAction(label,prepare){
   const action=button(label,async()=>{
    const output=node('div',null,'photoOutcome');
    output.setAttribute('role','status');
    if(action.nextElementSibling?.classList.contains('photoOutcome'))action.nextElementSibling.remove();
    action.after(output);
    const show=message=>{
     output.textContent=message;
     output.scrollIntoView({block:'nearest'});
    };
    const failure=e=>errors[e.message]||labels.privacyError;
    function saved(reply,ref,person=entry.person){
     if(!reply.saved)throw Error('changed');
     if(onAssigned)onAssigned(Number(person));
     if(ref===entry.ref){
      row.remove();
      if(onSaved)onSaved();
      action.disabled=true;
     }
     return tr('Salvata ','Saved ')+(reply.path||reply.saved)+(reply.linked===false?' · '+errors.storage:'');
    }
    try{
     const values=await prepare();
     if(!values)return;
     show(labels.LOADING);
     const reply=await request(values);
     if(!reply.namesakes){show(saved(reply,entry.ref));return}
     show(tr('Foto non salvata. Seleziona solo i profili della stessa persona.','Photo not saved. Select only profiles of the same person.'));
     if(locale.startsWith('it')&&reply.namesakes.some(p=>!p.year)&&reply.namesakes.some(p=>p.year)){
      output.append(node('p','Lo stesso nome compare con e senza anno di nascita. Confronta i film prima di assegnare la foto. Per correggere i dati usa DVD Profiler.'));
     }
     const selections=[];
     for(const person of reply.namesakes){
      const box=node('input'),line=node('label'),titles=node('details');
      box.type='checkbox';
      line.append(box,group(person.name,person.year||tr('Anno ignoto','Unknown year'),'#'+person.person));
      titles.append(node('summary',group(tr('Film','Movies'),person.titles.length,person.titles[0])));
      for(const film of person.titles.slice(1))titles.append(node('div',film));
      output.append(line,titles);
      selections.push({box,person});
     }
     const report=node('div');
     const apply=button(tr('Associa ai profili selezionati','Assign to selected profiles'),async()=>{
      const selected=selections.filter(x=>x.box.checked&&!x.box.disabled);
      if(!selected.length){report.append(node('p',tr('Seleziona almeno un profilo.','Select at least one profile.')));return}
      for(const {box,person} of selected){
       let message;
       try{
        const result=await request({...values,person:person.person,ref:person.ref,batch:person.signature});
        message=saved(result,person.ref,person.person);
        box.disabled=true;
       }catch(e){message=failure(e)}
       report.append(node('p','#'+person.person+' · '+message));
      }
      report.scrollIntoView({block:'nearest'});
     });
     output.append(apply,report);
     action.scrollIntoView({block:'center'});
    }catch(e){show(failure(e))}
   });
   return action;
  }
  const saveFile=saveAction(entry.url?tr('Sostituisci foto','Replace portrait'):tr('Salva fotografia','Save portrait'),async()=>{
   if(entry.url&&!confirm(tr('Sostituire la foto per tutti i film di questo profilo? ','Replace the portrait for all movies of this profile? ')+entry.name))return;
   const jpeg=await new Promise(resolve=>preview.toBlob(resolve,'image/jpeg',0.94));
   if(!jpeg||jpeg.type!=='image/jpeg'||jpeg.size>2097152)throw Error('image');
   return {...target,op:entry.url?'replace':'upload',portrait:jpeg};
  });
  saveFile.hidden=true;
  saveFile.className='primary';
  file.onchange=()=>{
   upload.querySelector('.photoOutcome')?.remove();
   const source=file.files[0];
   saveFile.hidden=preview.hidden=true;
   if(!source)return;
   run(async()=>{
    const invalid=tr('Scegli un JPEG, PNG o WebP valido entro 12 MB.','Choose a valid JPEG, PNG or WebP up to 12 MB.');
    if(source.size>12*1024*1024||!['image/jpeg','image/png','image/webp'].includes(source.type))return invalid;
    const img=new Image(),url=URL.createObjectURL(source);
    try{
     img.src=url;
     await img.decode();
     const scale=Math.min(1,632/Math.max(img.naturalWidth,img.naturalHeight));
     preview.width=Math.max(1,Math.round(img.naturalWidth*scale));
     preview.height=Math.max(1,Math.round(img.naturalHeight*scale));
     const ctx=preview.getContext('2d');
     ctx.fillStyle='#fff';
     ctx.fillRect(0,0,preview.width,preview.height);
     ctx.drawImage(img,0,0,preview.width,preview.height);
     saveFile.hidden=preview.hidden=false;
    }catch{return invalid}
    finally{URL.revokeObjectURL(url)}
   });
  };
  upload.append(node('summary',tr('Carica foto dal dispositivo','Upload photo from device')),
   field('JPEG · PNG · WebP · 12 MB',file),preview,saveFile);
  panel.replaceChildren(button('‹ '+tr('Elenco','List'),()=>{panel.replaceChildren(...previous);root.scrollTop=scroll}),
   node('h3',entry.filename),node('p',entry.titles.join(' · ')),upload,form,choices);
  if(entry.url){
   const current=node('img');
   Object.assign(current,{src:entry.url+'?v='+entry.ref,alt:entry.name,width:120});
   upload.before(current);
   upload.open=true;
   form.remove();
  }
  root.scrollTop=0;
  form.onsubmit=e=>{
   e.preventDefault();
   run(async()=>{
    choices.replaceChildren();
    const data=await request({...target,op:'search',q:input.value.trim()});
    if(!data.items.length)choices.append(node('p',tr('Nessun risultato','No results')));
    for(const c of data.items){
     const card=node('article'),img=node('img'),info=node('div'),details=node('div');
     img.alt=c.name;
     img.loading='lazy';
     img.referrerPolicy='no-referrer';
     const portrait=c.image?img:node('div',tr('Foto non disponibile','Photo unavailable'),'photoAbsent');
     if(c.image)img.src='https://image.tmdb.org/t/p/w185'+c.image;
     const link=node('a',c.name+' ↗');
     Object.assign(link,{href:'https://www.themoviedb.org/person/'+c.id,target:'_blank',rel:'noopener noreferrer'});
     const selected={...target,candidate:c.id,image:c.image};
     const inspect=button(tr('Verifica filmografia','Check filmography'),async()=>{
      const check=await request({...selected,op:'inspect'});
      const year=check.year||'—';
      const birth=node('strong',tr('Anno di nascita ','Birth year ')+year);
      if(entry.year&&check.year&&+year!==entry.year)birth.append(' ≠ '+entry.year);
      const matches=node('div',tr('Titoli in comune','Matching titles')+' · '+check.matches.length);
      for(const title of check.matches)matches.append(node('div','✓ '+title));
      if(!c.image){
       const outcome=node('div',null,'photoOutcome');
       outcome.setAttribute('role','status');
       const linkOnly=button(tr('Associa solo ID TMDB','Link TMDB ID only'),async()=>{
        if(!confirm(img.alt+' (TMDB #'+c.id+') → '+entry.name+'?'))return;
        try{
         const reply=await request({...selected,op:'linkPerson',ticket:check.ticket});
         if(!reply.linked)throw Error('storage');
         outcome.textContent=tr('ID associato. Nessuna foto salvata.','ID linked. No photo saved.')+' #'+c.id;
         linkOnly.disabled=true;
        }catch(e){outcome.textContent=errors[e.message]||labels.privacyError}
       });
       linkOnly.className='primary';
       linkOnly.disabled=!check.ticket||!!(entry.year&&check.year&&+check.year!==entry.year);
       const local=button(tr('Carica foto dal dispositivo','Upload photo from device'),()=>{
        upload.open=true;
        upload.scrollIntoView({block:'center'});
       });
       details.replaceChildren(birth,matches,linkOnly,local,outcome);
       details.scrollIntoView({block:'nearest'});
       return;
      }
      const save=saveAction(tr('Scarica e associa','Download and assign'),async()=>{
       if(!img.naturalWidth)throw Error('image');
       if(!confirm(img.alt+' (TMDB #'+c.id+') → '+entry.filename+'?'))return;
       return {...selected,op:'save'};
      });
      save.className='primary';
      details.replaceChildren(birth,matches,save);
      details.scrollIntoView({block:'nearest'});
     });
     const aliases=node('details');
     info.append(link,aliases,node('div',c.known.join(' · ')),inspect,details);
     card.append(portrait,info);
     choices.append(card);
     searchName(c,selected,card,img,link,aliases);
    }
   });
  };
 }
}
