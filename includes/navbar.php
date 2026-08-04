<?php
if (session_status() === PHP_SESSION_NONE) {
    session_start();
}

$role = $_SESSION['role_id'] ?? null;
$user_logged_in = isset($_SESSION['user_id']);

$home = "/ecommerce/index.php";
if ($role == 3) {
    $home = "/ecommerce/customer/home.php";
}
?>

<link rel="stylesheet" href="/ecommerce/ai/assets/chat.css">

<nav class="navbar">

  <div class="logo">
    <a href="<?= $home ?>">
      <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Sigma SmartTech">
    </a>
  </div>

  <div class="nav-links" id="navLinks">

    <a href="<?= $home ?>">Home</a>

    <?php if (!isset($_SESSION['user_id'])): ?>
      <!-- Guest -->
      <a href="/ecommerce/About.php">About Us</a>
      <a href="/ecommerce/auth/login.php">Sign in </a>
      <a href="/ecommerce/contactus.php">Contact Us</a>
      <a href="/ecommerce/auth/register.php">Register</a>

    <?php elseif ($role == 3): ?>
      <!-- Customer -->
      <a href="/ecommerce/customer/cart.php">Cart</a>
      <a href="/ecommerce/customer/orders.php">My Orders</a>
      <a href="/ecommerce/contactus.php">Contact Us</a>
      <a href="/ecommerce/auth/logout.php" class="logout-link">Logout</a>

    <?php endif; ?>

  </div>

  <div class="nav-toggle"
       onclick="document.getElementById('navLinks').classList.toggle('open')">
    <span></span><span></span><span></span>
  </div>

</nav>

<!-- ======================================================
     AI Chatbot — خارج الـ nav تماماً
     position:fixed يخليه يطفو فوق كل شيء
====================================================== -->

<!-- زر الفتح -->
<button id="ai-chat-button">
    💬 AI Assistant
</button>

<!-- نافذة الـ chatbot -->
<div id="ai-chat-box">

    <!-- Header -->
    <div id="ai-chat-header">
        <div class="header-info">
            <div class="avatar">🤖</div>
            <div class="header-text">
                <h4>مساعد Sigma</h4>
                <span>● متاح الآن</span>
            </div>
        </div>
        <button id="ai-close-btn">✕</button>
    </div>

    <!-- الرسائل -->
    <div id="ai-messages">
        <div class="welcome-msg">مرحباً! كيف يمكنني مساعدتك؟ 👋</div>
    </div>

    <!-- Input -->
    <div id="ai-chat-input-area">
        <input type="text" id="ai-input" placeholder="اكتب سؤالك...">
        <button id="ai-send-btn">
            ➤
        </button>
    </div>

</div>

<script src="/ecommerce/ai/assets/chat.js"></script>