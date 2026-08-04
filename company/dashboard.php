<?php
// Path: company/dashboard.php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id    = $_SESSION['user_id'];
$company    = $conn->query("SELECT id, name, status FROM companies WHERE user_id=$user_id")->fetch_assoc();

if (!$company) die("Company not found.");

$status       = $company['status'];
$company_id   = $company['id'];
$company_name = $company['name'];

if ($status == 0)     die("Your account has been rejected by the admin.");
elseif ($status != 1) die("Your account is under review.");

$total    = $conn->query("SELECT COUNT(*) AS c FROM products WHERE company_id=$company_id")->fetch_assoc()['c'];
$pending  = $conn->query("SELECT COUNT(*) AS c FROM products WHERE company_id=$company_id AND status='pending'")->fetch_assoc()['c'];
$approved = $conn->query("SELECT COUNT(*) AS c FROM products WHERE company_id=$company_id AND status='approved'")->fetch_assoc()['c'];
$rejected = $conn->query("SELECT COUNT(*) AS c FROM products WHERE company_id=$company_id AND status='rejected'")->fetch_assoc()['c'];

$active_page = 'dashboard';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Dashboard — <?= htmlspecialchars($company_name) ?></title>
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-pages.css">
  <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
</head>
<body class="co-panel">

<?php include('../includes/company_sidebar.php'); ?>

