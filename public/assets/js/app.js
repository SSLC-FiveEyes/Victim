const menu = document.querySelector('.menu-toggle');
const mainNav = document.querySelector('#main-nav');
const navGroups = document.querySelectorAll('.nav-group');

function closeNavigation(returnFocus = false) {
  const focusedGroup = Array.from(navGroups).find(group => group.open && group.contains(document.activeElement));
  const mobileWasOpen = menu?.getAttribute('aria-expanded') === 'true';
  navGroups.forEach(group => { group.open = false; });
  mainNav?.classList.remove('open');
  menu?.setAttribute('aria-expanded', 'false');
  if (returnFocus) {
    if (mobileWasOpen) menu?.focus();
    else focusedGroup?.querySelector('summary')?.focus();
  }
}

menu?.addEventListener('click', () => {
  if (menu.getAttribute('aria-expanded') === 'true') closeNavigation();
  else {
    menu.setAttribute('aria-expanded', 'true');
    mainNav?.classList.add('open');
  }
});

document.querySelectorAll('[data-confirm]').forEach(form => form.addEventListener('submit', event => {
  if (!window.confirm(form.dataset.confirm)) event.preventDefault();
}));

navGroups.forEach(group => group.addEventListener('toggle', () => {
  if (group.open) navGroups.forEach(other => { if (other !== group) other.open = false; });
}));

document.addEventListener('click', event => {
  if (!mainNav?.contains(event.target) && !menu?.contains(event.target)) closeNavigation();
});

document.addEventListener('keydown', event => {
  if (event.key === 'Escape' && !document.getElementById('notice-dialog')?.open) closeNavigation(true);
});

const noticeDialog = document.getElementById('notice-dialog');
const popupOpen = document.getElementById('popup-open');
const popupClose = document.getElementById('popup-close');
const popupToday = document.getElementById('popup-today');
const today = () => new Date().toLocaleDateString('sv-SE');
if (noticeDialog && popupOpen && popupClose) {
  popupOpen.addEventListener('click', () => {
    closeNavigation();
    try { if (popupToday) popupToday.checked = localStorage.getItem('haneul-popup-hidden') === today(); } catch (error) {}
    if (!noticeDialog.open) noticeDialog.showModal();
  });
  popupClose.addEventListener('click', () => noticeDialog.close());
  noticeDialog.addEventListener('close', () => {
    try {
      sessionStorage.setItem('haneul-popup-seen', '1');
      if (popupToday?.checked) localStorage.setItem('haneul-popup-hidden', today());
      else localStorage.removeItem('haneul-popup-hidden');
    } catch (error) {}
  });
}

try {
  if (noticeDialog && location.pathname === '/' && !sessionStorage.getItem('haneul-popup-seen') && localStorage.getItem('haneul-popup-hidden') !== today()) noticeDialog.showModal();
} catch (error) {}
