(() => {
 const mobile = matchMedia('(max-width:860px)');
 const adjust = () => {
  document.querySelectorAll('.event-roster').forEach(section => {
   section.open = !mobile.matches || location.hash === '#' + section.id;
  });
 };
 adjust();
 mobile.addEventListener('change',adjust);
})();
