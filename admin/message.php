<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

// CSRF
if (empty($_SESSION['token'])) {
    $_SESSION['token'] = bin2hex(random_bytes(32));
}

// CLEAR ALL
if (isset($_POST['clear_all']) && $_POST['token'] === $_SESSION['token']) {
    $conn->query("DELETE FROM contact_messages");
    header("Location: message.php"); exit;
}

$messages     = $conn->query("SELECT * FROM contact_messages ORDER BY created_at DESC");
$total_msgs   = $messages->num_rows;
$msgs_array   = $messages->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Messages — Sigma SmartTech Admin</title>

  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-forms.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <!-- Top Bar -->
  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span>
        <span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Messages</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <span class="topbar-greeting">Welcome back, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
    </div>
  </header>

  <main class="admin-content">

    <!-- Page Header -->
    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Contact Messages</h1>
        <p class="admin-page-subtitle">
          <?= $total_msgs ?> message<?= $total_msgs !== 1 ? 's' : '' ?> from visitors
        </p>
      </div>
    </div>

    <div class="admin-card">

      <div class="admin-card-head">
        <h2 class="admin-card-title">All Messages</h2>
        <?php if ($total_msgs > 0): ?>
          <span style="font-size:12px;color:var(--admin-text-3);font-family:var(--admin-font);">
            <?= $total_msgs ?> total
          </span>
        <?php endif; ?>
      </div>

      <?php if ($total_msgs === 0): ?>
        <div class="msgs-empty">
          <div class="msgs-empty-icon">✉️</div>
          <p>No messages yet.</p>
        </div>
      <?php else: ?>

        <div class="messages-list">
          <?php foreach ($msgs_array as $msg):
            $initial = strtoupper(substr($msg['name'], 0, 1));
          ?>
          <div class="msg-item">

            <div class="msg-item-head">
              <div class="msg-sender">
                <div class="msg-avatar"><?= htmlspecialchars($initial) ?></div>
                <div>
                  <span class="msg-sender-name"><?= htmlspecialchars($msg['name']) ?></span>
                  <span class="msg-sender-email"><?= htmlspecialchars($msg['email']) ?></span>
                </div>
              </div>
              <div class="msg-meta-right">
                <span class="msg-date">
                  <i class="fas fa-clock" style="font-size:10px;margin-right:4px;"></i>
                  <?= date('d M Y, H:i', strtotime($msg['created_at'])) ?>
                </span>
              </div>
            </div>

            <div class="msg-subject">
              <i class="fas fa-tag" style="font-size:10px;margin-right:5px;color:var(--admin-text-3)"></i>
              <?= htmlspecialchars($msg['subject']) ?>
            </div>

            <div class="msg-body">
              <?= nl2br(htmlspecialchars($msg['message'])) ?>
            </div>

          </div>
          <?php endforeach; ?>
        </div>

        <!-- Clear All Bar -->
        <div class="msgs-action-bar">
          <form method="POST" onsubmit="return confirm('Delete ALL messages? This cannot be undone.');">
            <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
            <button type="submit" name="clear_all" class="btn-clear-all">
              <i class="fas fa-trash-alt"></i> Clear All Messages
            </button>
          </form>
        </div>

      <?php endif; ?>

    </div><!-- /admin-card -->

  </main>
</div>

</body>
</html>