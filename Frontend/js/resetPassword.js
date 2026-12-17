const token = new URLSearchParams(window.location.search).get('token') || '';
const form  = document.getElementById('reset-form');
const msg   = document.getElementById('reset-msg');
const btn   = form.querySelector('button[type="submit"]');

if (!token) {
  msg.textContent = 'This reset link is invalid. Please request a new one.';
  btn.disabled = true;
}

form.addEventListener('submit', async (e) => {
  // passwordRules.js runs first and blocks weak/mismatched passwords
  const blocked = e.defaultPrevented;
  e.preventDefault();
  if (blocked) return;

  const password  = document.getElementById('password').value;
  const password2 = document.getElementById('password2').value;
  msg.style.color = '#8B2635';
  msg.textContent = '';

  if (password !== password2) {
    msg.textContent = 'Passwords do not match.';
    return;
  }

  btn.disabled = true;
  try {
    const res = await fetch('../../Backend/api/auth/reset_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ token, password }),
    });
    const data = await res.json();

    if (data.success) {
      msg.style.color = '#2a7a5a';
      msg.textContent = data.message + ' Redirecting...';
      setTimeout(() => { window.location.href = 'login.php'; }, 2000);
    } else {
      msg.textContent = data.error || 'Something went wrong. Please try again.';
      btn.disabled = false;
    }
  } catch (err) {
    msg.textContent = 'Network error. Please try again.';
    console.error(err);
    btn.disabled = false;
  }
});