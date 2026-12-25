(() => {
 const menu = document.querySelector('.alert-menu');
 if (!menu) return;
 const trigger = menu.querySelector('summary');
 const list = menu.querySelector('.alert-menu-list');
 const badge = trigger.querySelector('sup');
 const counter = menu.querySelector('.alert-menu-head span');
 let pending;

 function message(text) {
  const p = document.createElement('p');
  p.textContent = text;
  list.replaceChildren(p);
 }

 menu.addEventListener('toggle', async () => {
  pending?.abort();
  if (!menu.open) {
   list.replaceChildren();
   return;
  }
  const controller = pending = new AbortController();
  message('جاري تحميل الإشعارات…');
  try {
   const response = await fetch('/alerts?recent=1', {
    headers: {'X-Requested-With': 'XMLHttpRequest'},
    cache: 'no-store', signal: controller.signal
   });
   if (!response.ok || response.redirected) throw new Error();
   const doc = new DOMParser().parseFromString(await response.text(), 'text/html');
   const items = doc.querySelector('[data-recent-alerts]');
   if (!items) throw new Error();
   if (controller.signal.aborted || !menu.open) return;
   const count = Number(items.dataset.recentAlerts);
   badge.hidden = counter.hidden = !count;
   badge.textContent = counter.querySelector('b').textContent = count;
   trigger.setAttribute('aria-label', count ? 'الإشعارات، غير مقروءة: ' + count : 'الإشعارات');
   list.replaceChildren(items);
   list.scrollTop = 0;
  } catch {
   if (!controller.signal.aborted) message('تعذّر تحميل الإشعارات. جرّب تاني أو افتح الصفحة.');
  }
 });

 function closeOutside(event) {
  if (menu.open && !menu.contains(event.target)) menu.open = false;
 }
 document.addEventListener('click', closeOutside);
 document.addEventListener('focusin', closeOutside);
 document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && menu.open) {
   menu.open = false;
   trigger.focus();
  }
 });
 window.addEventListener('pagehide', () => { menu.open = false; });
})();
