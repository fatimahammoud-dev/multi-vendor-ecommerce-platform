<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include('../config/db.php');
session_start();

$error = '';
if (isset($_POST['login'])) {
    $email    = trim($_POST['email']);
    $password = $_POST['password'];

    $stmt = $conn->prepare("SELECT id, username, password, role_id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();
    $result = $stmt->get_result();

    if ($result->num_rows === 1) {
        $user = $result->fetch_assoc();
        if (password_verify($password, $user['password'])) {
            $_SESSION['user_id']  = $user['id'];
            $_SESSION['role_id']  = $user['role_id'];
            $_SESSION['username'] = $user['username'];

            if ($user['role_id'] == 2) {
                $stmt2 = $conn->prepare("SELECT status FROM companies WHERE user_id = ?");
                $stmt2->bind_param("i", $user['id']);
                $stmt2->execute();
                $stmt2->bind_result($status);
                $stmt2->fetch();
                $stmt2->close();
                if ($status == 0) {
                    $error = "❌ Your company account has been rejected.";
                    session_unset(); session_destroy();
                } elseif ($status != 1) {
                    $error = "⏳ Your account is pending admin approval.";
                    session_unset(); session_destroy();
                } else {
                    header("Location: ../company/dashboard.php"); exit();
                }
            } elseif ($user['role_id'] == 1) {
                header("Location: ../admin/dashboard.php"); exit();
            } else {
                header("Location: ../customer/home.php"); exit();
            }
        } else {
            $error = "❌ Incorrect password. Please try again.";
        }
    } else {
        $error = "❌ No account found with that email.";
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Login — Sigma Smart Tech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-auth.css">
</head>
<body class="auth-body">

<div class="auth-split">

  <!-- ── Left: Branding ── -->
  <div class="auth-panel-left">
    <div class="auth-brand">
      <a href="../index.php" class="auth-brand-logo">
        <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Logo">
        <span>Sigma <em>Smart Tech</em></span>
      </a>
      <h2>Your trusted <span>marketplace</span> for tech & smart solutions</h2>
      <p>Join thousands of buyers and sellers on the platform built for modern commerce.</p>
      <ul class="auth-features">
        <li>Hundreds of verified tech products</li>
        <li>Secure payments & buyer protection</li>
        <li>Fast air & sea shipping options</li>
        <li>Multi-vendor marketplace</li>
      </ul>
    </div>
  </div>

  <!-- ── Right: Form ── -->
  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Welcome back</h1>
      <p>Sign in to your account to continue</p>
    </div>

    <?php if ($error): ?>
      <div class="login-message <?= strpos($error,'pending') !== false ? 'pending' : 'error' ?>">
        <?= htmlspecialchars($error) ?>
      </div>
    <?php endif; ?>

    <form method="POST" style="width:100%;">
      <div class="auth-row">
        <label class="auth-label">Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="auth-row">
        <label class="auth-label">Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="pw" placeholder="Your password" required>
          <button type="button" class="pw-toggle" onclick="togglePwd('pw',this)">Show</button>
        </div>
      </div>
      <button type="submit" name="login" class="auth-submit">Sign In →</button>
    </form>

    <div class="auth-note">
  <div class="auth-note-row">
    <span>Forgot your password?</span>
    <a href="forgot_password.php">Reset it →</a>
  </div>
  <div class="auth-note-row">
    <span>Don't have an account?</span>
    <a href="register.php">Register</a>
  </div>
  <div class="auth-note-row">
    <span>Want to sell?</span>
    <a href="register_company.php">Register as Company →</a>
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