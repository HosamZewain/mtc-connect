(()=>{
 const opener=document.querySelector('[data-profile-share]');
 const dialog=document.getElementById('profile-share');
 if(!opener||!dialog?.showModal)return;
 const open=()=>{
  if(!dialog.open)dialog.showModal();
 };
 opener.addEventListener('click',event=>{
  if(event.ctrlKey||event.metaKey||event.shiftKey||event.altKey)return;
  event.preventDefault();
  open();
 });
 dialog.querySelector('[data-close-share]').addEventListener('click',()=>dialog.close());
 dialog.addEventListener('click',event=>{if(event.target===dialog)dialog.close()});
 dialog.addEventListener('close',()=>{
  if(location.hash==='#profile-share')history.replaceState(history.state,'',location.pathname+location.search);
  opener.focus({preventScroll:true});
 });
 if(location.hash==='#profile-share'||dialog.hasAttribute('data-reopen'))open();
})();

(()=>{
 const form=document.getElementById('connect');
 if(!form || typeof HTMLDialogElement==='undefined')return;
 const dialog=document.createElement('dialog');
 dialog.className='connect-dialog';
 dialog.setAttribute('aria-labelledby','connect-title');
 document.body.append(dialog);
 dialog.append(form);
 const reason=form.elements.reason, message=form.elements.message;
 const closeButton=form.querySelector('[data-close-connect]');
 closeButton.hidden=false;
 closeButton.addEventListener('click',()=>dialog.close());
 dialog.addEventListener('click',e=>{if(e.target===dialog)dialog.close()});
 let opener,selectedService='';
 const initialReason=reason.value;
 dialog.addEventListener('close',()=>opener?.focus({preventScroll:true}));
 const open=(button)=>{
  opener=button;
  const nextService=button?.dataset.reason||'';
  if(nextService!==selectedService){
   if(nextService || reason.value===selectedService)reason.value=nextService||initialReason;
   selectedService=nextService;
  }
  dialog.showModal();
  (form.querySelector('[aria-invalid=true]')||(reason.value?message:reason)).focus({preventScroll:true});
 };
 for(const link of document.querySelectorAll('[data-connect]')){
  link.addEventListener('click',e=>{e.preventDefault();open(link)});
 }
 const top=document.querySelector('.portrait-row [data-connect]');
 const sticky=document.querySelector('.mobile-connect');
 if(sticky)sticky.hidden=false;
 if(location.hash==='#connect'||form.hasAttribute('data-reopen'))open(top);
})();

(() => {
 const page = document.querySelector('.member-page');
 if (!page) return;
 const tabs = page.querySelector('.member-tabs');
 const body = page.querySelector('.profile-body');
 const filters = page.querySelector('.rsvp-filters');
 const bio = page.querySelector('#profile-bio');
 function filter(phase) {
  if (!filters) return;
  for (const button of filters.children) button.setAttribute('aria-pressed',button.dataset.phaseFilter===phase);
  for (const row of page.querySelectorAll('[data-phase]')) row.hidden=phase!=='all' && row.dataset.phase!==phase;
 }
 if (filters) {
  filters.hidden=false;
  for (const button of filters.children) button.onclick=()=>filter(button.dataset.phaseFilter);
 }
 if (tabs && body) {
  tabs.hidden=false;
  const show = id => {
   for (const tab of tabs.children) tab.setAttribute('aria-pressed',tab.dataset.section===id);
   for (const section of body.querySelectorAll('.profile-main > *')) section.hidden=id!=='overview' && section.id!==id;
   body.classList.toggle('filtered',id!=='overview');
   filter('all');
  };
  for (const tab of tabs.children) tab.onclick=()=>show(tab.dataset.section);
  const showContact=()=>{
   if (location.hash==='#contact-info') {
    show('overview');
    document.getElementById('contact-info')?.scrollIntoView();
   }
  };
  window.addEventListener('hashchange',showContact);
  page.querySelectorAll('a[href="#contact-info"]').forEach(a=>a.addEventListener('click',()=>show('overview')));
 }
 if (bio) {
  const toggle=page.querySelector('.bio-toggle');
  bio.classList.add('clamped');
  const measure=()=>{
   if (bio.clientHeight && bio.classList.contains('clamped')) toggle.hidden=bio.scrollHeight<=bio.clientHeight+1;
  };
  measure();
  if ('ResizeObserver' in window) new ResizeObserver(measure).observe(bio);
  toggle.onclick=()=>{
   const closed=bio.classList.toggle('clamped');
   toggle.setAttribute('aria-expanded',String(!closed));
   toggle.querySelector('span').textContent=closed?'اقرأ المزيد':'عرض أقل';
  };
 }
})();
