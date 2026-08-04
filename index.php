<?php include("config/db.php"); ?>

<!DOCTYPE html>
<html lang="en">
<head>
  <?php include("includes/header.php"); ?>
  <title>Sigma SmartTech — Multi-Vendor Marketplace</title>

  <!-- ═══ Redesign CSS ═══ -->
  <link rel="stylesheet" href="assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="assets/css/redesign/components/rd-cards.css">
  <link rel="stylesheet" href="assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="assets/css/redesign/pages/rd-customer-home.css">
</head>

<body class="shop-body">

<?php include("includes/navbar.php"); ?>

<?php
include("customer/shipping_helper.php");

// CBM price
$pricePerCbmResult = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1");
$pricePerCbm = $pricePerCbmResult ? (float)$pricePerCbmResult->fetch_assoc()['price_per_cbm'] : 0;

// Admin commission
$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;

// Search
$search_query = '';
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_query = $conn->real_escape_string(trim($_GET['q']));
}

// ── Pagination ──
$per_page = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $per_page;

// Count total
$count_sql = "
  SELECT COUNT(DISTINCT p.id) AS total
  FROM products p
  JOIN companies c ON p.company_id = c.id
  WHERE p.status = 'approved' AND p.quantity > 0
";
if ($search_query !== '') {
    $count_sql .= " AND (p.name LIKE '%$search_query%' OR p.description LIKE '%$search_query%')";
}
$total_result = $conn->query($count_sql);
$total_products = $total_result ? (int)$total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_products / $per_page);

// ⭐ SQL WITH RATING + PAGINATION
$sql = "
  SELECT p.*, c.name AS company_name, pi.image_path,
         IFNULL(AVG(r.rating),0) AS avg_rating
  FROM products p
  JOIN companies c ON p.company_id = c.id
  LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
  LEFT JOIN reviews r ON p.id = r.product_id
  WHERE p.status = 'approved' AND p.quantity > 0
";
if ($search_query !== '') {
    $sql .= " AND (p.name LIKE '%$search_query%' OR p.description LIKE '%$search_query%')";
}
$sql .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset";

$products = $conn->query($sql);
?>

<!-- Hero -->
<div class="hero">
  <h1>Welcome to <span>Sigma Smart Tech </span>Shop</h1>
  <p>Your trusted multi-vendor marketplace for tech,</p>
  <p>smart solutions, and more.</p>
  <div class="hero-btns">
    <a href="auth/login.php" class="hero-btn-primary">Start Shopping</a>
    <a href="auth/register_company.php" class="hero-btn-ghost">Sell With Us →</a>
  </div>
  <div class="hero-search">
    <form method="GET" action="">
      <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($search_query) ?>">
      <button type="submit">🔍</button>
    </form>
  </div>
</div>

<!-- Products -->
<div class="products-section">
  <div class="section-head">
    <h2>
      <?= $search_query ? "Search results for: " . htmlspecialchars($search_query) : "Featured Products" ?>
    </h2>
  
  </div>

  <div class="products-grid">
    <?php if ($products && $products->num_rows > 0): ?>
      <?php while ($row = $products->fetch_assoc()): ?>

      <?php
        $shipping_type = normalizeShippingType($row['shipping_type']);
        $shipping_cost = 0;

        if ($shipping_type === 'sea') {
            $shipping_cost = calculateSeaShipping($row['cbm'], $pricePerCbm);
        } else {
            $weight = (float)$row['weight_kg'];
            $is_dangerous = (int)$row['is_dangerous'];
            $stmt = $conn->prepare("
                SELECT extra_price FROM shipping_rules
                WHERE ? BETWEEN min_weight AND max_weight AND is_dangerous = ?
                LIMIT 1
            ");
            $stmt->bind_param("di", $weight, $is_dangerous);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row2 = $res->fetch_assoc()) {
                $shipping_cost = (float)$row2['extra_price'];
            }
            $stmt->close();
        }
      ?>

      <div class="product-card" onclick="goToProduct(<?= $row['id'] ?>)">
        <div class="pc-img">
          <?php if ($row['image_path']): ?>
            <img src="assets/images/<?= htmlspecialchars($row['image_path']) ?>" loading="lazy">
          <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;opacity:.2;">📦</div>
          <?php endif; ?>
        </div>
        <div class="pc-body">
          <div class="pc-name"><?= htmlspecialchars($row['name']) ?></div>
          <div class="pc-rating">
            <?php
              $rating = round($row['avg_rating']);
              for ($i = 1; $i <= 5; $i++) {
                echo $i <= $rating
                  ? "<span style='color:#f97316;'>★</span>"
                  : "<span style='color:#374151;'>★</span>";
              }
            ?>
          </div>
          <div class="pc-price">
            $<?php
              $final_price = ($row['price'] * (1 + $commission_percentage / 100)) + $shipping_cost;
             

