document.getElementById('signup-form').addEventListener('submit', async (e) => {
  e.preventDefault();

  const errorEl  = document.getElementById('signup-error');
  errorEl.textContent = '';

  const firstName = document.getElementById('firstName').value.trim();
  const lastName  = document.getElementById('lastName').value.trim();
  const email     = document.getElementById('email').value.trim();
  const password  = document.getElementById('password').value;
  const confirm   = document.getElementById('confirm').value;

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
