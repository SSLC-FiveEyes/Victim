'use strict';
const all = document.querySelector('#agree-all');
const consents = [...document.querySelectorAll('.auth-consents input[name]')];
if (all) {
  all.addEventListener('change', () => consents.forEach(c => { c.checked = all.checked; }));
  const sync = () => { all.checked = consents.every(c => c.checked); all.indeterminate = !all.checked && consents.some(c => c.checked); };
  consents.forEach(c => c.addEventListener('change', sync)); sync();
}
const timer = document.querySelector('#auth-timer');
if (timer) {
  const tick = () => {
    const remaining = Math.max(0, Math.ceil((Number(timer.dataset.expires) - Date.now()) / 1000));
    timer.textContent = `${String(Math.floor(remaining / 60)).padStart(2,'0')}:${String(remaining % 60).padStart(2,'0')}`;
    document.querySelectorAll('[data-expirable]').forEach(button => {
      const wait = Math.max(0, Math.ceil((Number(button.dataset.resendAt || 0) - Date.now()) / 1000));
      button.disabled = remaining === 0 || wait > 0;
      if (button.dataset.resendAt) button.textContent = wait > 0 ? `재전송 가능까지 ${wait}초` : '인증번호 재전송';
    });
    document.querySelector('#auth-expired').hidden = remaining !== 0;
  };
  tick(); setInterval(tick, 1000);
}