// apply rounding rule (0.5 steps)
$final_price = round($final_price * 2) / 2;


              echo number_format($final_price, 2);
              
            ?>
          </div>
         
        </div>
          
        <div class="pc-foot"></div>
      </div>

      <?php endwhile; ?>
    <?php else: ?>
      <p style="text-align:center; width:100%; color:var(--rd-text-muted); padding: 40px 0;">No products found 😢</p>
    <?php endif; ?>
  </div>

  <!-- ── Pagination ── -->
  <?php if ($total_pages > 1): ?>
  <div class="pagination">

    <?php if ($page > 1): ?>
      <a href="?page=<?= $page-1 ?><?= $search_query ? '&q='.urlencode($search_query) : '' ?>">‹</a>
    <?php else: ?>
      <span class="dots">‹</span>
    <?php endif; ?>

    <?php
      $start = max(1, $page - 2);
      $end   = min($total_pages, $page + 2);

      if ($start > 1) {
        echo '<a href="?page=1' . ($search_query ? '&q='.urlencode($search_query) : '') . '">1</a>';
        if ($start > 2) echo '<span class="dots">…</span>';
      }

      for ($i = $start; $i <= $end; $i++) {
        if ($i === $page) {
          echo '<span class="active">' . $i . '</span>';
        } else {
          echo '<a href="?page=' . $i . ($search_query ? '&q='.urlencode($search_query) : '') . '">' . $i . '</a>';
        }
      }

      if ($end < $total_pages) {
        if ($end < $total_pages - 1) echo '<span class="dots">…</span>';
        echo '<a href="?page=' . $total_pages . ($search_query ? '&q='.urlencode($search_query) : '') . '">' . $total_pages . '</a>';
      }
    ?>

    <?php if ($page < $total_pages): ?>
      <a href="?page=<?= $page+1 ?><?= $search_query ? '&q='.urlencode($search_query) : '' ?>">›</a>
    <?php else: ?>
      <span class="dots">›</span>
    <?php endif; ?>

  </div>
  <?php endif; ?>

</div>
</div> <!-- end products-section -->

<!-- ══════════════════════════════════
     WHY CHOOSE US SECTION
══════════════════════════════════ -->
<section class="why-section" id="about">
  <div class="why-inner">
    <div class="why-head">
      <span class="why-badge">Why Sigma Smart Tech</span>
      <h2>Everything you need in one place</h2>
      <p>Built for modern buyers and sellers — fast, secure, and reliable.</p>
    </div>
    <div class="why-grid">
  <div class="why-card">
    <div class="why-icon"><i class="fas fa-shipping-fast"></i></div>
    <h3>Fast Shipping</h3>
    <p>Air & sea shipping options with real-time tracking for every order.</p>
  </div>
  <div class="why-card">
    <div class="why-icon"><i class="fas fa-shield-alt"></i></div>
    <h3>Buyer Protection</h3>
    <p>Every purchase is protected. Shop with confidence on our platform.</p>
  </div>
  <div class="why-card">
    <div class="why-icon"><i class="fas fa-store"></i></div>
    <h3>Verified Sellers</h3>
    <p>All companies are reviewed and approved by our admin team.</p>
  </div>
  <div class="why-card">
    <div class="why-icon"><i class="fas fa-tags"></i></div>
    <h3>Transparent Pricing</h3>
    <p>No hidden fees. What you see is the final price including shipping.</p>
  </div>
</div>

  </div>
</section>

<!-- ══════════════════════════════════
     STATS SECTION
