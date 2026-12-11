<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Sign up · Savouré</title>
    <link rel="stylesheet" href="../styles/staff.css">
    <style>
        .password-wrapper { position: relative; }
        .password-wrapper .form-control { width: 100%; padding-right: 42px; box-sizing: border-box; }
        .toggle-password {
            position: absolute; right: 10px; top: 50%; transform: translateY(-50%);
            background: none; border: none; cursor: pointer; padding: 4px;
            display: flex; color: #8a8a8a;
        }
        .toggle-password:hover { color: #333; }
        .toggle-password .icon-eye { display: none; }
        .toggle-password.is-visible .icon-eye { display: block; }
        .toggle-password.is-visible .icon-eye-off { display: none; }
        .pw-rules { list-style: none; padding: 0; margin: 8px 0 0; font-size: 13px; color: #8B2635; }
        .pw-rules li { display: flex; align-items: center; gap: 8px; margin-bottom: 2px; }
        .pw-rules li::before { content: ""; width: 6px; height: 6px; border-radius: 50%; background: currentColor; flex-shrink: 0; }
        .pw-rules li.ok { color: #2e7d32; }
        .terms-row { display: flex; align-items: flex-start; gap: 10px; font-size: .85rem; color: var(--charcoal); line-height: 1.4; }
        .terms-row input[type="checkbox"] { margin-top: 3px; width: 16px; height: 16px; accent-color: var(--navy); cursor: pointer; flex-shrink: 0; }
        .terms-link { background: none; border: none; padding: 0; color: var(--navy); font-weight: 600; text-decoration: underline; cursor: pointer; font-size: inherit; font-family: inherit; }
        .terms-link:hover { color: var(--navy-lt); }
        .terms-body { max-height: 55vh; overflow-y: auto; font-size: .88rem; line-height: 1.6; color: var(--charcoal); }
        .terms-body h3 { font-size: .95rem; color: var(--navy); margin: 14px 0 4px; }
        .terms-body h3:first-child { margin-top: 0; }
        .terms-body p { margin: 0 0 8px; }
    </style>
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <form id="signup-form" class="modal">
        <div class="modal-head">
            <h2 class="modal-title">Create your Savouré account</h2>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label" for="firstName">First name</label>
                <input type="text" id="firstName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="lastName">Last name</label>
                <input type="text" id="lastName" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password">Password</label>
                <div class="password-wrapper">
                    <input type="password" id="password" class="form-control" required>
                    <button type="button" class="toggle-password" aria-label="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
                <ul id="pw-rules" class="pw-rules"></ul>
            </div>
            <div class="form-group">
                <label class="form-label" for="confirm">Confirm password</label>
                <div class="password-wrapper">
                    <input type="password" id="confirm" class="form-control" required>
                    <button type="button" class="toggle-password" aria-label="Show password">
                        <svg class="icon-eye" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"/><circle cx="12" cy="12" r="3"/></svg>
                        <svg class="icon-eye-off" viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round"><path d="M17.94 17.94A10.07 10.07 0 0 1 12 20c-7 0-11-8-11-8a18.45 18.45 0 0 1 5.06-5.94M9.9 4.24A9.12 9.12 0 0 1 12 4c7 0 11 8 11 8a18.5 18.5 0 0 1-2.16 3.19m-6.72-1.07a3 3 0 1 1-4.24-4.24"/><line x1="1" y1="1" x2="23" y2="23"/></svg>
                    </button>
                </div>
            </div>
            <div class="form-group">
                <label class="terms-row" for="terms">
                    <input type="checkbox" id="terms" required>
                    <span>I agree to the <button type="button" id="open-terms" class="terms-link">Terms and Conditions</button></span>
                </label>
            </div>
            <p id="signup-error" style="color:#8B2635;font-size:.8rem;"></p>
        </div>
        <div class="modal-foot">
            <a href="login.php" style="margin-right:auto;font-size:.85rem;">Already have an account?</a>
            <button type="submit" class="btn btn-primary">Sign up</button>
        </div>
    </form>

    <div id="terms-backdrop" class="modal-backdrop" role="dialog" aria-modal="true" aria-labelledby="terms-modal-title">
        <div class="modal">
            <div class="modal-head">
                <h2 id="terms-modal-title" class="modal-title">Terms &amp; Conditions</h2>
                <button type="button" id="close-terms" class="modal-close" aria-label="Close">&times;</button>
            </div>
            <div class="modal-body terms-body">
                <h3>1. Account Registration</h3>
                <p>By creating a Savouré account, you agree to provide accurate and complete information and to keep your login credentials confidential. You are responsible for all activity under your account.</p>
                <h3>2. Reservations &amp; Pre-Orders</h3>
                <p>Table reservations and pre-orders are subject to restaurant availability. Please arrive on time for your booking or cancel in advance through your account if your plans change.</p>
                <h3>3. Acceptable Use</h3>
                <p>You agree not to misuse the platform, submit fraudulent bookings, or interfere with the normal operation of Savouré services.</p>
                <h3>4. Privacy</h3>
                <p>We collect and use your name, email address, and booking details solely to manage your account, reservations, and orders on Savouré.</p>
                <h3>5. Changes to Terms</h3>
                <p>Savouré may update these terms from time to time. Continued use of the platform after updates constitutes acceptance of the revised terms.</p>
            </div>
            <div class="modal-foot">
                <button type="button" id="accept-terms-btn" class="btn btn-primary">I Agree</button>
            </div>
        </div>
    </div>

    <script src="../js/signup.js"></script>
</body>
</html>