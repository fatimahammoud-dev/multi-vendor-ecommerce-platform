<?php
include('../config/db.php');
$token    = $_POST['token'] ?? '';
$password = password_hash($_POST['password'], PASSWORD_DEFAULT);

$stmt = $conn->prepare("SELECT id FROM users WHERE reset_token=? AND reset_expiry > NOW()");
$stmt->bind_param("s", $token);
$stmt->execute();
$res = $stmt->get_result();
if ($res->num_rows == 0) die("Invalid token.");

$user = $res->fetch_assoc();
$stmt = $conn->prepare("UPDATE users SET password=?, reset_token=NULL, reset_expiry=NULL WHERE id=?");
$stmt->bind_param("si", $password, $user['id']);
$stmt->execute();
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Password Updated — Sigma SmartTech</title>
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
      <h2>You're all <span>set!</span></h2>
      <p>Your password has been updated. You can now sign in with your new credentials.</p>
    </div>
  </div>

  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Password Updated ✓</h1>
      <p>You can now login with your new password</p>
    </div>
    <div class="auth-success" style="width:100%;">✅ Password updated successfully!</div>
    <a href="login.php" class="auth-submit" style="margin-top:0;">Go to Login →</a>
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

</body>
</html>