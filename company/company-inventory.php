<?php
// Path: company/company-inventory.php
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
    SELECT p.id, p.name, p.price, p.quantity, p.created_at,
           pi.image_path
    FROM products p
    JOIN companies c ON p.company_id = c.id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    WHERE c.user_id = ?
    ORDER BY p.created_at DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$in_stock  = $conn->query("SELECT COUNT(*) FROM products p JOIN companies c ON p.company_id=c.id WHERE c.user_id=$user_id AND p.quantity > 5")->fetch_row()[0];
$low_stock = $conn->query("SELECT COUNT(*) FROM products p JOIN companies c ON p.company_id=c.id WHERE c.user_id=$user_id AND p.quantity BETWEEN 1 AND 5")->fetch_row()[0];
$out_stock = $conn->query("SELECT COUNT(*) FROM products p JOIN companies c ON p.company_id=c.id WHERE c.user_id=$user_id AND p.quantity = 0")->fetch_row()[0];

$active_page = 'inventory';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Inventory — Sigma SmartTech</title>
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
        <div class="co-topbar-title">Inventory</div>
        <div class="co-breadcrumb"><span>Dashboard</span> / Inventory</div>
      </div>
    </div>
  </header>

  <main class="co-content">
    <div class="co-page-header">
      <div>
        <div class="co-page-title">Stock Management</div>
        <div class="co-page-sub">Monitor inventory levels across all your products</div>
      </div>
    </div>

    <!-- Inventory Stats -->
    <div class="co-inv-stats">
      <div class="co-inv-stat in">
        <div class="co-inv-stat-icon">
          <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div class="co-inv-stat-info">
          <div class="co-inv-stat-num"><?= $in_stock ?></div>
          <div class="co-inv-stat-lbl">In Stock</div>
        </div>
      </div>
      <div class="co-inv-stat low">
        <div class="co-inv-stat-icon">
          <svg viewBox="0 0 24 24"><path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/><line x1="12" y1="9" x2="12" y2="13"/><line x1="12" y1="17" x2="12.01" y2="17"/></svg>
        </div>
        <div class="co-inv-stat-info">
          <div class="co-inv-stat-num"><?= $low_stock ?></div>
          <div class="co-inv-stat-lbl">Low Stock</div>
        </div>
      </div>
      <div class="co-inv-stat out">
        <div class="co-inv-stat-icon">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        </div>
        <div class="co-inv-stat-info">
          <div class="co-inv-stat-num"><?= $out_stock ?></div>
          <div class="co-inv-stat-lbl">Out of Stock</div>
        </div>
      </div>
    </div>

    <!-- Table Panel -->
    <div class="co-panel">
      <div class="co-panel-head">
        <div class="co-panel-title">Product Stock</div>
        <div class="co-controls">
          <div class="co-filters">
            <button class="co-filter-btn active" onclick="filterStock('all',this)">All</button>
            <button class="co-filter-btn" onclick="filterStock('in',this)">In Stock</button>
            <button class="co-filter-btn" onclick="filterStock('low',this)">Low Stock</button>
            <button class="co-filter-btn" onclick="filterStock('out',this)">Out</button>
          </div>
          <div class="co-search">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchInput" placeholder="Search product..." onkeyup="searchStock()">
          </div>
        </div>
      </div>

      <div class="co-scroll">
        <table class="co-tbl" id="stockTable">
          <thead>
            <tr>
              <th>Image</th>
              <th>Product</th>
              <th>Qty</th>
              <th>Status</th>
              <th>Added</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $result->fetch_assoc()):
            $qty = $row['quantity'];
            if ($qty == 0)     { $s = 'out'; $label = 'Out of Stock'; }
            elseif ($qty <= 5) { $s = 'low'; $label = 'Low Stock'; }
            else               { $s = 'in';  $label = 'In Stock'; }
          ?>
            <tr data-stock="<?= $s ?>">
              <td>
                <?php if ($row['image_path']): ?>
                  <img class="co-prod-img" src="../assets/images/<?= htmlspecialchars($row['image_path']) ?>" alt="">
                <?php else: ?>
                  <div class="co-prod-no-img">
                    <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                  </div>
                <?php endif; ?>
              </td>
              <td class="strong"><?= htmlspecialchars($row['name']) ?></td>
              <td style="font-weight:700;color:var(--co-text-1);"><?= $qty ?></td>
              <td><span class="co-badge co-badge-<?= $s ?>"><?= $label ?></span></td>
              <td style="color:var(--co-text-3);font-size:12.5px;"><?= date('M d, Y', strtotime($row['created_at'])) ?></td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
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

function filterStock(type, btn) {
  document.querySelectorAll('.co-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  document.querySelectorAll('#stockTable tbody tr').forEach(row => {
    row.style.display = (type === 'all' || row.dataset.stock === type) ? '' : 'none';
  });
}

function searchStock() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#stockTable tbody tr').forEach(row => {
    row.style.display = row.children[1].innerText.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>