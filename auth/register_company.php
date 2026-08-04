<?php
include("../config/db.php");
session_start();

$errors  = [];
$success = '';

if ($_SERVER["REQUEST_METHOD"] === "POST") {

    $email        = trim($_POST['email'] ?? '');
    $password     = $_POST['password'] ?? '';
    $confirm      = $_POST['confirm_password'] ?? '';
    $company_name = trim($_POST['company_name'] ?? '');
    $description  = trim($_POST['description'] ?? '');
    $phone        = trim($_POST['phone'] ?? '');
    $country_code = strtoupper(trim($_POST['country_code'] ?? ''));
    $accept_terms = isset($_POST['accept_terms']);

    /* ── VALIDATION ── */
    if (empty($email) || empty($password) || empty($company_name) || empty($phone) || empty($country_code)) {
        $errors[] = "Please fill in all required fields.";
    }

    if (!filter_var($email, FILTER_VALIDATE_EMAIL)) {
        $errors[] = "Invalid email format.";
    }

    if (strlen($password) < 8) {
        $errors[] = "Password must be at least 8 characters.";
    }

    if (!preg_match("/[A-Z]/", $password)) {
        $errors[] = "Needs at least 1 uppercase letter.";
    }

    if (!preg_match("/[a-z]/", $password)) {
        $errors[] = "Needs at least 1 lowercase letter.";
    }

    if (!preg_match("/[0-9]/", $password)) {
        $errors[] = "Needs at least 1 number.";
    }

    if (!preg_match("/[@$!%*?&#]/", $password)) {
        $errors[] = "Needs at least 1 special character.";
    }

    if ($password !== $confirm) {
        $errors[] = "Passwords do not match.";
    }

    if (!$accept_terms) {
        $errors[] = "You must accept the terms & policies.";
    }

    /* ── CHECK EMAIL EXISTS ── */
    $stmt = $conn->prepare("SELECT id FROM users WHERE email = ?");
    $stmt->bind_param("s", $email);
    $stmt->execute();

    if ($stmt->get_result()->num_rows > 0) {
        $errors[] = "Email already registered.";
    }
    $stmt->close();

    /* ── FILE UPLOAD ── */
    $doc_file = null;
    $target_dir = "../uploads/docs/";

    if (!isset($_FILES['company_document']) || $_FILES['company_document']['name'] === '') {
        $errors[] = "Product Guarantee Certificate is required.";
    }

    if (empty($errors)) {

        $allowed   = ['application/pdf','image/jpeg','image/png'];
        $file_type = mime_content_type($_FILES['company_document']['tmp_name']);

        if (!in_array($file_type, $allowed)) {
            $errors[] = "Only PDF, JPG, PNG allowed.";
        }

        if ($_FILES['company_document']['size'] > 5 * 1024 * 1024) {
            $errors[] = "Document must be under 5MB.";
        }

        if (empty($errors)) {

            if (!is_dir($target_dir)) {
                mkdir($target_dir, 0777, true);
            }

            $doc_file = uniqid() . '_cert_' . basename($_FILES['company_document']['name']);

            move_uploaded_file(
                $_FILES['company_document']['tmp_name'],
                $target_dir . $doc_file
            );
        }
    }

    /* ── INSERT DATABASE ── */
    if (empty($errors)) {

        $hashed = password_hash($password, PASSWORD_DEFAULT);

        $conn->begin_transaction();

        try {

            // insert user
            $stmt = $conn->prepare("
                INSERT INTO users (email, password, role_id, phone, country_code)
                VALUES (?, ?, 2, ?, ?)
            ");
            $stmt->bind_param("ssss", $email, $hashed, $phone, $country_code);
            $stmt->execute();

            $user_id = $stmt->insert_id;
            $stmt->close();

            // insert company
            $status = 2;

            $stmt = $conn->prepare("
                INSERT INTO companies 
                (user_id, name, description, phone, status, document_path)
                VALUES (?, ?, ?, ?, ?, ?)
            ");

            $stmt->bind_param(
                "isssis",
                $user_id,
                $company_name,
                $description,
                $phone,
                $status,
                $doc_file
            );

            $stmt->execute();
            $stmt->close();

            $conn->commit();

            session_regenerate_id(true);

            $success = "Company registered! Pending admin approval.";
            $_POST = [];

        } catch (Exception $e) {

            $conn->rollback();
            $errors[] = "Registration failed. Please try again.";
        }
    
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Register Company — Sigma Smart Tech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-auth.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/intl-tel-input/18.2.1/css/intlTelInput.css">
</head>
  <style>
    /* Custom Fix for intl-tel-input dropdown appearance */
    .iti { width: 100%; }
    .iti__country-list {
        max-width: 300px; /* Prevents it from being too wide */
        white-space: normal;
        background-color: #fff;
        border: 1px solid #ddd;
        box-shadow: 0 4px 10px rgba(0,0,0,0.1);
        border-radius: 4px;
        z-index: 9999;
    }
    .iti__country {
        padding: 8px 10px;
        font-size: 14px;
    }
    .iti__flag-container {
        padding: 2px;
    }
    /* Ensure the input itself follows the theme's style */
    #phone_display {
        padding-left: 52px !important; /* Adjust based on dial code */
    }
  </style>
<body class="auth-body">

<div class="auth-split auth-split--wide">

  <!-- ── Left ── -->
  <div class="auth-panel-left">
    <div class="auth-brand">
      <a href="../index.php" class="auth-brand-logo">
        <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Logo">
        <span>Sigma <em>Smart Tech</em></span>
      </a>
      <h2>Grow your business <span>with us</span></h2>
      <p>Join our marketplace and reach thousands of customers across Lebanon and beyond.</p>
      <ul class="auth-features">
        <li>Easy product listing & management</li>
        <li>Automatic commission system</li>
        <li>Air & sea shipping integration</li>
        <li>Real-time order tracking</li>
        <li>Dedicated company dashboard</li>
      </ul>
    </div>
  </div>

  <!-- ── Right ── -->
  <div class="auth-panel-right">
    <div class="auth-form-head">
      <h1>Register as a Company</h1>
      <p>Start selling — pending admin approval</p>
    </div>

    <?php if (!empty($errors)): ?>
      <div class="auth-error">
        <ul><?php foreach ($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
      </div>
    <?php endif; ?>
    <?php if ($success): ?>
      <div class="auth-success"><?= htmlspecialchars($success) ?></div>
    <?php endif; ?>

    <form method="POST" enctype="multipart/form-data" style="width:100%;">

      <div class="auth-section">Account Credentials</div>

      <div class="auth-row">
        <label class="auth-label">Email Address *</label>
        <input type="email" name="email" placeholder="company@example.com" required
               value="<?= htmlspecialchars($_POST['email'] ?? '') ?>">
      </div>
      <div class="auth-row">
        <label class="auth-label">Password *</label>
        <div class="pw-wrap">
          <input type="password" name="password" id="pw" placeholder="Create a strong password" required>
          <button type="button" class="pw-toggle" onclick="togglePwd('pw',this)">Show</button>
        </div>
      </div>
      <div class="auth-row">
        <label class="auth-label">Confirm Password *</label>
        <input type="password" name="confirm_password" placeholder="Repeat your password" required>
      </div>

      <div class="auth-section">Company Information</div>

      <div class="auth-row">
        <label class="auth-label">Company Name *</label>
        <input type="text" name="company_name" placeholder="Your company name" required
               value="<?= htmlspecialchars($_POST['company_name'] ?? '') ?>">
      </div>
      <div class="auth-row">
        <label class="auth-label">Company Description</label>
        <textarea name="description" placeholder="Brief description (optional)"><?= htmlspecialchars($_POST['description'] ?? '') ?></textarea>
      </div>
      <div class="auth-row">
        <label class="auth-label">Phone Number *</label>
        <input id="phone_display" type="tel" placeholder="Enter phone number"  required>
        <input type="hidden" name="phone" id="phone_full">
        <input type="hidden" name="country_code" id="country_code">
      </div>
      <div class="auth-row">
        <label class="auth-label">Product Guarantee Certificate * <span style="color:var(--rd-text-muted);font-size:10px;text-transform:none;">(PDF/JPG/PNG, max 5MB)</span></label>
        <input type="file" name="company_document" accept=".pdf,.jpg,.jpeg,.png" required >
      </div>

      <div class="terms-wrap">
        <label>
          <input type="checkbox" name="accept_terms" value="1" <?= isset($_POST['accept_terms']) ? 'checked' : '' ?>>
          I accept the company terms &amp; policies
        </label>
        <ul class="terms-list">
          <li>No offensive or misleading company names</li>
          <li>No unauthorized brand logos or trademarks</li>
          <li>Must provide a verified legal company document</li>
        </ul>
      </div>

      <button type="submit" class="auth-submit">Register Company →</button>
    </form>

    <div class="auth-note">
  <div class="auth-note-row">
    <span>Already have an account?</span>
    <a href="login.php">Sign In</a>
  </div>
  <div class="auth-note-row">
    <span>Want to shop instead?</span>
    <a href="register.php">Register as Customer</a>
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
  if (!iti.isValidNumber()) {
    alert("Please enter a valid phone number.");
    return false;
}
  document.getElementById("phone_full").value = iti.getNumber();
 document.getElementById("country_code").value =  iti.getSelectedCountryData().iso2.toUpperCase();
};

</script>
</body>
</html>