document.getElementById('forgot-form').addEventListener('submit', async (e) => {
  e.preventDefault();

  const msg   = document.getElementById('forgot-msg');
  const btn   = e.target.querySelector('button[type="submit"]');
  const email = document.getElementById('email').value.trim();

  msg.style.color = '#8B2635';
  msg.textContent = '';
  btn.disabled = true;

  try {
    const res = await fetch('../../Backend/api/auth/forgot_password.php', {
      method: 'POST',
      headers: { 'Content-Type': 'application/json' },
      body: JSON.stringify({ email }),
    });
    const data = await res.json();

    if (data.success) {
      msg.style.color = '#2a7a5a';
      msg.textContent = data.message;
    } else {
      msg.textContent = data.error || 'Something went wrong. Please try again.';
    }
  } catch (err) {
    msg.textContent = 'Network error. Please try again.';
    console.error(err);
  } finally {
    btn.disabled = false;
  }
});