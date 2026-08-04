<?php

$current_page = basename($_SERVER['PHP_SELF']);

function sidebarActive(array $pages): string {
    global $current_page;
    return in_array($current_page, $pages) ? ' active' : '';
}

$_pending_count = 0;
$_edits_count   = 0;
$_msgs_count    = 0;
if (isset($conn)) {
    $r = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='pending'");
    if ($r) $_pending_count = (int)$r->fetch_assoc()['c'];

    $r2 = $conn->query("SELECT COUNT(*) AS c FROM product_edits WHERE status='pending'");
    if ($r2) $_edits_count = (int)$r2->fetch_assoc()['c'];

    $r3 = $conn->query("SELECT COUNT(*) AS c FROM contact_messages");
    if ($r3) $_msgs_count = (int)$r3->fetch_assoc()['c'];
}

$_username = $_SESSION['username'] ?? 'Admin';
$_initial  = strtoupper(substr($_username, 0, 1));

$_depth = substr_count(trim($_SERVER['SCRIPT_NAME'], '/'), '/');
$_base  = str_repeat('../', $_depth - 1);
?>


<script src="https://unpkg.com/lucide@latest/dist/umd/lucide.js" defer></script>


<div class="mobile-topbar">
  <a href="<?= $_base ?>admin/dashboard.php" class="mobile-topbar-brand">
    <img src="<?= $_base ?>assets/images/logo.jpeg" alt="Sigma SmartTech">
    <span class="mobile-topbar-name">Sigma <em>SmartTech</em></span>
  </a>
  <button class="sidebar-toggle" id="sidebarToggle" aria-label="Toggle sidebar">
    <i data-lucide="menu"></i>
  </button>
</div>


<div class="sidebar-overlay" id="sidebarOverlay"></div>

<aside class="admin-sidebar" id="adminSidebar">

  <!-- Brand -->
  <a href="<?= $_base ?>admin/dashboard.php" class="sidebar-brand">
    <img src="<?= $_base ?>assets/images/logo.jpeg" alt="Sigma SmartTech">
    <div>
      <span class="sidebar-brand-name">Sigma <em>Smart Tech</em></span>
      <span class="sidebar-brand-sub">Admin Panel</span>
    </div>
  </a>

  <nav class="sidebar-nav">

    <span class="sidebar-section-label">Main</span>

    <a href="<?= $_base ?>admin/dashboard.php"
       class="sidebar-link<?= sidebarActive(['dashboard.php']) ?>">
      <i data-lucide="layout-dashboard"></i>
      Dashboard
    </a>

    <span class="sidebar-section-label">Products</span>

    <a href="<?= $_base ?>admin/approve_product.php"
       class="sidebar-link<?= sidebarActive(['approve_product.php']) ?>">
      <i data-lucide="package-open"></i>
      Review Products
      <?php if ($_pending_count > 0): ?>
        <span class="sidebar-badge"><?= $_pending_count ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= $_base ?>admin/product_edits.php"
       class="sidebar-link<?= sidebarActive(['product_edits.php']) ?>">
      <i data-lucide="file-pen-line"></i>
      Product Edits
      <?php if ($_edits_count > 0): ?>
        <span class="sidebar-badge"><?= $_edits_count ?></span>
      <?php endif; ?>
    </a>

    <a href="<?= $_base ?>admin/products-inventory.php"
       class="sidebar-link<?= sidebarActive(['products-inventory.php']) ?>">
      <i data-lucide="warehouse"></i>
      Inventory
    </a>

    <span class="sidebar-section-label">Management</span>

    <a href="<?= $_base ?>admin/companies.php"
       class="sidebar-link<?= sidebarActive(['companies.php']) ?>">
      <i data-lucide="building-2"></i>
      Companies
    </a>
    <a href="<?= $_base ?>admin/users.php"
   class="sidebar-link<?= sidebarActive(['users.php']) ?>">
  <i data-lucide="users"></i>
  Users
</a>
<a href="<?= $_base ?>admin/admin_views_analytics.php"

   class="sidebar-link<?= sidebarActive(['admin_views_analytics.php']) ?>">

  <i data-lucide="chart-column"></i>

  Analytics

</a>

<a href="<?= $_base ?>admin/site_analytics.php"

   class="sidebar-link<?= sidebarActive(['site_analytics.php']) ?>">

  <i data-lucide="chart-column"></i>

  Site_Analytics

</a>
    <a href="<?= $_base ?>admin/admin_reviews.php"
       class="sidebar-link<?= sidebarActive(['admin_reviews.php']) ?>">
      <i data-lucide="star"></i>
      Reviews
    </a>

    <span class="sidebar-section-label">Orders & Shipping</span>

    <a href="<?= $_base ?>admin/admin_orders.php"
       class="sidebar-link<?= sidebarActive(['admin_orders.php']) ?>">
      <i data-lucide="shopping-cart"></i>
      Orders
    </a>

    <a href="<?= $_base ?>admin/shipping_rules.php"
       class="sidebar-link<?= sidebarActive(['shipping_rules.php']) ?>">
      <i data-lucide="truck"></i>
      Shipping Rules
    </a>

    <span class="sidebar-section-label">Settings</span>

    <a href="<?= $_base ?>admin/commission.php"
       class="sidebar-link<?= sidebarActive(['commission.php']) ?>">
      <i data-lucide="percent"></i>
      Commission
    </a>

    <a href="<?= $_base ?>admin/message.php"
       class="sidebar-link<?= sidebarActive(['message.php']) ?>">
      <i data-lucide="mail"></i>
      Messages
      <?php if ($_msgs_count > 0): ?>
        <span class="sidebar-badge"><?= $_msgs_count ?></span>
      <?php endif; ?>
    </a>

  </nav>

  <div class="sidebar-footer">
    <div class="sidebar-user">
      <div class="sidebar-user-avatar"><?= htmlspecialchars($_initial) ?></div>
      <div>
        <span class="sidebar-user-name"><?= htmlspecialchars($_username) ?></span>
        <span class="sidebar-user-role">Administrator</span>
      </div>
    </div>
    <a href="<?= $_base ?>auth/logout.php" class="sidebar-logout">
      <i data-lucide="log-out"></i>
      Logout
    </a>
  </div>

</aside>

<script>
document.addEventListener('DOMContentLoaded', function () {

  if (typeof lucide !== 'undefined') {
    lucide.createIcons();
  }


  var toggle  = document.getElementById('sidebarToggle');
  var sidebar = document.getElementById('adminSidebar');
  var overlay = document.getElementById('sidebarOverlay');

  if (!toggle || !sidebar || !overlay) return;


  function openSidebar() {
    sidebar.classList.add('open');
    overlay.classList.add('open');
    document.body.style.overflow = 'hidden';
  }

  function closeSidebar() {
    sidebar.classList.remove('open');
    overlay.classList.remove('open');
    document.body.style.overflow = '';
  }


  toggle.addEventListener('click', function (e) {
    e.stopPropagation();
    sidebar.classList.contains('open') ? closeSidebar() : openSidebar();
  });

  overlay.addEventListener('click', closeSidebar);

  document.addEventListener('keydown', function (e) {
    if (e.key === 'Escape') closeSidebar();
  });

  window.addEventListener('resize', function () {
    if (window.innerWidth > 900) closeSidebar();
  });

});
</script>