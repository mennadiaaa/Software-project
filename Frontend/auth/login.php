<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Login · Savouré</title>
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
    </style>
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <form id="login-form" class="modal">
        <div class="modal-head">
            <h2 class="modal-title">Log in to Savouré</h2>
        </div>
        <div class="modal-body">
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
            </div>
            <p style="margin:6px 0 0;font-size:.8rem;"><a href="forgot_password.php">Forgot password?</a></p>
            <p id="login-error" style="color:#8B2635;font-size:.8rem;"></p>
        </div>
        <div class="modal-foot">
            <a href="signup.php" style="margin-right:auto;font-size:.85rem;">Create account</a>
            <button type="submit" class="btn btn-primary">Login</button>
        </div>
    </form>
    <script src="../js/login.js"></script>
</body>
</html>