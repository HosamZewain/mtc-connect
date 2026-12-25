(()=>{
 for(const box of document.querySelectorAll('[data-share-url]')){
  const url=box.dataset.shareUrl, other=box.querySelector('.share-other'),status=box.querySelector('[role=status]');
  const share=box.querySelector('[data-share]'),profile=box.hasAttribute('data-profile-menu');
  if(profile)share.hidden=!navigator.share;
  share.addEventListener('click',async()=>{
   status.textContent='';
   if(navigator.share){
    try{await navigator.share({title:box.dataset.shareTitle || 'DTC Connect',url});return}
    catch(e){if(e.name==='AbortError')return}
   }
   if(profile)status.textContent='اختار وسيلة مشاركة من الخيارات المتاحة تحت.';
   else other.hidden=!other.hidden;
  });
  box.querySelector('[data-copy]').addEventListener('click',async()=>{
   try{await navigator.clipboard.writeText(url);status.textContent='تم نسخ الرابط ✓'}
   catch{other.hidden=false;const input=other.querySelector('input');input.hidden=false;input.focus();input.select();status.textContent='انسخ الرابط المحدد.'}
  });
 }
})();
