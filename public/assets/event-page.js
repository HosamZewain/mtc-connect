(() => {
 const mobile = matchMedia('(max-width:860px)');
 const adjust = () => {
  document.querySelectorAll('.event-roster details').forEach(details => {
   details.open = !mobile.matches || location.hash === '#' + details.closest('.event-roster').id;
  });
 };
 adjust();
 mobile.addEventListener('change', adjust);

 // Keep native navigation as a fallback and fetch only the selected group on demand.
 let pending;
 document.addEventListener('click', async event => {
  const link = event.target.closest('.reply-tabs a');
  if (!link || event.defaultPrevented || event.button || event.ctrlKey || event.metaKey || event.shiftKey || event.altKey) return;
  event.preventDefault();
  pending?.abort();
  const controller = pending = new AbortController();
  const roster = link.closest('.event-roster');
  roster.setAttribute('aria-busy', 'true');
  try {
   const response = await fetch(link.href, {signal: controller.signal, cache:'no-store'});
   if (!response.ok || response.redirected) throw new Error('Navigation required');
   const page = new DOMParser().parseFromString(await response.text(), 'text/html');
   if (controller.signal.aborted) return;
   const next = page.getElementById(roster.id);
   if (!next) throw new Error('Roster unavailable');
   history.replaceState(history.state, '', link.href);
   roster.replaceWith(next);
   next.querySelector('[aria-current]')?.focus({preventScroll:true});
  } catch (error) {
   if (!controller.signal.aborted) location.assign(link.href);
  }
 });
})();
