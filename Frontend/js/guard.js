// Usage: <script>const REQUIRED_ROLE = 'admin';</script> then <script src="../js/guard.js"></script>
(async function () {
  try {
    const res = await fetch('/Software-project/Backend/api/auth/session.php', {
      credentials: 'same-origin'
    });
    const data = await res.json();
    if (!data.authenticated || (typeof REQUIRED_ROLE !== 'undefined' && data.role !== REQUIRED_ROLE)) {
      location.replace('../auth/login.php');
    }
  } catch (e) {
    location.replace('../auth/login.php');
  }
})();
