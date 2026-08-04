<?php
include('../config/db.php');
session_start();
include('shipping_helper.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../auth/login.php"); exit;
}


$customer_id = $_SESSION['user_id'];

$stmt_country = $conn->prepare("
SELECT country_code
FROM users
WHERE id = ?
");

$stmt_country->bind_param("i", $customer_id);
$stmt_country->execute();

$customer_data = $stmt_country->get_result()->fetch_assoc();

$customer_country_code = $customer_data['country_code'] ?? '';

$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;

$pricePerCbmResult = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1");
$pricePerCbm = $pricePerCbmResult ? (float)$pricePerCbmResult->fetch_assoc()['price_per_cbm'] : 0;

$search_query = '';
if (isset($_GET['q']) && !empty(trim($_GET['q']))) {
    $search_query = $conn->real_escape_string(trim($_GET['q']));
}

$per_page = 50;
$page = isset($_GET['page']) && is_numeric($_GET['page']) ? (int)$_GET['page'] : 1;
if ($page < 1) $page = 1;
$offset = ($page - 1) * $per_page;

$count_sql = "SELECT COUNT(DISTINCT p.id) AS total FROM products p JOIN companies c ON p.company_id = c.id WHERE p.status = 'approved' AND p.quantity > 0";
if ($search_query !== '') $count_sql .= " AND (p.name LIKE '%$search_query%' OR p.description LIKE '%$search_query%')";
$total_result = $conn->query($count_sql);
$total_products = $total_result ? (int)$total_result->fetch_assoc()['total'] : 0;
$total_pages = ceil($total_products / $per_page);

$sql = "SELECT p.*, c.name AS company_name, pi.image_path, IFNULL(AVG(r.rating),0) AS avg_rating FROM products p JOIN companies c ON p.company_id = c.id LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1 LEFT JOIN reviews r ON p.id = r.product_id WHERE p.status = 'approved' AND p.quantity > 0";
if ($search_query !== '') $sql .= " AND (p.name LIKE '%$search_query%' OR p.description LIKE '%$search_query%')";
$sql .= " GROUP BY p.id ORDER BY p.created_at DESC LIMIT $per_page OFFSET $offset";
$products = $conn->query($sql);
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Shop — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-cards.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
  <link rel="stylesheet" href="../assets/css/redesign/pages/rd-customer-home.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<div class="hero">
  <h1>Shop at <span>Sigma Smart Tech</span></h1>
  <p>Discover the best products from verified sellers.</p>
  <div class="hero-search">
    <form method="GET" action="">
      <input type="text" name="q" placeholder="Search products..." value="<?= htmlspecialchars($search_query) ?>">
      <button type="submit">🔍</button>
    </form>
  </div>
</div>

<div class="products-section">
  <div class="section-head">
    <h2><?= $search_query ? "Results for: " . htmlspecialchars($search_query) : "All Products" ?></h2>
    <span style="font-size:13px;color:var(--rd-text-muted)">Welcome, <?= htmlspecialchars($_SESSION['username']) ?>! &nbsp;</span>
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
            SELECT extra_price FROM shipping_rules WHERE  ?  BETWEEN min_weight AND max_weight AND is_dangerous = ? LIMIT 1 ");

            $stmt->bind_param(
               "di",
               $weight,
               $is_dangerous
            );
            $stmt->execute();
            $res = $stmt->get_result();
            if ($row2 = $res->fetch_assoc()) $shipping_cost = (float)$row2['extra_price'];
            $stmt->close();
        }
      ?>
      <div class="product-card" onclick="goToProduct(<?= $row['id'] ?>)">
        <div class="pc-img">
          <?php if ($row['image_path']): ?>
            <img src="../assets/images/<?= htmlspecialchars($row['image_path']) ?>" loading="lazy">
          <?php else: ?>
            <div style="width:100%;height:100%;display:flex;align-items:center;justify-content:center;font-size:3rem;opacity:.2;">📦</div>
          <?php endif; ?>
        </div>
        <div class="pc-body">
          <div class="pc-name"><?= htmlspecialchars($row['name']) ?></div>
          <div class="pc-rating">
            <?php
              $rating = round($row['avg_rating']);
              for ($i = 1; $i <= 5; $i++) echo $i <= $rating ? "<span style='color:#f97316;'>★</span>" : "<span style='color:#374151;'>★</span>";
            ?>
          </div>
          <div class="pc-price">$<?php $final_price = ($row['price'] * (1 + $commission_percentage / 100)) + $shipping_cost; $final_price = round($final_price * 2) / 2; echo number_format($final_price, 2); ?></div>
        </div>
        <div class="pc-foot"></div>
      </div>
      <?php endwhile; ?>
    <?php else: ?>
      <p style="text-align:center;width:100%;color:var(--rd-text-muted);padding:40px 0;">No results found 😢</p>
    <?php endif; ?>
  </div>

  <?php if ($total_pages > 1): ?>
  <div class="pagination">
    <?php if ($page > 1): ?><a href="?page=<?= $page-1 ?><?= $search_query ? '&q='.urlencode($search_query) : '' ?>">‹</a><?php else: ?><span class="dots">‹</span><?php endif; ?>
    <?php
      $start = max(1, $page-2); $end = min($total_pages, $page+2);
      if ($start > 1) { echo '<a href="?page=1'.($search_query?'&q='.urlencode($search_query):'').'">1</a>'; if ($start > 2) echo '<span class="dots">…</span>'; }
      for ($i=$start; $i<=$end; $i++) echo $i===$page ? "<span class='active'>$i</span>" : "<a href='?page=$i".($search_query?'&q='.urlencode($search_query):'')."'>$i</a>";
      if ($end < $total_pages) { if ($end < $total_pages-1) echo '<span class="dots">…</span>'; echo "<a href='?page=$total_pages".($search_query?'&q='.urlencode($search_query):'')."'>$total_pages</a>"; }
    ?>
    <?php if ($page < $total_pages): ?><a href="?page=<?= $page+1 ?><?= $search_query ? '&q='.urlencode($search_query) : '' ?>">›</a><?php else: ?><span class="dots">›</span><?php endif; ?>
  </div>
  <?php endif; ?>
