<?php
// includes/company_sidebar.php

if (!isset($company_name)) {
    $user_id = $_SESSION['user_id'] ?? 0;

    $company = $conn->query("
        SELECT name 
        FROM companies 
        WHERE user_id = $user_id
    ")->fetch_assoc();

    $company_name = $company['name'] ?? 'Company';
}

?>

<aside class="co-sidebar" id="coSidebar">

  <div class="co-sidebar-logo">
    <div class="co-logo-icon">
       <img src="/ecommerce/assets/css/redesign/images/rd-logo.jpeg" alt="Sigma SmartTech">
    </div>
    <div>
      <div class="co-logo-text">Sigma Smart Tech</div>
      <div class="co-logo-sub">Company Portal</div>
    </div>
  </div>

  <div class="co-sidebar-badge">
    <div class="co-sidebar-badge-avatar">
      <?= strtoupper(substr($company_name, 0, 1)) ?>
    </div>
    <div class="co-sidebar-badge-info">
      <div class="co-sidebar-badge-name"><?= htmlspecialchars($company_name) ?></div>
      <div class="co-sidebar-badge-role">Company</div>
    </div>
  </div>

  <nav class="co-nav">
    <div class="co-nav-section">
      <div class="co-nav-label">Main</div>

      <a href="dashboard.php" class="co-nav-link <?= ($active_page === 'dashboard') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24">
          <rect x="3" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="3" width="7" height="7" rx="1"/>
          <rect x="14" y="14" width="7" height="7" rx="1"/>
          <rect x="3" y="14" width="7" height="7" rx="1"/>
        </svg>
        Dashboard
      </a>

      <a href="my_products.php" class="co-nav-link <?= ($active_page === 'my_products') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24">
          <path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/>
        </svg>
        My Products
      </a>

      <a href="orders.php" class="co-nav-link <?= ($active_page === 'orders') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24">
          <path d="M9 5H7a2 2 0 0 0-2 2v12a2 2 0 0 0 2 2h10a2 2 0 0 0 2-2V7a2 2 0 0 0-2-2h-2"/>
          <rect x="9" y="3" width="6" height="4" rx="2"/>
        </svg>
        Orders
      </a>

      <a href="company-inventory.php" class="co-nav-link <?= ($active_page === 'inventory') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24">
          <rect x="3" y="3" width="18" height="18" rx="2"/>
          <line x1="3" y1="9" x2="21" y2="9"/>
          <line x1="3" y1="15" x2="21" y2="15"/>
          <line x1="9" y1="3" x2="9" y2="21"/>
          <line x1="15" y1="3" x2="15" y2="21"/>
        </svg>
        Inventory
      </a>
    </div>

    <div class="co-nav-section">
      <div class="co-nav-label">Catalog</div>
      <a href="add_product.php" class="co-nav-link <?= ($active_page === 'add_product') ? 'active' : '' ?>">
        <svg viewBox="0 0 24 24">
          <circle cx="12" cy="12" r="10"/>
          <line x1="12" y1="8" x2="12" y2="16"/>
          <line x1="8" y1="12" x2="16" y2="12"/>
        </svg>
        Add Product
      </a>
    </div>
    
    <div class="co-nav-section">
  <div class="co-nav-label">Support</div>
  <a href="/ecommerce/contactus.php" class="co-nav-link <?= ($active_page === 'contact') ? 'active' : '' ?>">
    <svg viewBox="0 0 24 24">
      <path d="M21 15a2 2 0 0 1-2 2H7l-4 4V5a2 2 0 0 1 2-2h14a2 2 0 0 1 2 2z"/>
    </svg>
    Contact Us
  </a>
</div>
  </nav>

  <div class="co-sidebar-footer">
    <a href="../auth/logout.php">
      <svg viewBox="0 0 24 24">
        <path d="M9 21H5a2 2 0 0 1-2-2V5a2 2 0 0 1 2-2h4"/>
        <polyline points="16 17 21 12 16 7"/>
        <line x1="21" y1="12" x2="9" y2="12"/>
      </svg>
      Logout
    </a>
  </div>

</aside>

<!-- Overlay for mobile -->
<div class="co-sidebar-overlay" id="coOverlay"></div>