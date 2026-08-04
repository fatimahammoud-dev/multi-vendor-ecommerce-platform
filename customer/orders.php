<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../auth/login.php"); exit;
}

if (!isset($_SESSION['token'])) $_SESSION['token'] = bin2hex(random_bytes(32));

$customer_id = (int)$_SESSION['user_id'];

$orders = $conn->query("SELECT o.id, o.total_price, o.status, o.created_at, COUNT(oi.id) AS item_count, COALESCE(GROUP_CONCAT(DISTINCT p.name SEPARATOR ', '), 'No items') AS products FROM orders o LEFT JOIN order_items oi ON o.id = oi.order_id LEFT JOIN products p ON oi.product_id = p.id WHERE o.user_id = $customer_id GROUP BY o.id ORDER BY o.created_at DESC");

if (isset($_POST['clear_all'])) {
    if (!isset($_POST['token']) || $_POST['token'] !== $_SESSION['token']) die("Invalid token.");
    $conn->query("DELETE oi FROM order_items oi JOIN orders o ON oi.order_id = o.id WHERE o.user_id = $customer_id");
    $conn->query("DELETE FROM orders WHERE user_id = $customer_id");
    header("Location: orders.php"); exit;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>My Orders — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<div class="rd-page">
  <div class="rd-page-header">
    <h1 class="rd-page-title">My Orders</h1>
    <a href="home.php" class="rd-back-link">← Back to Shop</a>
  </div>

  <?php if ($orders->num_rows === 0): ?>
    <div class="rd-orders-table-wrap">
      <div class="cart-empty-state">
        <div class="cart-empty-icon">📋</div>
        <p>No orders yet.</p>
        <a href="home.php" class="btn-browse">Start Shopping</a>
      </div>
    </div>
  <?php else: ?>
    <div class="rd-orders-table-wrap">
      <table class="rd-table">
        <thead>
          <tr>
            <th>Order #</th>
            <th>Products</th>
            <th>Items</th>
            <th>Total</th>
            
            <th>Date</th>
          </tr>
        </thead>
        <tbody>
          <?php while ($order = $orders->fetch_assoc()): ?>
           
            <tr>
              <td><strong>#<?= $order['id'] ?></strong></td>
              <td style="max-width:200px;overflow:hidden;text-overflow:ellipsis;white-space:nowrap;">
                <?= $order['products'] !== 'No items' ? htmlspecialchars($order['products']) : '<span style="color:var(--rd-text-muted)">No products</span>' ?>
              </td>
              <td><?= $order['item_count'] > 0 ? $order['item_count'].' items' : '0 items' ?></td>
              <td style="color:var(--rd-primary);font-weight:700;">$<?= number_format($order['total_price'], 2) ?></td>
             
              <td style="color:var(--rd-text-muted);font-size:13px;"><?= date('M d, Y', strtotime($order['created_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
        </tbody>
      </table>
    </div>

    <div style="margin-top:16px; text-align:right;">
      <form method="POST">
        <input type="hidden" name="token" value="<?= $_SESSION['token'] ?>">
        <button type="submit" name="clear_all" class="rd-clear-btn">Clear All Orders</button>
      </form>
    </div>
  <?php endif; ?>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>