<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Reset password · Savouré</title>
    <link rel="stylesheet" href="../styles/staff.css">
</head>
<body style="display:flex;align-items:center;justify-content:center;min-height:100vh;">
    <form id="reset-form" class="modal">
        <div class="modal-head">
            <h2 class="modal-title">Choose a new password</h2>
        </div>
        <div class="modal-body">
            <div class="form-group">
                <label class="form-label" for="password">New password</label>
                <input type="password" id="password" class="form-control" required>
            </div>
            <div class="form-group">
                <label class="form-label" for="password2">Confirm new password</label>
                <input type="password" id="password2" class="form-control" required>
            </div>
            <p id="reset-msg" style="font-size:.8rem;color:#8B2635;"></p>
        </div>
        <div class="modal-foot">
            <a href="login.php" style="margin-right:auto;font-size:.85rem;">Back to login</a>
            <button type="submit" class="btn btn-primary">Reset password</button>
        </div>
    </form>
    <script src="../js/passwordRules.js"></script>
    <script src="../js/resetPassword.js"></script>
</body>
</html>