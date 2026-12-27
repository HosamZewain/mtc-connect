(() => {
 const rail = document.getElementById('hub-rail');
 if (!rail) return;
 const body = document.body;
 const mobile = window.matchMedia('(max-width:900px)');
 const shade = document.querySelector('.hub-shade');
 const menu = document.querySelector('.hub-mobile');
 const more = menu.querySelector('button');
 const close = rail.querySelector('.hub-close');
 const fold = rail.querySelector('.hub-fold');
 const account = rail.querySelector('.hub-account');
 const content = document.getElementById('content');
 const skip = document.querySelector('.skip');
 const key = 'dtc-home-folded';

 function collapse(value) {
  body.classList.toggle('hub-folded', value);
  fold.title = value ? 'توسيع القائمة' : 'طي القائمة';
  fold.setAttribute('aria-label', fold.title);
  fold.setAttribute('aria-expanded', String(!value));
 }
 try { collapse(localStorage.getItem(key) === 'yes'); } catch {}
 fold.addEventListener('click', () => {
  const value = !body.classList.contains('hub-folded');
  collapse(value);
  try { localStorage.setItem(key, value ? 'yes' : 'no'); } catch {}
 });

 function drawer(open) {
  account.open = false;
  body.classList.toggle('hub-open', open);
  more.setAttribute('aria-expanded', String(open));
  shade.hidden = !open;
  content.inert = menu.inert = skip.inert = open;
  if (open) {
   rail.setAttribute('role', 'dialog');
   rail.setAttribute('aria-modal', 'true');
   close.focus();
  } else {
   rail.removeAttribute('role');
   rail.removeAttribute('aria-modal');
   if (mobile.matches) more.focus({preventScroll: true});
  }
 }
 more.addEventListener('click', () => drawer(true));
 for (const node of [close, shade]) node.addEventListener('click', () => drawer(false));
 for (const type of ['click','focusin']) {
  document.addEventListener(type, e => {
   if (account.open && !account.contains(e.target)) account.open = false;
  });
 }
 document.addEventListener('keydown', e => {
  if (e.key !== 'Escape') return;
  if (account.open) {
   account.open = false;
   account.querySelector('summary').focus();
  } else if (!shade.hidden) drawer(false);
 });
 function reset() {
  if (!shade.hidden) drawer(false);
  account.open = false;
 }
 mobile.addEventListener('change', reset);
 window.addEventListener('pagehide', reset);
})();
