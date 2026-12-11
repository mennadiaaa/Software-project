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

const termsCheckbox = document.getElementById('terms');
const termsBackdrop = document.getElementById('terms-backdrop');
const openTermsBtn  = document.getElementById('open-terms');
const closeTermsBtn = document.getElementById('close-terms');
const acceptTermsBtn = document.getElementById('accept-terms-btn');

function openTermsModal() {
  if (termsBackdrop) termsBackdrop.classList.add('open');
}
function closeTermsModal() {
  if (termsBackdrop) termsBackdrop.classList.remove('open');
}

if (openTermsBtn) openTermsBtn.addEventListener('click', openTermsModal);
if (closeTermsBtn) closeTermsBtn.addEventListener('click', closeTermsModal);
if (acceptTermsBtn) {
  acceptTermsBtn.addEventListener('click', () => {
    if (termsCheckbox) termsCheckbox.checked = true;
    closeTermsModal();
  });
}
if (termsBackdrop) {
  termsBackdrop.addEventListener('click', (e) => {
    if (e.target === termsBackdrop) closeTermsModal();
  });
}
document.addEventListener('keydown', (e) => {
  if (e.key === 'Escape' && termsBackdrop && termsBackdrop.classList.contains('open')) {
    closeTermsModal();
  }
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
  const termsAccepted = termsCheckbox ? termsCheckbox.checked : false;

  if (!rules.every(r => r.test(password))) {
    errorEl.textContent = 'Please meet all the password requirements.';
    return;
  }

  if (password !== confirm) {
    errorEl.textContent = 'Passwords do not match.';
    return;
  }

  if (!termsAccepted) {
    errorEl.textContent = 'You must accept the Terms and Conditions to sign up.';
    return;
  }

  try {
    const res = await fetch('../../Backend/api/auth/signup.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      credentials: 'same-origin',
      body: JSON.stringify({ firstName, lastName, email, password, termsAccepted }),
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