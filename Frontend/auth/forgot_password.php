<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Forgot password · Savouré</title>
    <link rel="stylesheet" href="../styles/staff.css">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <form id="forgot-form" class="modal">
        <div class="modal-head">
            <h2 class="modal-title">Forgot your password?</h2>
        </div>
        <div class="modal-body">
            <p style="margin-top:0;font-size:.85rem;color:#555;">Enter your email and we'll send you a link to reset it.</p>
            <div class="form-group">
                <label class="form-label" for="email">Email</label>
                <input type="email" id="email" class="form-control" required>
            </div>
            <p id="forgot-msg" style="font-size:.8rem;"></p>
        </div>
        <div class="modal-foot">
            <a href="login.php" style="margin-right:auto;font-size:.85rem;">Back to login</a>
            <button type="submit" class="btn btn-primary">Send reset link</button>
        </div>
    </form>
    <script src="../js/forgotPassword.js"></script>
</body>
</html>