const pwInput = document.getElementById('password');

const rules = [
  { id: 'len',     test: p => p.length >= 8,          text: 'At least 8 characters' },
  { id: 'upper',   test: p => /[A-Z]/.test(p),        text: 'One uppercase letter' },
  { id: 'lower',   test: p => /[a-z]/.test(p),        text: 'One lowercase letter' },
  { id: 'number',  test: p => /[0-9]/.test(p),        text: 'One number' },
  { id: 'special', test: p => /[^A-Za-z0-9]/.test(p), text: 'One special character (!@#$...)' },
];

const rulesEl = document.getElementById('pw-rules');
if (rulesEl) {
  rulesEl.innerHTML = rules.map(r => `<li id="rule-${r.id}">${r.text}</li>`).join('');
}

function updateRules() {
  rules.forEach(r => {
    const li = document.getElementById('rule-' + r.id);
    if (!li) return;
    li.classList.toggle('ok', r.test(pwInput.value));
  });
}
pwInput.addEventListener('input', updateRules);
updateRules();

document.querySelectorAll('.toggle-password').forEach(btn => {
  btn.addEventListener('click', () => {
    const input = btn.parentElement.querySelector('input');
    const show = input.type === 'password';
    input.type = show ? 'text' : 'password';
    btn.classList.toggle('is-visible', show);
    btn.setAttribute('aria-label', show ? 'Hide password' : 'Show password');
  });
});

document.getElementById('signup-form').addEventListener('submit', async (e) => {
  e.preventDefault();

  const errorEl  = document.getElementById('signup-error');
  errorEl.textContent = '';

  const firstName = document.getElementById('firstName').value.trim();
  const lastName  = document.getElementById('lastName').value.trim();
  const email     = document.getElementById('email').value.trim();
  const password  = pwInput.value;
  const confirm   = document.getElementById('confirm').value;

  if (!rules.every(r => r.test(password))) {
    errorEl.textContent = 'Please meet all the password requirements.';
    return;
  }

  if (password !== confirm) {
    errorEl.textContent = 'Passwords do not match.';
    return;
  }

  try {
    const res = await fetch('../../Backend/api/auth/signup.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ firstName, lastName, email, password }),
    });

    const data = await res.json();

    if (data.success) {
      window.location.href = data.redirect_url;
    } else {
      errorEl.textContent = data.error || 'Sign-up failed. Please try again.';
    }
  } catch (err) {
    errorEl.textContent = 'Network error. Please try again.';
    console.error(err);
  }
});