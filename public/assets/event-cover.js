(()=>{
 const field=document.querySelector('#event-file');
 const flag=field.form.elements.cover_selected;
 const preview=document.querySelector('#event-preview');
 const current=preview.getAttribute('src');
 const note=document.querySelector('#cover-info');
 const retry=document.querySelector('#cover-retry');
 const hint=note.textContent;
 let reader;
 const reset=()=>{
  reader?.abort();
  field.setCustomValidity('');
  note.textContent=hint;
  preview.hidden=!current;
  if(current)preview.src=current;else preview.removeAttribute('src');
 };
 const invalid=()=>{
  note.textContent='اختار صورة JPG أو PNG أو WebP لحد 4 MB.';
  field.setCustomValidity(note.textContent);
  field.reportValidity();
 };
 if(retry){
  field.required=true;
  document.querySelector('#cover-skip').addEventListener('click',()=>{
   field.value='';flag.value='0';field.required=false;retry.hidden=true;reset();
  });
 }
 field.addEventListener('change',()=>{
  reset();
  const file=field.files[0];
  flag.value=file?'1':'0';
  if(!file)return;
  if(retry)retry.hidden=true;
  if(!['image/jpeg','image/png','image/webp'].includes(file.type)||file.size>4194304)return invalid();
  reader=new FileReader();
  reader.onerror=invalid;
  reader.onload=()=>{
   preview.src=reader.result;preview.hidden=false;
   note.textContent='معاينة فقط. اضغط حفظ لتثبيت الغلاف.';
  };
  reader.readAsDataURL(file);
 });
})();
