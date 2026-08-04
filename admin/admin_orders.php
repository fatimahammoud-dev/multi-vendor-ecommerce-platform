<?php
/**
 * admin/admin_orders.php — Redesigned
 * Path: admin/admin_orders.php
 *
 * CSS: assets/css/redesign/admin/rd-admin-orders.css
 * Backend: 100% unchanged
 */

include('../config/db.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

/* ══ Backend — لم نلمسه ══ */
$orders = $conn->query("
  SELECT
      o.id AS order_id, o.fullname, o.phone, o.email, o.address, o.city, o.country,
      o.notes, o.total_price, o.delivery_fee, o.created_at,
      GROUP_CONCAT(
        CONCAT(p.name, ' (x', oi.quantity, ') - ', c.name)
        SEPARATOR ', '
      ) AS products
  FROM orders o
  JOIN order_items oi ON o.id = oi.order_id
  JOIN products p ON oi.product_id = p.id
  JOIN companies c ON p.company_id = c.id
  GROUP BY o.id
  ORDER BY o.created_at DESC
");

/* Quick count for summary bar */
$total_orders  = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0;
$total_revenue = $conn->query("SELECT SUM(total_price) AS s FROM orders")->fetch_assoc()['s'] ?? 0;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Customer Orders — Admin</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-orders.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span><span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Orders</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <a href="dashboard.php" class="admin-btn admin-btn-ghost admin-btn-sm">← Dashboard</a>
    </div>
  </header>

  <main class="admin-content">

    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Customer Orders</h1>
        <p class="admin-page-subtitle">View all orders placed by customers across all sellers</p>
      </div>
    </div>

    <!-- Summary chips -->
    <div class="ord-summary-bar">
      <div class="ord-summary-chip">
        <div>
          <div class="chip-num"><?= number_format($total_orders) ?></div>
          <div class="chip-label">Total Orders</div>
        </div>
      </div>
      <div class="ord-summary-chip">
        <div>
          <div class="chip-num">$<?= number_format($total_revenue, 0) ?></div>
          <div class="chip-label">Total Revenue</div>
        </div>
      </div>
    </div>

    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">All Orders</h2>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>#</th>
              <th>Customer</th>
              <th>Phone</th>
              <th>Email</th>
              <th>Address</th>
              <th>Products</th>
              <th>Total</th>
              <th>Delivery</th>
              <th>Date</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $orders->fetch_assoc()): ?>
            <tr>
              <td><span class="ord-id">#<?= $row['order_id'] ?></span></td>
              <td><span class="ord-customer"><?= htmlspecialchars($row['fullname']) ?></span></td>
              <td><span class="ord-phone"><?= htmlspecialchars($row['phone']) ?></span></td>
              <td><span class="ord-email" title="<?= htmlspecialchars($row['email']) ?>"><?= htmlspecialchars($row['email']) ?></span></td>
              <td>
                <div class="ord-address">
                  <?= htmlspecialchars($row['address']) ?><br>
                  <?= htmlspecialchars($row['city'] . ', ' . $row['country']) ?>
                </div>
              </td>
              <td>
                <span class="ord-products" title="<?= htmlspecialchars($row['products']) ?>">
                  <?= htmlspecialchars($row['products']) ?>
                </span>
              </td>
              <td><span class="ord-total">$<?= number_format($row['total_price'], 2) ?></span></td>
              <td><span class="ord-fee">$<?= number_format($row['delivery_fee'], 2) ?></span></td>
              <td><span class="ord-date"><?= date('M d, Y', strtotime($row['created_at'])) ?></span></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

</body>
</html>