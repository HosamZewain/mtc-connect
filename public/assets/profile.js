(()=>{
 const form=document.querySelector('#profile.editor-form');
 if(!form)return;
 function updateLinkType(select){
  const custom=select.closest('.entry').querySelector('[data-link-custom]');
  custom.hidden=select.value!=='Other';
  custom.querySelector('input').disabled=custom.hidden;
 }
 form.addEventListener('change',event=>{
  if(event.target.matches('[data-link-type]'))updateLinkType(event.target);
 });
 window.addEventListener('pageshow',()=>form.querySelectorAll('[data-link-type]').forEach(updateLinkType));
 const cv=form.querySelector('input[name="cv"]');
 if(cv){
  const saved=form.querySelector('a[href^="/profile/files/cv"]');
  const preview=form.querySelector('[data-selected-cv]');
  const remove=form.querySelector('[name="remove_cv"]');
  let url;
  const updatePreview=()=>{
   if(url)URL.revokeObjectURL(url);
   const file=cv.files[0];
   if(saved)saved.hidden=!!file;
   if(remove){
    if(file)remove.checked=false;
    remove.disabled=!!file;
   }
   preview.hidden=true;
   preview.removeAttribute('href');
   if(file && file.type==='application/pdf' && file.size<=5*1024*1024){
    url=URL.createObjectURL(file);
    preview.href=url;
    preview.hidden=false;
   }
  };
  cv.addEventListener('change',updatePreview);
  window.addEventListener('pageshow',updatePreview);
 }
 const phone=form.querySelector('[name="whatsapp"]');
 phone?.addEventListener('blur',()=>{
  const digits=phone.value.replace(/[٠-٩]/g,c=>String(c.charCodeAt(0)-0x660))
   .replace(/[۰-۹]/g,c=>String(c.charCodeAt(0)-0x6f0))
   .replace(/[\s()\-\u200e\u200f\u061c]/g,'');
  const mobile=digits.match(/^(?:(?:\+|00)?20)?0?(1[0125][0-9]{8})$/);
  if(mobile)phone.value='+20'+mobile[1];
 });
 const badge=document.querySelector('#draft-label');
 let dirty=false,submitting=false;
 const mark=()=>{
  if(dirty)return;
  dirty=true;badge.classList.remove('mint');badge.textContent='تغييرات لسه ما اتحفظتش';
 };
 form.addEventListener('input',e=>{if(!e.target.matches('[data-term-search]'))mark()});
 form.addEventListener('change',e=>{if(!e.target.matches('[data-term-search]'))mark()});
 form.addEventListener('click',e=>{if(e.target.closest('[data-remove],[data-add]'))mark()},true);
 form.addEventListener('submit',e=>{
  if(submitting){e.preventDefault();return}
  submitting=true;badge.textContent=e.submitter?.name==='publish_changes'?'جاري تطبيق التعديلات…':'جاري الحفظ…';
 });
 window.addEventListener('beforeunload',e=>{
  if(dirty&&!submitting){e.preventDefault();e.returnValue=''}
 });
 window.addEventListener('pageshow',e=>{if(e.persisted&&submitting)location.reload();submitting=false});
 for(const link of document.querySelectorAll('[data-tab]')){
  link.addEventListener('click',e=>{
   if(!dirty||e.ctrlKey||e.metaKey||e.shiftKey||e.altKey)return;
   e.preventDefault();
   const target=document.createElement('button');
   target.hidden=true;target.name='goto';target.value=link.dataset.tab;
   form.append(target);form.requestSubmit(target);target.remove();
  });
 }
 for(const group of form.querySelectorAll('.term-group')){
  const search=group.querySelector('[data-term-search]');
  const labels=Array.from(group.querySelectorAll('.term-choices label'));
  const summary=group.querySelector('.term-count');
  const counter=()=>{
   const selected=labels.filter(l=>l.querySelector('input').checked).map(l=>l.textContent.trim());
   summary.textContent=selected.length?selected.slice(0,2).join(' · ')+(selected.length>2?' +'+(selected.length-2):''):'اختياري';
   summary.dir=selected.length?'ltr':'rtl';summary.title=selected.join(', ');
   summary.classList.toggle('mint',!!selected.length);summary.classList.toggle('gray',!selected.length);
  };
  group.addEventListener('change',counter);counter();
  search.addEventListener('input',()=>{
   const term=search.value.trim().toLowerCase();
   for(const label of labels)label.hidden=!(label.textContent+' '+label.dataset.alias).toLowerCase().includes(term);
   group.querySelector('.no-terms').hidden=labels.some(l=>!l.hidden);
  });
  search.addEventListener('keydown',e=>{if(e.key==='Enter')e.preventDefault()});
 }
})();
