(()=>{
 const viewer=document.querySelector('#photo-viewer');
 if(!viewer?.showModal)return;
 const photos=[...document.querySelectorAll('#gallery .photo-tile')];
 let current=0;
 function show(i){
  current=(i+photos.length)%photos.length;
  const image=viewer.querySelector('img');
  image.src=photos[current].href;
  image.alt=photos[current].querySelector('img').alt;
  viewer.querySelector('span').textContent=image.alt+' · '+(current+1)+' / '+photos.length;
  if(!viewer.open)viewer.showModal();
 }
 photos.forEach((photo,i)=>photo.addEventListener('click',event=>{
  if(event.metaKey||event.ctrlKey||event.shiftKey)return;
  event.preventDefault();show(i);
 }));
 viewer.querySelector('[data-close]').onclick=()=>viewer.close();
 viewer.querySelectorAll('[data-step]').forEach(button=>button.onclick=()=>show(current+Number(button.dataset.step)));
 viewer.addEventListener('keydown',e=>{
  if(e.key==='ArrowLeft')show(current+1);
  if(e.key==='ArrowRight')show(current-1);
 });
 viewer.addEventListener('click',e=>{if(e.target===viewer)viewer.close()});
 let start;
 viewer.addEventListener('touchstart',e=>{start=e.touches[0].clientX},{passive:true});
 viewer.addEventListener('touchend',e=>{
  const dx=e.changedTouches[0].clientX-start;
  if(Math.abs(dx)>65)show(current+Math.sign(dx));
 },{passive:true});
})();
