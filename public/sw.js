const CACHE='dtc-static-v1';
const files=['/assets/style.css?v=4','/assets/app.js?v=6','/assets/mark.svg?v=dtc1','/assets/icon-192.png?v=dtc1','/assets/icon-512.png?v=dtc1','/assets/cairo-arabic-wght-normal.woff2','/assets/cairo-latin-wght-normal.woff2','/offline.html?v=dtc1'];
self.addEventListener('install',event=>event.waitUntil(caches.open(CACHE).then(c=>c.addAll(files)).then(()=>self.skipWaiting())));
self.addEventListener('activate',event=>event.waitUntil(caches.keys().then(keys=>Promise.all(keys.filter(k=>(k.startsWith('mtc-static-')||k.startsWith('dtc-static-'))&&k!==CACHE).map(k=>caches.delete(k)))).then(()=>self.clients.claim())));
self.addEventListener('fetch',event=>{
 const req=event.request,url=new URL(req.url);
 if(url.origin!==self.location.origin||req.method!=='GET')return;
 if(files.includes(url.pathname+url.search)){
  event.respondWith(caches.match(req).then(cached=>cached||fetch(req)));
 }else if(req.mode==='navigate')event.respondWith(fetch(req).catch(()=>caches.match('/offline.html?v=dtc1')));
});
self.addEventListener('push',event=>{
 let payload={};
 try{payload=event.data?.json()||{}}catch{}
 const title=payload.title||'DTC Connect';
 const options={body:payload.body||'عندك إشعار جديد في المجتمع',lang:'ar',dir:'auto',icon:'/assets/icon-192.png?v=dtc1'};
 if(Number.isInteger(payload.id))options.tag='dtc-alert-'+payload.id;
 event.waitUntil((async()=>{
  await self.registration.showNotification(title,options);
  if(payload.test){
   const windows=await self.clients.matchAll({type:'window',includeUncontrolled:true});
   windows.forEach(client=>client.postMessage({type:'push-displayed',test:payload.test}));
  }
 })());
});
self.addEventListener('notificationclick',event=>{
 event.notification.close();
 event.waitUntil((async()=>{
  const windows=await self.clients.matchAll({type:'window'});
  const existing=windows.find(client=>new URL(client.url).pathname==='/alerts');
  if(existing){await existing.navigate('/alerts');return existing.focus()}
  return self.clients.openWindow('/alerts');
 })());
});
