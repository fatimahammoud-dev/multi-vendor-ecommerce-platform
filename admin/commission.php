<?php
ini_set('display_errors', 1);
error_reporting(E_ALL);

include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

// UPDATE
if (isset($_POST['action']) && $_POST['action'] === 'update') {
    $percentage = floatval($_POST['commission']);
    $stmt = $conn->prepare("UPDATE settings SET admin_commission_percentage=? WHERE id=1");
    $stmt->bind_param("d", $percentage);
    $stmt->execute();
    $success = true;
    header("Location: commission.php?saved=1"); exit;
}

// GET current value
$result  = $conn->query("SELECT admin_commission_percentage FROM settings WHERE id=1");
$data    = $result->fetch_assoc();
$current = $data['admin_commission_percentage'] ?? 0;

// Example calculations
$ex100  = number_format(100  * $current / 100, 2);
$ex500  = number_format(500  * $current / 100, 2);
$ex1000 = number_format(1000 * $current / 100, 2);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Commission — Sigma SmartTech Admin</title>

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
        <span style="color:var(--admin-text-1)">Commission</span>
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
        <h1 class="admin-page-title">Commission Settings</h1>
        <p class="admin-page-subtitle">Set the platform commission percentage applied to all orders</p>
      </div>
    </div>

    <?php if (isset($_GET['saved'])): ?>
    <div style="
      background:rgba(34,197,94,0.08);
      border:1px solid rgba(34,197,94,0.2);
      color:#86efac;
      padding:12px 16px;
      border-radius:var(--admin-radius-sm);
      font-size:13.5px;
      font-weight:500;
      margin-bottom:20px;
      display:flex;
      align-items:center;
      gap:8px;
      font-family:var(--admin-font);
    ">
      <i class="fas fa-check-circle"></i> Commission updated successfully.
    </div>
    <?php endif; ?>

    <!-- Preview Cards -->
    <div class="commission-preview-grid">
      <div class="comm-prev-card">
        <div class="comm-prev-label">Current Rate</div>
        <div class="comm-prev-val"><?= $current ?>%</div>
      </div>
      <div class="comm-prev-card">
        <div class="comm-prev-label">On $500 Order</div>
        <div class="comm-prev-val">$<?= $ex500 ?></div>
      </div>
      <div class="comm-prev-card">
        <div class="comm-prev-label">On $1,000 Order</div>
        <div class="comm-prev-val">$<?= $ex1000 ?></div>
      </div>
    </div>

    <!-- Form Card -->
    <div class="admin-form-card">
      <div class="admin-form-card-head">
        <h2>Update Commission Rate</h2>
      </div>
      <div class="admin-form-card-body">
        <form method="POST">
          <input type="hidden" name="action" value="update">

          <div class="admin-form-row">
            <label class="admin-form-label">Commission Percentage (%)</label>
            <input
              type="number"
              name="commission"
              step="0.01"
              min="0"
              max="100"
              value="<?= htmlspecialchars($current) ?>"
              required
              style="max-width:240px"
              oninput="updatePreview(this.value)"
            >
          </div>

          <!-- Live preview -->
          <div class="admin-form-row">
            <label class="admin-form-label">Live Example Preview</label>
            <div class="admin-info-box">
              <div class="admin-info-box-label">On a $100 order, you earn:</div>
              <div class="admin-info-box-val" id="livePreview">$<?= $ex100 ?></div>
              <div class="admin-info-box-sub">Based on the value entered above</div>
            </div>
          </div>

          <button type="submit" class="btn-save-form">
            <i class="fas fa-save"></i> Save Changes
          </button>
        </form>
      </div>
    </div>

  </main>
</div>

<script>
function updatePreview(val) {
  const pct = parseFloat(val) || 0;
  document.getElementById('livePreview').textContent = '$' + (100 * pct / 100).toFixed(2);
}
</script>

</body>
</html>