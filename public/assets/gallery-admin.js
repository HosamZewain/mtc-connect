(()=>{
 const input=document.getElementById('gallery-files');
 if(!input)return;
 const selection=document.getElementById('gallery-selection');
 const note=document.getElementById('gallery-status');
 const count=document.getElementById('gallery-count');
 input.addEventListener('change',()=>{
  const files=[...input.files];
  selection.replaceChildren();count.value=files.length;
  const error=files.length>10?'اختار 10 صور بالكتير في الدفعة.':
   files.some(f=>f.size>4194304||!['image/png','image/jpeg','image/webp'].includes(f.type))?'راجع الصيغة والحجم. الحد 4 MB لكل صورة.':'';
  note.textContent=error||(files.length?'اخترت '+files.length+' صورة. احفظ التعديلات لرفع الصور.':'');
  note.classList.toggle('error',!!error);
  input.setCustomValidity(error);
  if(error){input.reportValidity();return}
  files.forEach(file=>{
   const image=document.createElement('img');
   image.alt=file.name;
   const reader=new FileReader();
   reader.onload=()=>image.src=reader.result;
   reader.readAsDataURL(file);
   selection.append(image);
  });
 });
 input.form.addEventListener('submit',event=>{
  queueMicrotask(()=>{if(!event.defaultPrevented)note.textContent='جاري الحفظ…'});
 });
})();
