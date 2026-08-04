<?php
include('../config/db.php');
$token = $_GET['token'] ?? '';
$stmt = $conn->prepare("SELECT * FROM users WHERE reset_token=? AND reset_expiry > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
if ($stmt->get_result()->num_rows == 0) die("Invalid or expired token.");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Reset Password — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-auth.css">
</head>
<body class="auth-body">

<div class="auth-split">
  <div class="auth-panel-left">
    <div class="auth-brand">
      <a href="../index.php" class="auth-brand-logo">
        <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Logo">
        <span>Sigma <em>SmartTech</em></span>
      </a>
      <h2>Create a <span>new password</span></h2>
      <p>Choose a strong password to keep your account secure.</p>
      <ul class="auth-features">
        <li>At least 8 characters</li>
        <li>Mix of uppercase & lowercase</li>
        <li>Include numbers & symbols</li>
      </ul>
    </div>
  </div>

  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Reset Password</h1>
      <p>Enter your new password below</p>
    </div>

    <form method="POST" action="update_password.php" style="width:100%;">
      <input type="hidden" name="token" value="<?= htmlspecialchars($token) ?>">
      <div class="auth-row">
        <label class="auth-label">New Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="pw" placeholder="Enter new password" required>
          <button type="button" class="pw-toggle" onclick="togglePwd('pw',this)">Show</button>
        </div>
      </div>
      <button type="submit" class="auth-submit">Update Password →</button>
    </form>

    <div class="auth-note">
  <div class="auth-note-row">
    <span>Done?</span>
    <a href="login.php">← Go to Login</a>
  </div>
  <div class="auth-note-row">
    <span>Just browsing?</span>
    <a href="../index.php">← Back to Home</a>
  </div>
</div>
  </div>
</div>

<script>
function togglePwd(id, btn) {
  const p = document.getElementById(id);
  p.type = p.type === 'password' ? 'text' : 'password';
  btn.textContent = p.type === 'password' ? 'Show' : 'Hide';
}
</script>
</body>
</html>