<div class="co-main">

  <!-- Topbar -->
  <header class="co-topbar">
    <div class="co-topbar-left">
      <button class="co-menu-toggle" id="menuToggle">
        <svg viewBox="0 0 24 24">
          <line x1="3" y1="6" x2="21" y2="6"/>
          <line x1="3" y1="12" x2="21" y2="12"/>
          <line x1="3" y1="18" x2="21" y2="18"/>
        </svg>
      </button>
      <div>
        <div class="co-topbar-title">Dashboard</div>
        <div class="co-breadcrumb">Welcome back, <span><?= htmlspecialchars($company_name) ?></span></div>
      </div>
    </div>
    <div class="co-topbar-right">
      <a href="add_product.php" class="co-topbar-btn" title="Add Product">
        <svg viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"/>
          <line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
      </a>
      <a href="orders.php" class="co-topbar-btn" title="Orders">
        <svg viewBox="0 0 24 24">
          <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
          <rect x="9" y="3" width="6" height="4" rx="2"/>
        </svg>
      </a>
    </div>
  </header>

  <main class="co-content">

    <!-- Welcome Banner -->
    <div class="co-welcome">
      <div class="co-welcome-text">
        <h1>Good day, <span><?= htmlspecialchars($company_name) ?></span></h1>
        <p>Here's an overview of your products and performance.</p>
      </div>
      <div class="co-welcome-actions">
        <a href="add_product.php" class="co-btn co-btn-primary">
          <svg viewBox="0 0 24 24" style="width:14px;height:14px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;">
            <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
          </svg>
          Add Product
        </a>
        <a href="my_products.php" class="co-btn co-btn-ghost">View Products</a>
      </div>
    </div>

    <!-- Stats Row -->
    <div class="co-stats-grid">
      <div class="co-stat-card total">
        <div class="co-stat-icon-wrap">
          <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
        </div>
        <div class="co-stat-num"><?= $total ?></div>
        <div class="co-stat-lbl">Total Products</div>
      </div>
      <div class="co-stat-card pending">
        <div class="co-stat-icon-wrap">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><polyline points="12 6 12 12 16 14"/></svg>
        </div>
        <div class="co-stat-num"><?= $pending ?></div>
        <div class="co-stat-lbl">Pending Review</div>
      </div>
      <div class="co-stat-card approved">
        <div class="co-stat-icon-wrap">
          <svg viewBox="0 0 24 24"><path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/></svg>
        </div>
        <div class="co-stat-num"><?= $approved ?></div>
        <div class="co-stat-lbl">Approved</div>
      </div>
      <div class="co-stat-card rejected">
        <div class="co-stat-icon-wrap">
          <svg viewBox="0 0 24 24"><circle cx="12" cy="12" r="10"/><line x1="15" y1="9" x2="9" y2="15"/><line x1="9" y1="9" x2="15" y2="15"/></svg>
        </div>
        <div class="co-stat-num"><?= $rejected ?></div>
        <div class="co-stat-lbl">Rejected</div>
      </div>
    </div>

    <!-- Chart + Quick Links -->
    <div class="co-dash-grid">

      <div class="co-card">
        <div class="co-card-head">
          <div>
            <div class="co-card-title">Product Status Overview</div>
            <div class="co-card-sub">Distribution across all statuses</div>
          </div>
        </div>
        <div class="co-card-body" style="display:flex;align-items:center;gap:30px;flex-wrap:wrap;">
          <div class="co-chart-wrap" style="height:200px;width:200px;flex-shrink:0;">
            <canvas id="statusChart"></canvas>
          </div>
          <div class="co-donut-legend">
            <div class="co-legend-item">
              <div class="co-legend-dot" style="background:#818cf8;"></div>
              Total Products
              <div class="co-legend-val"><?= $total ?></div>
            </div>
            <div class="co-legend-item">
              <div class="co-legend-dot" style="background:#fbbf24;"></div>
              Pending
              <div class="co-legend-val"><?= $pending ?></div>
            </div>
            <div class="co-legend-item">
              <div class="co-legend-dot" style="background:#4ade80;"></div>
              Approved
              <div class="co-legend-val"><?= $approved ?></div>
            </div>
            <div class="co-legend-item">
              <div class="co-legend-dot" style="background:#f87171;"></div>
              Rejected
              <div class="co-legend-val"><?= $rejected ?></div>
            </div>
          </div>
        </div>
      </div>

      <div class="co-card">
        <div class="co-card-head">
          <div class="co-card-title">Quick Actions</div>
        </div>
        <div class="co-card-body">
          <div class="co-quick-links">
            <a href="add_product.php" class="co-quick-link">
              <div class="co-quick-link-icon blue">
                <svg viewBox="0 0 24 24"><line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/></svg>
              </div>
              Add New Product
              <span class="co-quick-link-arrow"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="my_products.php" class="co-quick-link">
              <div class="co-quick-link-icon purple">
                <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
              </div>
              Manage Products
              <span class="co-quick-link-arrow"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="orders.php" class="co-quick-link">
              <div class="co-quick-link-icon teal">
                <svg viewBox="0 0 24 24"><path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/><rect x="9" y="3" width="6" height="4" rx="2"/></svg>
              </div>
              View Orders
              <span class="co-quick-link-arrow"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
            <a href="company-inventory.php" class="co-quick-link">
              <div class="co-quick-link-icon warn">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><line x1="3" y1="9" x2="21" y2="9"/><line x1="3" y1="15" x2="21" y2="15"/><line x1="9" y1="3" x2="9" y2="21"/><line x1="15" y1="3" x2="15" y2="21"/></svg>
              </div>
              Inventory System
              <span class="co-quick-link-arrow"><svg viewBox="0 0 24 24"><polyline points="9 18 15 12 9 6"/></svg></span>
            </a>
          </div>
        </div>
      </div>

    </div>
  </main>
</div>

<script>
const sidebar = document.getElementById('coSidebar');
const overlay = document.getElementById('coOverlay');
const menuToggle = document.getElementById('menuToggle');

menuToggle.addEventListener('click', () => {
  sidebar.classList.toggle('open');
  overlay.classList.toggle('open');
});
overlay.addEventListener('click', () => {
  sidebar.classList.remove('open');
  overlay.classList.remove('open');
});

// Donut chart
const ctx = document.getElementById('statusChart').getContext('2d');
new Chart(ctx, {
  type: 'doughnut',
  data: {
    labels: ['Pending', 'Approved', 'Rejected'],
    datasets: [{
      data: [<?= $pending ?>, <?= $approved ?>, <?= $rejected ?>],
      backgroundColor: ['#fbbf24', '#4ade80', '#f87171'],
      borderWidth: 0,
      hoverOffset: 6
    }]
  },
  options: {
    responsive: true,
    maintainAspectRatio: false,
    cutout: '72%',
    plugins: {
      legend: { display: false },
      tooltip: {
        callbacks: {
          label: ctx => ` ${ctx.label}: ${ctx.parsed}`
        }
      }
    }
  }
});
</script>
</body>
</html>