(() => {
  const root = document.getElementById('hac-chat');
  if (!root) return;
  const panel = root.querySelector('#hac-chat-panel');
  const launch = root.querySelector('.hac-chat-launch');
  const close = root.querySelector('.hac-chat-close');
  const content = root.querySelector('#hac-chat-content');
  const messages = root.querySelector('#hac-chat-messages');
  const form = root.querySelector('#hac-chat-form');
  const input = root.querySelector('#hac-chat-input');
  const send = root.querySelector('.hac-chat-send');
  let busy = false;

  function open() {
    panel.hidden = false;
    launch.setAttribute('aria-expanded', 'true');
    input.focus();
  }
  function hide() {
    panel.hidden = true;
    launch.setAttribute('aria-expanded', 'false');
    launch.focus();
  }
  launch.addEventListener('click', () => panel.hidden ? open() : hide());
  close.addEventListener('click', hide);
  panel.addEventListener('keydown', event => { if (event.key === 'Escape') hide(); });

  function scrollToLatest() { content.scrollTop = content.scrollHeight; }
  function addMessage(text, type) {
    const row = document.createElement('div');
    row.className = `hac-chat-message hac-chat-message-${type}`;
    const bubble = document.createElement('div');
    bubble.className = 'hac-chat-bubble';
    const body = document.createElement('p');
    body.textContent = text;
    bubble.appendChild(body);
    row.appendChild(bubble);
    messages.appendChild(row);
    scrollToLatest();
    return bubble;
  }
  function safeLocalUrl(value) {
    if (typeof value !== 'string' || !value.startsWith('/') || value.startsWith('//') || value.includes('\\')) return null;
    try { const url = new URL(value, location.origin); return url.origin === location.origin ? url.href : null; } catch { return null; }
  }
  function addSources(bubble, sources) {
    if (!Array.isArray(sources)) return;
    const valid = sources.filter(source => source && typeof source.title === 'string' && safeLocalUrl(source.url));
    if (!valid.length) return;
    const title = document.createElement('span');
    title.className = 'hac-chat-source-title';
    title.textContent = '함께 보면 좋은 안내';
    const list = document.createElement('ul');
    list.className = 'hac-chat-sources';
    valid.slice(0, 5).forEach(source => {
      const item = document.createElement('li');
      const link = document.createElement('a');
      link.href = safeLocalUrl(source.url);
      link.textContent = source.title;
      item.appendChild(link);
      list.appendChild(item);
    });
    bubble.append(title, list);
  }
  function setBusy(value) {
    busy = value;
    input.disabled = value;
    send.disabled = value;
    root.querySelectorAll('[data-question]').forEach(button => { button.disabled = value; });
  }
  async function ask(question) {
    const message = question.trim();
    if (!message || busy || message.length > 300) return;
    addMessage(message, 'user');
    input.value = '';
    setBusy(true);
    const pending = addMessage('관련 안내를 찾고 있어요…', 'assistant');
    try {
      const response = await fetch('/api/chatbot.php', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json' },
        body: JSON.stringify({ message })
      });
      const result = await response.json();
      pending.firstChild.textContent = typeof result.answer === 'string' ? result.answer : '안내를 불러오지 못했습니다. 잠시 후 다시 시도해 주세요.';
      if (result.mode === 'mock') {
        const label = document.createElement('span');
        label.className = 'hac-chat-mode';
        label.textContent = '모의 응답';
        pending.prepend(label);
      }
      addSources(pending, result.sources);
    } catch {
      pending.firstChild.textContent = '안내를 불러오지 못했습니다. 잠시 후 다시 시도하거나 고객 문의를 이용해 주세요.';
      addSources(pending, [{ title: '고객 문의', url: '/customer/' }]);
    } finally {
      setBusy(false);
      scrollToLatest();
      if (!panel.hidden) input.focus();
    }
  }
  form.addEventListener('submit', event => { event.preventDefault(); ask(input.value); });
  input.addEventListener('keydown', event => {
    if (event.key === 'Enter' && !event.shiftKey && !event.isComposing) { event.preventDefault(); form.requestSubmit(); }
  });
  root.querySelectorAll('[data-question]').forEach(button => button.addEventListener('click', () => ask(button.dataset.question || '')));
})();
