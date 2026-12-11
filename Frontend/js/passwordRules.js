(function () {
  const pw  = document.getElementById('password');
  const pw2 = document.getElementById('password2');
  if (!pw) return;

  const style = document.createElement('style');
  style.textContent = `
    .pw-rules { list-style: none; padding: 0; margin: 8px 0 0; font-size: 13px; color: #c0415b; }
    .pw-rules li { display: flex; align-items: center; gap: 8px; margin-bottom: 2px; }
    .pw-rules li::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
    .pw-rules li.ok { color: #2a7a5a; }
  `;
  document.head.appendChild(style);

  const rules = [
    { id: 'len',     test: p => p.length >= 8,          text: 'At least 8 characters' },
    { id: 'upper',   test: p => /[A-Z]/.test(p),        text: 'One uppercase letter' },
    { id: 'lower',   test: p => /[a-z]/.test(p),        text: 'One lowercase letter' },
    { id: 'number',  test: p => /[0-9]/.test(p),        text: 'One number' },
    { id: 'special', test: p => /[^A-Za-z0-9]/.test(p), text: 'One special character (!@#$...)' },
  ];

  const list = document.createElement('ul');
  list.className = 'pw-rules';
  list.innerHTML = rules.map(r => `<li id="rule-${r.id}">${r.text}</li>`).join('');
  pw.closest('.form-group').appendChild(list);

  function update() {
    rules.forEach(r => {
      document.getElementById('rule-' + r.id).classList.toggle('ok', r.test(pw.value));
    });
  }
  pw.addEventListener('input', update);
  update();

  // Block saving a weak password (an empty password is fine: it means "keep current")
  pw.form.addEventListener('submit', (e) => {
    if (pw.value === '') return;
    if (!rules.every(r => r.test(pw.value))) {
      e.preventDefault();
      alert('Please meet all the password requirements.');
    } else if (pw2 && pw.value !== pw2.value) {
      e.preventDefault();
      alert('Passwords do not match.');
    }
  });
})();