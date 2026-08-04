<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);
include('../config/db.php');
session_start();

$errors = [];
if (isset($_POST['register'])) {
    $username = trim($_POST['username']);
    $email    = trim($_POST['email']);
    $password = $_POST['password'];
    $role_id  = 3;
    $phone    = trim($_POST['phone'] ?? '');
    $country  = trim($_POST['country'] ?? '');

    if (strlen($password) < 8)                  $errors[] = "Password must be at least 8 characters.";
    if (!preg_match("/[A-Z]/", $password))       $errors[] = "Needs at least 1 uppercase letter.";
    if (!preg_match("/[a-z]/", $password))       $errors[] = "Needs at least 1 lowercase letter.";
    if (!preg_match("/[0-9]/", $password))       $errors[] = "Needs at least 1 number.";
    if (!preg_match("/[@$!%*?&#]/", $password))  $errors[] = "Needs at least 1 special character.";
    if (empty($phone))                           $errors[] = "Phone number is required.";

    $check = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $check->bind_param("s", $email);
    $check->execute();
    if ($check->get_result()->num_rows > 0) $errors[] = "Email already registered.";

    if (empty($errors)) {
        $hashed = password_hash($password, PASSWORD_DEFAULT);
        $stmt = $conn->prepare("INSERT INTO users (username, email, password, role_id, phone, country_code) VALUES (?, ?, ?, ?, ?, ?)");
        $stmt->bind_param("sssiss", $username, $email, $hashed, $role_id, $phone, $country);
        $stmt->execute();
        $_SESSION['user_id']  = $stmt->insert_id;
        $_SESSION['role_id']  = $role_id;
        $_SESSION['username'] = $username;
        header("Location: ../customer/home.php"); exit();
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Register — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/18.2.1/css/intlTelInput.css">
</head>
<body class="auth-body">

<div class="auth-split">

  <!-- ── Left ── -->
  <div class="auth-panel-left">
    <div class="auth-brand">
      <a href="../index.php" class="auth-brand-logo">
        <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Logo">
        <span>Sigma <em>Smart Tech</em></span>
      </a>
      <h2>Start shopping <span>smarter</span> today</h2>
      <p>Create your free account and get access to hundreds of tech products from verified sellers.</p>
      <ul class="auth-features">
        <li>Free to join — no hidden fees</li>
        <li>Track all your orders in one place</li>
        <li>Leave reviews & help the community</li>
        <li>Exclusive deals for members</li>
      </ul>
    </div>
  </div>

  <!-- ── Right ── -->
  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Create Account</h1>
      <p>Join us as a customer — it's free</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="auth-error">
        <ul><?php foreach ($errors as $e) echo "<li>" . htmlspecialchars($e) . "</li>"; ?></ul>
      </div>
    <?php endif; ?>

    <form method="POST" style="width:100%;">
      <div class="auth-row">
        <label class="auth-label">Username</label>
        <input type="text" name="username" placeholder="Choose a username" required
               value="<?= htmlspecialchars($_POST['username'] ?? '') ?>">
      </div>
      <div class="auth-row">
        <label class="auth-label">Email Address</label>
        <input type="email" name="email" placeholder="you@example.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="auth-row">
        <label class="auth-label">Password</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="pw" placeholder="Create a strong password" required>
          <button type="button" class="pw-toggle" onclick="togglePwd('pw',this)">Show</button>
        </div>
      </div>
      <div class="auth-row">
        <label class="auth-label">Phone Number</label>
        <input id="phone_display" type="tel" placeholder="Enter your phone" required>
        <input type="hidden" name="phone" id="phone_full">
        <input type="hidden" name="country" id="country">
      </div>
      <button type="submit" name="register" class="auth-submit">Create Account →</button>
    </form>

    <div class="auth-note">
  <div class="auth-note-row">
    <span>Already have an account?</span>
    <a href="login.php">Sign In</a>
  </div>
  <div class="auth-note-row">
    <span>Want to sell instead?</span>
    <a href="register_company.php">Register as Company →</a>
  </div>
  <div class="auth-note-row">
    <span>Just browsing?</span>
    <a href="../index.php">← Back to Home</a>
  </div>
</div>
  </div>

</div>

<script src="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/18.2.1/js/intlTelInput.min.js"></script>
<script>
function togglePwd(id, btn) {
  const p = document.getElementById(id);
  p.type = p.type === 'password' ? 'text' : 'password';
  btn.textContent = p.type === 'password' ? 'Show' : 'Hide';
}
const iti = window.intlTelInput(document.querySelector("#phone_display"), {
  initialCountry: "lb",
  utilsScript: "https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/18.2.1/js/utils.js",
  nationalMode: true
});
document.querySelector("form").onsubmit = function () {
  document.getElementById("phone_full").value = iti.getNumber();
  document.getElementById("country").value = iti.getSelectedCountryData().iso2.toUpperCase();
};
</script>
</body>
</html>