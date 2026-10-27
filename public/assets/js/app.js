const menu = document.querySelector('.menu-toggle');
menu?.addEventListener('click', () => {
  const open = menu.getAttribute('aria-expanded') === 'true';
  menu.setAttribute('aria-expanded', String(!open));
  document.querySelector('#main-nav')?.classList.toggle('open', !open);
});
document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));

const navGroups = document.querySelectorAll('.nav-group');
navGroups.forEach(group => group.addEventListener('toggle', () => {
  if (group.open) navGroups.forEach(other => { if (other !== group) other.open = false; });
}));
document.addEventListener('keydown', event => { if(event.key === 'Escape') navGroups.forEach(group => group.open=false); });
const noticeDialog=document.getElementById('notice-dialog');
const popupOpen=document.getElementById('popup-open');
const popupClose=document.getElementById('popup-close');
if(noticeDialog && popupOpen && popupClose) {
 popupOpen.addEventListener('click',()=>noticeDialog.showModal());
 popupClose.addEventListener('click',()=>noticeDialog.close());
 noticeDialog.addEventListener('close',()=>{
  try {sessionStorage.setItem('haneul-popup-seen','1'); if(document.getElementById('popup-today').checked) localStorage.setItem('haneul-popup-hidden',new Date().toLocaleDateString('sv-SE'));} catch(error) {}
 });
}

try { if(noticeDialog && location.pathname==='/' && !sessionStorage.getItem('haneul-popup-seen') && localStorage.getItem('haneul-popup-hidden')!==new Date().toLocaleDateString('sv-SE')) noticeDialog.showModal(); } catch(error) {}
