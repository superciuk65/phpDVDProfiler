'use strict';
const form=document.querySelector('form'),fields=form.elements;
const pages=[...form.querySelectorAll('section')],footer=form.querySelector('footer');
const next=document.querySelector('#next'),prev=document.querySelector('#prev');
const error=document.querySelector('#error'),it=document.documentElement.lang==='it';
let step=0;
function show(index){
 step=index;
 pages.forEach((page,i)=>{
  page.hidden=i!==step;
  page.querySelectorAll('input,select').forEach(el=>el.disabled=page.hidden);
 });
 prev.hidden=!step;
 footer.hidden=step===4;
 next.textContent=[next.dataset.next,next.dataset.check,next.dataset.next,next.dataset.install][step]||'';
 form.querySelector('progress').value=Math.min(step+1,4);
 error.textContent='';
 fields.confirm.checked=false;
 document.querySelector('#target').textContent=fields.dbname.value+' @ '+fields.dbhost.value+':'+fields.dbport.value;
 if(step===4)form.reset();
 if(step)pages[step].querySelector('input,a')?.focus();
}
prev.onclick=()=>show(step-1);
form.onsubmit=async e=>{
 e.preventDefault();
 if(next.disabled||step===4)return;
 if(step===2 && fields.password.value!==fields.repeat.value){
  error.textContent=it?'Le password non coincidono.':'Passwords differ.';
  return;
 }
 if(step!==1&&step!==3){show(step+1);return}
 const body=new FormData();
 for(const field of fields){
  if(field.name && (step===3||field.name.startsWith('db')||field.name==='csrf'))
   body.set(field.name,field.value);
 }
 body.set('step',step===1?'check':'install');
 next.disabled=prev.disabled=true;
 form.inert=true;
 error.textContent='';
 try{
  const response=await fetch(location.href,{method:'POST',body,redirect:'error'});
  const text=await response.text();
  if(response.ok && text==='OK')show(step+1);
  else if(!response.ok && response.headers.get('Content-Type')?.startsWith('text/plain'))error.textContent=text;
  else throw Error();
 }catch{
  error.textContent=it?'Risposta non disponibile. Verifica lo stato prima di riprovare.':'No response. Check installation status before retrying.';
 }finally{
  form.inert=false;
  next.disabled=prev.disabled=false;
 }
};
show(0);