══════════════════════════════════ -->
<section class="stats-section">
  <div class="stats-inner">
    <div class="stat-item">
      <div class="stat-number"><?= $total_products ?>+</div>
      <div class="stat-label">Products Listed</div>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <div class="stat-number">50+</div>
      <div class="stat-label">Verified Sellers</div>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <div class="stat-number">500+</div>
      <div class="stat-label">Happy Customers</div>
    </div>
    <div class="stat-divider"></div>
    <div class="stat-item">
      <div class="stat-number">2</div>
      <div class="stat-label">Shipping Methods</div>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════
     CTA SECTION
══════════════════════════════════ -->
<section class="cta-section">
  <div class="cta-inner">
    <div class="cta-text">
      <h2>Ready to start selling?</h2>
      <p>Join our marketplace and reach thousands of customers across Lebanon and beyond.</p>
    </div>
    <div class="cta-btns">
      <a href="auth/register_company.php" class="cta-btn-primary">Register as Company →</a>
      <a href="auth/register.php" class="cta-btn-ghost">Create Free Account</a>
    </div>
  </div>
</section>

<!-- ══════════════════════════════════
     FOOTER
══════════════════════════════════ -->
<footer class="site-footer">
  <div class="footer-inner">

    <!-- Left: Logo + Description -->
    <div class="footer-brand">
      <a href="index.php" class="footer-logo-wrap">
        <img src="assets/images/logo.jpeg" alt="Sigma SmartTech">
        <span class="footer-brand-name">Sigma <em>Smart Tech</em></span>
      </a>
      <p class="footer-brand-desc">Your trusted multi-vendor marketplace for tech, smart solutions, and more.</p>
      <div class="footer-social">
        <a href="https://wa.me/96171108823" target="_blank" class="fs-whatsapp" title="WhatsApp"><i class="fab fa-whatsapp"></i></a>
        <a href="https://www.facebook.com/sigmasmartech" target="_blank" class="fs-facebook" title="Facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="https://instagram.com/sigmasmartech" target="_blank" class="fs-instagram" title="Instagram"><i class="fab fa-instagram"></i></a>
        <a href="https://tiktok.com/@sigma.smart.tech" target="_blank" class="fs-tiktok" title="TikTok"><i class="fab fa-tiktok"></i></a>
      </div>
    </div>

    <!-- Middle: Quick Links -->
    <div class="footer-col" id="contact">
      <h4 class="footer-col-title">Quick Links</h4>
      <ul class="footer-links">
        <li><a href="index.php">Home</a></li>
        <li><a href="auth/login.php">Sign In</a></li>
        <li><a href="auth/register.php">Create Account</a></li>
        <li><a href="auth/register_company.php">Sell With Us</a></li>
        <li><a href="contactus.php">Contact Us</a></li>
      </ul>
    </div>

    <!-- Right: Contact -->
    <div class="footer-col">
      <h4 class="footer-col-title">Get In Touch</h4>
      <ul class="footer-links">
        <li><a href="https://wa.me/96171108823" target="_blank"> WhatsApp Us</a></li>
        <li><a href="https://www.facebook.com/sigmasmartech" target="_blank"> Facebook</a></li>
        <li><a href="https://instagram.com/sigmasmartech" target="_blank"> Instagram</a></li>
        <li><a href="https://tiktok.com/@sigma.smart.tech" target="_blank"> TikTok</a></li>
      </ul>
    </div>

  </div>

  <div class="footer-bottom-bar">
    <p>&copy; <?= date('Y') ?> <strong>Sigma Smart Tech</strong>. All rights reserved.</p>
  </div>
</footer>

<!-- Floating Social
<div class="floating-social">
  <a href="https://wa.me/96171108823" target="_blank" class="icon whatsapp"><i class="fab fa-whatsapp"></i></a>
  <a href="https://www.facebook.com/sigmasmartech" target="_blank" class="icon facebook"><i class="fab fa-facebook-f"></i></a>
  <a href="https://instagram.com/sigmasmartech" target="_blank" class="icon instagram"><i class="fab fa-instagram"></i></a>
  <a href="https://tiktok.com/@sigma.smart.tech" target="_blank" class="icon tiktok"><i class="fab fa-tiktok"></i></a>
</div> -->

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">

<script>
function goToProduct(id) {
  window.location.href = 'product.php?id=' + id;
}
</script>
</body>
</html>