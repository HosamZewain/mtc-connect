'use strict';
const find=(selector,root=document)=>root.querySelector(selector);
const all=(selector,root=document)=>[...root.querySelectorAll(selector)];
document.addEventListener('submit',e=>{
 const question=e.submitter?.dataset.confirm||e.target.dataset.confirm;
 if(question&&!window.confirm(question))e.preventDefault();
});
function toggleSide(select){
 const entry=select.closest('.entry');
 for(const key of ['offer','need']){
  const group=find('[data-'+key+']',entry);
  group.hidden=select.value!==key;
  all('input,select',group).forEach(control=>control.disabled=group.hidden);
 }
}
all('[data-side]').forEach(toggleSide);
document.addEventListener('change',e=>{if(e.target.matches('[data-side]'))toggleSide(e.target)});
let index=Date.now();
document.addEventListener('click',e=>{
 const button=e.target.closest('[data-add]');
 if(button){
  const target=find('#'+button.dataset.add);
  const entry=find('#'+target.id+'-tpl').content.cloneNode(true);
  index++;
  all('[name]',entry).forEach(input=>input.name=input.name.replace('__INDEX__',index));
  all('[data-side]',entry).forEach(toggleSide);
  target.append(entry);find('input,select',target.lastElementChild)?.focus();
 }
 if(e.target.closest('[data-remove]'))e.target.closest('.entry').remove();
 const menu=find('details.menu[open]');
 if(menu&&!menu.contains(e.target))menu.open=false;
});
find('#previewBtn')?.addEventListener('click',()=>{
 const preview=find('#profilePreview');
 const data=new FormData(find('#profile'));
 preview.replaceChildren();preview.hidden=false;
 const line=(text,tag='p')=>{if(!text)return;const el=document.createElement(tag);el.textContent=text;preview.append(el)};
 line('معاينة مختصرة للأعضاء قبل التواصل','small');
 line(data.get('name'),'h2');
 line(['role','city','time'].map(k=>data.get(k)).filter(Boolean).join(' · '));
 line(data.get('bio'));line(all('.checklist input:checked').map(x=>x.parentElement.textContent.trim()).join(' · '));
 for(const item of all('#items .entry')){
  if(find('[name$="[paused]"]',item).checked)continue;
  const side=find('[data-side]',item);
  if(side.value==='need'&&find('[name$="[private]"]',item).checked)continue;
  const desc=find('textarea',item).value;
  if(!desc.trim())continue;
  const pay=find('[data-offer] select',item);
  line([side.selectedOptions[0].textContent,find('[name$="[kind]"]',item).value,side.value==='offer'&&pay.value?pay.selectedOptions[0].textContent:''].filter(Boolean).join(' · '),'b');line(desc);
 }
 for(const entry of all('#links .entry')){
  if(find('select',entry).value==='members')line(find('[type=url]',entry).value);
 }
 if(data.get('cv_access')==='members'&&!data.get('remove_cv')&&(data.get('cv')?.size||find('[name=remove_cv]')))line('السيرة الذاتية متاحة');
 line('بيانات التواصل وتاريخ الميلاد والاحتياجات الخاصة مش ظاهرين هنا.','small');
 preview.scrollIntoView({block:'center'});
});
(()=>{
 const install=find('#install'),promptStatus=find('#install-status'),help=find('#install-help');
 const push=find('#push'),test=find('#push-test'),status=find('#push-status');
 const installed=()=>window.matchMedia('(display-mode: standalone)').matches||navigator.standalone===true;
 const apple=/iPad|iPhone|iPod/.test(navigator.userAgent)||(navigator.platform==='MacIntel'&&navigator.maxTouchPoints>1);
 function markInstalled(){
  install.hidden=help.hidden=true;
  promptStatus.textContent='التطبيق متثبّت. تقدر تتحكّم في الإشعارات من هنا.';
 }
 if(install){
  if(installed())markInstalled();
  else if(apple)help.open=true;
  window.addEventListener('beforeinstallprompt',event=>{
   if(installed())return;
   event.preventDefault();install.hidden=false;
   install.onclick=async()=>{
    install.hidden=true;
    try{await event.prompt();if((await event.userChoice).outcome==='accepted')promptStatus.textContent='افتح التطبيق من الأيقونة بعد التثبيت.'}
    catch{help.open=true}
   };
  });
  window.addEventListener('appinstalled',markInstalled);
 }
 function notice(text){if(status)status.textContent=text}
 const api=(url,data,method='POST')=>fetch(url,{method,headers:{'Content-Type':'application/json','Accept':'application/json','X-CSRF-TOKEN':find('meta[name=csrf-token]').content},body:JSON.stringify(data)});
 async function setup(){
  if(!('serviceWorker' in navigator))throw Error();
  await navigator.serviceWorker.register('/sw.js?v=6',{updateViaCache:'none'});
  if(!push)return;
  if(apple&&!installed()){
   push.hidden=true;notice('على iPhone أو iPad افتح التطبيق من أيقونة الشاشة الرئيسية الأول.');return;
  }
  if(!('PushManager' in window)||!push.dataset.key||!('Notification' in window)){
   push.hidden=true;notice('المتصفح ده مش بيدعم التنبيهات هنا. إشعاراتك موجودة جوّه المنصة.');return;
  }
  const reg=await navigator.serviceWorker.ready;
  let active=false,pending=null;
  const state=value=>{
   active=value;test.hidden=!active;
   push.textContent=active?'إيقاف إشعارات الجهاز':'تفعيل الإشعارات';
   push.disabled=false;
   notice(active?'الإشعارات مفعّلة على الجهاز ده. جرّب وصول إشعار ليك بس.':'اضغط تفعيل واسمح بإشعارات الموقع.');
  };
  const sub=await reg.pushManager.getSubscription();
  if(sub&&Notification.permission==='granted'){
   const result=await api('/push/status',{endpoint:sub.endpoint});
   if(!result.ok)throw Error();
   state((await result.json()).enabled);
  }else state(false);
  const denied='الإشعارات مقفولة. اسمح بيها من إعدادات الجهاز أو الموقع، وبعدها حدّث الصفحة.';
  if(Notification.permission==='denied')notice(denied);
  push.onclick=async()=>{
   push.disabled=test.disabled=true;
   try{
    // Start permission request directly from the tap on iOS.
    if(!active && Notification.permission!=='granted' && await Notification.requestPermission()!=='granted'){
     notice(denied);return;
    }
    let device=await reg.pushManager.getSubscription();
    if(!active&&!device){
     const key=push.dataset.key.replace(/-/g,'+').replace(/_/g,'/');
     const applicationServerKey=Uint8Array.from(atob(key),c=>c.charCodeAt(0));
     device=await reg.pushManager.subscribe({userVisibleOnly:true,applicationServerKey});
    }
    const res=await api('/push',device||{},active?'DELETE':'POST');
    if(res.status!==204)throw Error();
    if(active&&device)await device.unsubscribe();
    state(!active);
    if(!active)notice('تم إيقاف إشعارات الجهاز ده.');
   }catch{notice('تعذّر تحديث الاشتراك. راجع إذن الإشعارات وحدّث الصفحة.')}
   finally{push.disabled=test.disabled=false}
  };
  navigator.serviceWorker.addEventListener('message',event=>{
   if(event.data?.type==='push-displayed'&&pending&&pending===event.data.test){
    pending=null;notice('الجهاز استقبل الإشعار وطلب عرضه. لو مش ظاهر، راجع وضع التركيز وإعدادات التنبيهات.');
   }
  });
  test.onclick=async()=>{
   test.disabled=push.disabled=true;
   try{
    const id=crypto.randomUUID();
    pending=id;notice('جاري إرسال اختبار للجهاز ده بس…');
    const device=await reg.pushManager.getSubscription();
    const res=device&&await api('/push/test',{endpoint:device.endpoint,test:id});
    if(!res||res.status===410){
     state(false);notice('اشتراك الجهاز انتهى. فعّل الإشعارات تاني.');return;
    }
    if(res.status===429){notice('استنى دقيقة قبل تجربة تانية.');return}
    if(res.status!==204)throw Error();
    if(pending===id)notice('خدمة الإرسال قبلت الاختبار. بنستنى تأكيد وصوله للجهاز.');
    setTimeout(()=>{if(pending===id)notice('لسه ما وصلناش تأكيد من الجهاز. راجع الاتصال وإعدادات التنبيهات.')},20000);
   }catch{notice('تعذّر إرسال التجربة. حدّث الصفحة وحاول تاني.')}
   finally{test.disabled=push.disabled=false}
  };
 }
 setup().catch(()=>{notice('تعذّر تجهيز إشعارات الجهاز. اتأكد من اتصالك وحدّث الصفحة.');if(push)push.disabled=true});
})();
all('[data-keep]').forEach(button=>button.addEventListener('click',()=>{
 const details=button.closest('details');
 details.open=false;
 find('summary',details).focus();
}));
if(find('.alert-card'))window.addEventListener('pageshow',event=>{if(event.persisted)location.reload()});
const adminSections=find('.admin-menu');
if(adminSections){
 const compactNav=window.matchMedia('(max-width:800px)');
 const resizeNav=()=>{adminSections.open=!compactNav.matches};
 resizeNav();
 compactNav.addEventListener('change',resizeNav);
}
const hiddenProfile=find('#profile-hidden');
if(hiddenProfile){
 const requests=find('#profile-available');
 let preference=requests.checked;
 function syncPrivacy(){
  requests.disabled=hiddenProfile.checked;
  requests.checked=!hiddenProfile.checked&&preference;
  find('#visibility-note').hidden=!hiddenProfile.checked;
 }
 requests.addEventListener('change',()=>{preference=requests.checked});
 hiddenProfile.addEventListener('change',syncPrivacy);
 syncPrivacy();
}
