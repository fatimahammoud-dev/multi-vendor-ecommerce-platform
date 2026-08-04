<?php
// Path: company/orders.php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id      = $_SESSION['user_id'];
$company      = $conn->query("SELECT name FROM companies WHERE user_id=$user_id")->fetch_assoc();
$company_name = $company['name'] ?? 'Company';

$stmt = $conn->prepare("
    SELECT
        o.id AS order_id,
        GROUP_CONCAT(
            CONCAT(p.name, ' (x', oi.quantity, ')')
            SEPARATOR '||'
        ) AS products
    FROM orders o
    JOIN order_items oi ON o.id = oi.order_id
    JOIN products p ON oi.product_id = p.id
    JOIN companies c ON p.company_id = c.id
    WHERE c.user_id = ?
    GROUP BY o.id
    ORDER BY o.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$active_page = 'orders';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Orders — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-pages.css">
</head>
<body class="co-panel">

<?php include('../includes/company_sidebar.php'); ?>

<div class="co-main">
  <header class="co-topbar">
    <div class="co-topbar-left">
      <button class="co-menu-toggle" id="menuToggle">
        <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="co-topbar-title">Orders</div>
        <div class="co-breadcrumb"><span>Dashboard</span> / Orders</div>
      </div>
    </div>
  </header>

  <main class="co-content">
    <div class="co-page-header">
      <div>
        <div class="co-page-title">Company Orders</div>
        <div class="co-page-sub">All orders containing your products</div>
      </div>
    </div>

    <div class="co-panel">
      <div class="co-panel-head">
        <div class="co-panel-title">Order History</div>
        <div class="co-controls">
          <div class="co-search">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchInput" placeholder="Search by order ID..." onkeyup="searchOrders()">
          </div>
        </div>
      </div>

      <div class="co-scroll">
        <?php if ($result->num_rows === 0): ?>
          <div class="co-empty">
            <div class="co-empty-icon">
              <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/></svg>
            </div>
            <h3>No orders yet</h3>
            <p>Orders will appear here once customers purchase your products.</p>
          </div>
        <?php else: ?>
        <table class="co-tbl" id="ordersTable">
          <thead>
            <tr>
              <th>Order ID</th>
              <th>Products</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $result->fetch_assoc()):
            $products = explode('||', $row['products']);
          ?>
            <tr>
              <td>
                <div class="co-order-id">
                  <svg viewBox="0 0 24 24" style="width:13px;height:13px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;">
                    <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/>
                  </svg>
                  #<?= $row['order_id'] ?>
                </div>
              </td>
              <td>
                <div class="co-order-products">
                  <?php foreach ($products as $prod): ?>
                    <span class="co-order-product-tag"><?= htmlspecialchars(trim($prod)) ?></span>
                  <?php endforeach; ?>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script>
const sidebar = document.getElementById('coSidebar');
const overlay = document.getElementById('coOverlay');
document.getElementById('menuToggle').addEventListener('click', () => {
  sidebar.classList.toggle('open');
  overlay.classList.toggle('open');
});
overlay.addEventListener('click', () => {
  sidebar.classList.remove('open');
  overlay.classList.remove('open');
});

function searchOrders() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#ordersTable tbody tr').forEach(row => {
    row.style.display = row.children[0].innerText.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>