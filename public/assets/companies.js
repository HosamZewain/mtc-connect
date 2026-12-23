(()=>{
 const form=document.getElementById('company-editor');
 if(!form)return;
 form.addEventListener('change',e=>{
  if(e.target.matches('[data-company-platform]')){
   e.target.closest('.entry').querySelector('[data-company-other]').hidden=e.target.value!=='Other';
  }
 });
 for(const box of form.querySelectorAll('[data-upload]')){
  const field=box.querySelector('input[type=file]'),img=box.querySelector('img'),remove=box.querySelector('input[type=checkbox]');
  const old=img.getAttribute('src');
  let reader;
  const update=()=>{
   reader?.abort();
   const file=field.files[0];
   field.setCustomValidity('');
   img.hidden=!old||!!remove?.checked;
   if(old)img.src=old;else img.removeAttribute('src');
   if(!file)return;
   if(!['image/png','image/jpeg','image/webp'].includes(file.type)||file.size>Number(field.dataset.mb)*1048576){
    field.setCustomValidity('اختار صورة JPG أو PNG أو WebP حتى '+field.dataset.mb+' MB.');
    field.reportValidity();return;
   }
   reader=new FileReader();
   reader.onload=()=>{img.src=reader.result;img.hidden=false};
   reader.readAsDataURL(file);
  };
  field.addEventListener('change',()=>{if(remove&&field.files.length)remove.checked=false;update()});
  remove?.addEventListener('change',()=>{if(remove.checked)field.value='';update()});
  update();
 }
 window.addEventListener('pageshow',()=>{form.querySelector('[type=submit]').disabled=false});
 form.addEventListener('submit',()=>{form.querySelector('[type=submit]').disabled=true});
})();