</div>

<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <a href="home.php" class="footer-logo-wrap">
        <img src="../assets/images/logo.jpeg" alt="Sigma SmartTech">
        <span class="footer-brand-name">Sigma <em>SmartTech</em></span>
      </a>
      <p class="footer-brand-desc">Your trusted multi-vendor marketplace for tech and smart solutions.</p>
      <div class="footer-social">
        <a href="https://wa.me/96171108823" target="_blank" class="fs-whatsapp"><i class="fab fa-whatsapp"></i></a>
        <a href="https://www.facebook.com/sigmasmartech" target="_blank" class="fs-facebook"><i class="fab fa-facebook-f"></i></a>
        <a href="https://instagram.com/sigmasmartech" target="_blank" class="fs-instagram"><i class="fab fa-instagram"></i></a>
        <a href="https://tiktok.com/@sigma.smart.tech" target="_blank" class="fs-tiktok"><i class="fab fa-tiktok"></i></a>
      </div>
    </div>
    <div class="footer-col">
      <h4 class="footer-col-title">Quick Links</h4>
      <ul class="footer-links">
        <li><a href="home.php">Home</a></li>
        <li><a href="cart.php">My Cart</a></li>
        <li><a href="orders.php">My Orders</a></li>
        <li><a href="../contactus.php">Contact Us</a></li>
      </ul>
    </div>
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
    <p>&copy; <?= date('Y') ?> <strong>Sigma SmartTech</strong>. All rights reserved.</p>
  </div>
</footer>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
<script>
function goToProduct(id) { window.location.href = 'product.php?id=' + id; }
</script>
</body>
</html>