(async function () {
  try {
    const res = await fetch('/Software-project/Backend/api/auth/session.php', {
      credentials: 'same-origin'
    });
    const data = await res.json();
    if (!data.authenticated || data.role !== 'customer' || !data.name) return;

    const chip = document.querySelector('.customer-chip');
    if (!chip) return;

    const avatar = chip.querySelector('.avatar');
    const nameEl = chip.querySelector('.staff-name');
    const roleEl = chip.querySelector('.staff-role');
    const ptsEl  = chip.querySelector('.staff-branch');

    if (avatar) avatar.textContent = data.name.charAt(0).toUpperCase();
    if (nameEl) nameEl.textContent = data.name;
    if (roleEl) roleEl.textContent = 'Member';
    if (ptsEl && !ptsEl.innerHTML.trim()) ptsEl.innerHTML = '<i class="fa-solid fa-gem"></i> ' + Number(data.loyalty_points || 0).toLocaleString() + ' Pts';
  } catch (e) {
    console.error('Could not load customer session', e);
  }
})();
