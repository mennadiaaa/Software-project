(function () {
  const style = document.createElement('style');
  style.textContent = `
    .pw-toggle-wrap { position: relative; display: block; }
    .pw-toggle-wrap input { padding-right: 42px !important; box-sizing: border-box; }
    .pw-toggle-btn {
      position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
      background: none; border: none; cursor: pointer; padding: 4px;
      display: flex; color: #8a8a8a;
    }
    .pw-toggle-btn:hover { color: #333; }
    .pw-toggle-btn .icon-eye { display: none; }
    .pw-toggle-btn.is-visible .icon-eye { display: block; }
    .pw-toggle-btn.is-visible .icon-eye-off { display: none; }
  `;
  document.head.appendChild(style);

  const svgAttrs = 'viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"';
  const icons = `
    <svg class="icon-eye" ${svgAttrs}><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
    <svg class="icon-eye-off" ${svgAttrs}><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
  `;

  function attach(input) {
    if (input.dataset.pwToggle) return;
    input.dataset.pwToggle = '1';

    const wrap = document.createElement('div');
    wrap.className = 'pw-toggle-wrap';
    input.parentNode.insertBefore(wrap, input);
    wrap.appendChild(input);

    const btn = document.createElement('button');
    btn.type = 'button';
    btn.className = 'pw-toggle-btn';
    btn.setAttribute('aria-label', 'Show password');
    btn.innerHTML = icons;
    wrap.appendChild(btn);

    btn.addEventListener('click', () => {
      const show = input.type === 'password';
      input.type = show ? 'text' : 'password';
      btn.classList.toggle('is-visible', show);
      btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
    });
  }

  function scan() {
    document.querySelectorAll('input[type="password"]').forEach(attach);
  }

  scan();
  new MutationObserver(scan).observe(document.body, { childList: true, subtree: true });
})();