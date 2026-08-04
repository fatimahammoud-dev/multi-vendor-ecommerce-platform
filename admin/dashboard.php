<?php
include('../config/db.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

$products_pending  = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='pending'")->fetch_assoc()['c'];
$products_approved = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='approved'")->fetch_assoc()['c'];
$products_rejected = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='rejected'")->fetch_assoc()['c'];
$customers_count   = $conn->query("SELECT COUNT(*) AS c FROM users WHERE role_id=3")->fetch_assoc()['c'];
$shipping_count    = $conn->query("SELECT COUNT(*) AS c FROM shipping_rules")->fetch_assoc()['c'];

$recent_orders = $conn->query("
    SELECT o.id, o.created_at, o.status, o.total_price,
           u.username
    FROM orders o
    JOIN users u ON o.user_id = u.id
    ORDER BY o.created_at DESC
    LIMIT 5
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Dashboard — Sigma SmartTech Admin</title>

  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-dashboard.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span>
        <span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Dashboard</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <span class="topbar-greeting">Welcome back, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
    </div>
  </header>

  <main class="admin-content">

    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Dashboard</h1>
        <p class="admin-page-subtitle">Overview of your marketplace activity</p>
      </div>
    </div>

    <!-- Stat Cards -->
    <div class="admin-stats-grid">

      <div class="admin-stat-card sc-pending">
        <div class="stat-icon-wrap">
          <i data-lucide="clock"></i>
        </div>
        <div class="stat-value"><?= $products_pending ?></div>
        <div class="stat-label">Pending Products</div>
      </div>

      <div class="admin-stat-card sc-approved">
        <div class="stat-icon-wrap">
          <i data-lucide="check-circle"></i>
        </div>
        <div class="stat-value"><?= $products_approved ?></div>
        <div class="stat-label">Approved Products</div>
      </div>

      <div class="admin-stat-card sc-rejected">
        <div class="stat-icon-wrap">
          <i data-lucide="x-circle"></i>
        </div>
        <div class="stat-value"><?= $products_rejected ?></div>
        <div class="stat-label">Rejected Products</div>
      </div>

      <div class="admin-stat-card sc-users">
        <div class="stat-icon-wrap">
          <i data-lucide="users"></i>
        </div>
        <div class="stat-value"><?= $customers_count ?></div>
        <div class="stat-label">Customers</div>
      </div>

      <div class="admin-stat-card sc-ship">
        <div class="stat-icon-wrap">
          <i data-lucide="truck"></i>
        </div>
        <div class="stat-value"><?= $shipping_count ?></div>
        <div class="stat-label">Shipping Rules</div>
      </div>

    </div>

    <!-- Quick Actions -->
    <div class="admin-quick-grid">

      <a href="approve_product.php" class="admin-quick-card">
        <div class="quick-icon-wrap"><i data-lucide="package"></i></div>
        <div>
          <div class="quick-label">Review Products</div>
          <div class="quick-desc"><?= $products_pending ?> pending</div>
        </div>
      </a>

      <a href="companies.php" class="admin-quick-card">
        <div class="quick-icon-wrap"><i data-lucide="building-2"></i></div>
        <div>
          <div class="quick-label">Manage Companies</div>
          <div class="quick-desc">View all sellers</div>
        </div>
      </a>

      <a href="shipping_rules.php" class="admin-quick-card">
        <div class="quick-icon-wrap"><i data-lucide="truck"></i></div>
        <div>
          <div class="quick-label">Shipping Rules</div>
          <div class="quick-desc"><?= $shipping_count ?> rules active</div>
        </div>
      </a>

      <a href="admin_orders.php" class="admin-quick-card">
        <div class="quick-icon-wrap"><i data-lucide="shopping-cart"></i></div>
        <div>
          <div class="quick-label">Orders</div>
          <div class="quick-desc">Manage all orders</div>
        </div>
      </a>

    </div>

    <!-- Recent Orders -->
    <?php if ($recent_orders && $recent_orders->num_rows > 0): ?>
    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">Recent Orders</h2>
        <a href="admin_orders.php" class="admin-btn admin-btn-ghost admin-btn-sm">View All →</a>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Customer</th>
              <th>Date</th>
              <th>Total</th>
              <th>Status</th>
            </tr>
          </thead>
          <tbody>
            <?php while ($order = $recent_orders->fetch_assoc()): ?>
            <tr>
              <td style="font-family:var(--admin-mono);color:var(--admin-text-1);font-weight:600">#<?= $order['id'] ?></td>
              <td><?= htmlspecialchars($order['username']) ?></td>
              <td style="color:var(--admin-text-3)"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
              <td style="color:var(--admin-accent);font-weight:700">$<?= number_format($order['total_price'], 2) ?></td>
              <td>
                <?php
                  $st  = strtolower($order['status'] ?? 'pending');
                  $map = ['pending'=>'badge-pending','approved'=>'badge-approved','rejected'=>'badge-rejected','shipped'=>'badge-shipped'];
                  $cls = $map[$st] ?? 'badge-info';
                ?>
                <span class="admin-badge <?= $cls ?>"><?= htmlspecialchars($order['status']) ?></span>
              </td>
            </tr>
            <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>
    <?php endif; ?>

  </main>
</div>

</body>
</html>