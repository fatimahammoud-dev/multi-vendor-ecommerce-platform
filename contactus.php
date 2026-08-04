<!--pages: contactus.php  -->

<?php 
include("config/db.php"); 
session_start();

$message_sent = false;

if(isset($_POST['send'])) {
    $name    = htmlspecialchars($_POST['name']);
    $email   = htmlspecialchars($_POST['email']);
    $subject = htmlspecialchars($_POST['subject']);
    $message = htmlspecialchars($_POST['message']);

    $stmt = $conn->prepare("INSERT INTO contact_messages (name, email, subject, message) VALUES (?, ?, ?, ?)");
    $stmt->bind_param("ssss", $name, $email, $subject, $message);
    if($stmt->execute()) $message_sent = true;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include("includes/header.php"); ?>
  <title>Contact Us — Sigma SmartTech</title>
  <link rel="stylesheet" href="assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="assets/css/redesign/layouts/rd-customer-pages.css">
  <link rel="stylesheet" href="assets/css/redesign/pages/rd-customer-home.css">
</head>
<body class="shop-body">

<?php include("includes/navbar.php"); ?>

<!-- Hero -->
<div class="hero">
  <h1>Contact <span>Sigma Smart Tech</span></h1>
  <p>We'd love to hear from you.</p>
  <p>Send us a message and we'll respond as soon as possible.</p>
</div>

<!-- Contact Section -->
<div class="rd-page" style="max-width:680px;">

  <div style="background:var(--rd-bg-surface);border:1px solid var(--rd-border);border-radius:var(--rd-radius-lg);padding:20px 24px;margin-bottom:24px;font-size:14px;color:var(--rd-text-muted);line-height:1.75;text-align:center;">
    Sigma SmartTech is a forward-thinking technology company delivering smart solutions and digital systems.
    Our mission is to make life smarter, easier, and more efficient by combining innovation with real-world applications.
  </div>

  <?php if($message_sent): ?>
    <div class="rd-alert rd-alert-success" style="margin-bottom:20px;">
      ✅ Your message has been sent successfully!
    </div>
  <?php endif; ?>

  <div class="rd-form-card">
    <div class="rd-form-card-head"><h2>Send us a Message</h2></div>
    <div class="rd-form-body">
      <form method="POST">
        <div class="rd-form-row">
          <label class="rd-form-label">Your Name *</label>
          <input type="text" name="name" placeholder="Full name" required>
        </div>
        <div class="rd-form-row">
          <label class="rd-form-label">Email Address *</label>
          <input type="email" name="email" placeholder="you@example.com" required>
        </div>
        <div class="rd-form-row">
          <label class="rd-form-label">Subject *</label>
          <input type="text" name="subject" placeholder="What's this about?" required>
        </div>
        <div class="rd-form-row">
          <label class="rd-form-label">Message *</label>
          <textarea name="message" placeholder="Write your message here..." rows="5" required
            style="width:100%;padding:11px 14px;background:var(--rd-bg-surface);border:1px solid rgba(255,255,255,0.08);border-radius:var(--rd-radius-md);color:var(--rd-text-primary);font-size:14px;font-family:var(--rd-font);resize:vertical;outline:none;box-sizing:border-box;transition:var(--rd-transition);"
            onfocus="this.style.borderColor='var(--rd-primary)'"
            onblur="this.style.borderColor='rgba(255,255,255,0.08)'"></textarea>
        </div>
        <button type="submit" name="send" class="rd-place-order">Send Message →</button>
      </form>
    </div>
  </div>

</div>

<!-- Footer -->
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <a href="index.php" class="footer-logo-wrap">
        <img src="assets/images/logo.jpeg" alt="Sigma Smart Tech">
        <span class="footer-brand-name">Sigma <em>SmartTech</em></span>
      </a>
      <p class="footer-brand-desc">Your trusted multi-vendor marketplace for tech, smart solutions, and more.</p>
      <div class="footer-social">
        <a href="https://wa.me/96171108823" target="_blank" class="fs-whatsapp"><i class="fab fa-whatsapp"></i></a>
        <a href="https://www.facebook.com/sigmasmartech" target="_blank" class="fs-facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="https://instagram.com/sigmasmartech" target="_blank" class="fs-instagram"><i class="fab fa-instagram"></i></a>
        <a href="https://tiktok.com/@sigma.smart.tech" target="_blank" class="fs-tiktok"><i class="fab fa-tiktok"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4 class="footer-col-title">Quick Links</h4>
      <ul class="footer-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="auth/login.php">Sign In</a></li>
        <li><a href="auth/register.php">Create Account</a></li>
        <li><a href="auth/register_company.php">Sell With Us</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4 class="footer-col-title">Get In Touch</h4>
      <ul class="footer-links">
        <li><a href="https://wa.me/96171108823" target="_blank"> WhatsApp Us</a></li>
        <li><a href="https://www.facebook.com/sigmasmartech" target="_blank"> Facebook</a></li>
        <li><a href="https://instagram.com/sigmasmartech" target="_blank"> Instagram</a></li>
        <li><a href="https://tiktok.com/@sigma.smart.tech" target="_blank"> TikTok</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom-bar">
    <p>&copy; <?= date('Y') ?> <strong>Sigma SmartTech</strong>. All rights reserved.</p>
  </div>
</footer>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>