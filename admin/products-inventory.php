<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

// Stats
$count_in  = $conn->query("SELECT COUNT(*) FROM products WHERE quantity > 5")->fetch_row()[0];
$count_low = $conn->query("SELECT COUNT(*) FROM products WHERE quantity BETWEEN 1 AND 5")->fetch_row()[0];
$count_out = $conn->query("SELECT COUNT(*) FROM products WHERE quantity = 0")->fetch_row()[0];
$max_qty   = (int)($conn->query("SELECT MAX(quantity) FROM products")->fetch_row()[0] ?? 1);
if ($max_qty < 1) $max_qty = 1;

// Products
$result = $conn->query("
    SELECT p.id, p.name, p.price, p.quantity, p.created_at,
           c.name AS company_name,
           pi.image_path
    FROM products p
    JOIN companies c ON p.company_id = c.id
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    ORDER BY p.created_at DESC
");
$all_products = $result->fetch_all(MYSQLI_ASSOC);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Inventory — Sigma SmartTech Admin</title>

  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-inventory.css">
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
        <span style="color:var(--admin-text-1)">Inventory</span>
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
        <h1 class="admin-page-title">Inventory</h1>
        <p class="admin-page-subtitle">Monitor stock levels across all products</p>
      </div>
    </div>

    <!-- Stats -->
    <div class="inv-stats">

      <div class="inv-stat is-in">
        <div class="inv-stat-icon">
          <!-- Box / package icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <path d="M21 16V8a2 2 0 0 0-1-1.73L13 2.27a2 2 0 0 0-2 0L4 6.27A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
            <polyline points="3.27 6.96 12 12.01 20.73 6.96"/>
            <line x1="12" y1="22.08" x2="12" y2="12"/>
          </svg>
        </div>
        <div class="inv-stat-num"><?= $count_in ?></div>
        <div class="inv-stat-label">In Stock</div>
      </div>

      <div class="inv-stat is-low">
        <div class="inv-stat-icon">
          <!-- Alert triangle icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <path d="M10.29 3.86L1.82 18a2 2 0 0 0 1.71 3h16.94a2 2 0 0 0 1.71-3L13.71 3.86a2 2 0 0 0-3.42 0z"/>
            <line x1="12" y1="9" x2="12" y2="13"/>
            <line x1="12" y1="17" x2="12.01" y2="17"/>
          </svg>
        </div>
        <div class="inv-stat-num"><?= $count_low ?></div>
        <div class="inv-stat-label">Low Stock</div>
      </div>

      <div class="inv-stat is-out">
        <div class="inv-stat-icon">
          <!-- X circle icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <circle cx="12" cy="12" r="10"/>
            <line x1="15" y1="9" x2="9" y2="15"/>
            <line x1="9" y1="9" x2="15" y2="15"/>
          </svg>
        </div>
        <div class="inv-stat-num"><?= $count_out ?></div>
        <div class="inv-stat-label">Out of Stock</div>
      </div>

    </div>

    <!-- Table Card -->
    <div class="admin-card">

      <!-- Controls -->
      <div class="inv-controls">
        <div class="inv-filters">
          <button class="inv-filter-btn active" onclick="filterInv('all', this)">All</button>
          <button class="inv-filter-btn f-in"  onclick="filterInv('in',  this)">In Stock</button>
          <button class="inv-filter-btn f-low" onclick="filterInv('low', this)">Low Stock</button>
          <button class="inv-filter-btn f-out" onclick="filterInv('out', this)">Out of Stock</button>
        </div>
        <div class="inv-search-wrap">
          <span class="search-icon">
            <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
              <circle cx="11" cy="11" r="8"/>
              <line x1="21" y1="21" x2="16.65" y2="16.65"/>
            </svg>
          </span>
          <input
            type="text"
            id="invSearch"
            class="inv-search-input"
            placeholder="Search product or company…"
            oninput="searchInv(this.value)"
          >
        </div>
      </div>

      <!-- Table -->
      <div class="admin-table-wrap">
        <table class="inv-table" id="invTable">
          <thead>
            <tr>
              <th>Product</th>
              <th>Company</th>
              <th>Price</th>
              <th>Qty</th>
              <th>Status</th>
              <th>Added</th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($all_products as $row):
              $qty = (int)$row['quantity'];
              if ($qty === 0) {
                $status = 'Out';  $badge = 'b-out'; $fill = 'f-out'; $type = 'out';
                $bar_w  = 100;
              } elseif ($qty <= 5) {
                $status = 'Low';  $badge = 'b-low'; $fill = 'f-low'; $type = 'low';
                $bar_w  = max(10, round($qty / $max_qty * 100));
              } else {
                $status = 'In Stock'; $badge = 'b-in'; $fill = 'f-in'; $type = 'in';
                $bar_w  = max(20, round($qty / $max_qty * 100));
              }
            ?>
            <tr data-type="<?= $type ?>"
                data-name="<?= strtolower(htmlspecialchars($row['name'])) ?>"
                data-company="<?= strtolower(htmlspecialchars($row['company_name'])) ?>">

              <td>
                <div class="inv-product-cell">
                  <?php if ($row['image_path']): ?>
                    <img src="../assets/images/<?= htmlspecialchars($row['image_path']) ?>"
                         class="inv-product-img" alt="">
                  <?php else: ?>
                    <div class="inv-product-no-img">📦</div>
                  <?php endif; ?>
                  <span class="inv-product-name"><?= htmlspecialchars($row['name']) ?></span>
                </div>
              </td>

              <td><span class="inv-company"><?= htmlspecialchars($row['company_name']) ?></span></td>

              <td><span class="inv-price">$<?= number_format($row['price'], 2) ?></span></td>

              <td>
                <div class="inv-qty-wrap">
                  <span class="inv-qty-num"><?= $qty ?></span>
                  <div class="inv-qty-bar">
                    <div class="inv-qty-fill <?= $fill ?>" style="width:<?= $bar_w ?>%"></div>
                  </div>
                </div>
              </td>

              <td>
                <span class="inv-badge <?= $badge ?>"><?= $status ?></span>
              </td>

              <td>
                <span class="inv-date"><?= date('M d, Y', strtotime($row['created_at'])) ?></span>
              </td>

            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>
    </div><!-- /admin-card -->

  </main>
</div>

<script>
let activeFilter = 'all';
let searchVal    = '';

function filterInv(type, btn) {
  activeFilter = type;
  document.querySelectorAll('.inv-filter-btn').forEach(b => b.classList.remove('active'));
  btn.classList.add('active');
  applyFilters();
}

function searchInv(val) {
  searchVal = val.toLowerCase().trim();
  applyFilters();
}

function applyFilters() {
  document.querySelectorAll('#invTable tbody tr').forEach(row => {
    const matchType   = activeFilter === 'all' || row.dataset.type === activeFilter;
    const matchSearch = !searchVal ||
                        row.dataset.name.includes(searchVal) ||
                        row.dataset.company.includes(searchVal);
    row.style.display = (matchType && matchSearch) ? '' : 'none';
  });
}
</script>

</body>
</html>