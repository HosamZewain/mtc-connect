(()=>{
 for(const box of document.querySelectorAll('[data-share-url]')){
  const url=box.dataset.shareUrl, other=box.querySelector('.share-other'),status=box.querySelector('[role=status]');
  box.querySelector('[data-share]').addEventListener('click',async()=>{
   status.textContent='';
   if(navigator.share){
    try{await navigator.share({title:'MTC Connect',url});return}
    catch(e){if(e.name==='AbortError')return}
   }
   other.hidden=!other.hidden;
  });
  box.querySelector('[data-copy]').addEventListener('click',async()=>{
   try{await navigator.clipboard.writeText(url);status.textContent='تم نسخ الرابط ✓'}
   catch{other.hidden=false;const input=other.querySelector('input');input.focus();input.select();status.textContent='انسخ الرابط المحدد.'}
  });
 }
})();
