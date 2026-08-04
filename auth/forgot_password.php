<?php
include('../config/db.php');
session_start();
$msg = isset($_GET['success']) ? "📩 If the email exists, a reset link was sent." : '';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Forgot Password — Sigma SmartTech</title>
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
        <span>Sigma <em>Smart Tech</em></span>
      </a>
      <h2>Reset your <span>password</span> securely</h2>
      <p>We'll send you a secure link to reset your password. Check your inbox after submitting.</p>
      <ul class="auth-features">
        <li>Secure token-based reset</li>
        <li>Link expires after 1 hour</li>
        <li>Your data stays protected</li>
      </ul>
    </div>
  </div>

  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Forgot Password</h1>
      <p>Enter your email to receive a reset link</p>
    </div>

    <?php if ($msg): ?>
      <div class="message success"><?= $msg ?></div>
    <?php endif; ?>

    <form method="POST" action="send_reset.php" style="width:100%;">
      <div class="auth-row">
        <label class="auth-label">Email Address</label>
        <input type="email" name="email" required placeholder="you@example.com">
      </div>
      <button type="submit" class="auth-submit">Send Reset Link →</button>
    </form>

    <div class="auth-note">
  <div class="auth-note-row">
    <span>Remembered your password?</span>
    <a href="login.php">← Back to Login</a>
  </div>
  <div class="auth-note-row">
    <span>Just browsing?</span>
    <a href="../index.php">← Back to Home</a>
  </div>
</div>
  </div>
</div>

</body>
</html>