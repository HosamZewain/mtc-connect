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
 if(top && sticky && 'IntersectionObserver' in window){
  new IntersectionObserver(([entry])=>{sticky.hidden=entry.isIntersecting||entry.boundingClientRect.bottom>0}).observe(top);
 }
 if(location.hash==='#connect'||form.hasAttribute('data-reopen'))open(top);
})();
