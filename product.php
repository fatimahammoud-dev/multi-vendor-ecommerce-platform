<?php
include("config/db.php");
session_start();

if (!isset($_GET['id'])) { header("Location: index.php"); exit; }
$product_id = intval($_GET['id']);

$stmt = $conn->prepare("SELECT p.*, c.name AS company_name, c.id AS company_id FROM products p JOIN companies c ON p.company_id=c.id WHERE p.id=? AND p.status='approved' AND p.quantity > 0");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();
if (!$product) { header("Location: index.php"); exit; }

include('customer/shipping_helper.php');
$shipping_type = normalizeShippingType($product['shipping_type']);
$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;
$cbm_price_result = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1");
$pricePerCbm = $cbm_price_result ? (float)$cbm_price_result->fetch_assoc()['price_per_cbm'] : 0;

$shipping_cost = 0;
if ($shipping_type === 'sea') {
    $shipping_cost = calculateSeaShipping($product['cbm'], $pricePerCbm);
} else {
    $weight = (float)$product['weight_kg']; $is_dangerous = (int)$product['is_dangerous'];
    $stmt2 = $conn->prepare("SELECT extra_price FROM shipping_rules WHERE ? BETWEEN min_weight AND max_weight AND is_dangerous = ? LIMIT 1");
    $stmt2->bind_param("di", $weight, $is_dangerous); $stmt2->execute();
    $res2 = $stmt2->get_result();
    if ($row2 = $res2->fetch_assoc()) $shipping_cost = (float)$row2['extra_price'];
    $stmt2->close();
}

$images = [];
$img_stmt = $conn->prepare("SELECT image_path FROM product_images WHERE product_id=? ORDER BY is_main DESC");
$img_stmt->bind_param("i", $product_id); $img_stmt->execute();
$img_res = $img_stmt->get_result();
while ($r = $img_res->fetch_assoc()) $images[] = $r['image_path'];

$videos = [];
$video_stmt = $conn->prepare("SELECT video_path FROM product_videos WHERE product_id=? AND status='approved'");
$video_stmt->bind_param("i", $product_id); $video_stmt->execute();
$video_res = $video_stmt->get_result();
while ($v = $video_res->fetch_assoc()) $videos[] = $v['video_path'];

$reviews_result = $conn->query("SELECT r.*, u.username FROM reviews r JOIN users u ON r.user_id=u.id WHERE r.product_id=$product_id ORDER BY r.created_at DESC");
$reviews = [];
while ($rv = $reviews_result->fetch_assoc()) $reviews[] = $rv;
$avg_rating = 0; $review_count = count($reviews);
if ($review_count > 0) $avg_rating = array_sum(array_column($reviews,'rating'))/$review_count;

// Related products (same company, different product)
$related_stmt = $conn->prepare("
    SELECT p.id, p.name, p.price, p.shipping_type, p.weight_kg, p.is_dangerous, p.cbm,
           pi.image_path, IFNULL(AVG(r.rating),0) AS avg_rating
    FROM products p
    LEFT JOIN product_images pi ON pi.product_id = p.id AND pi.is_main = 1
    LEFT JOIN reviews r ON r.product_id = p.id
    WHERE p.company_id = ? AND p.id != ? AND p.status='approved' AND p.quantity > 0
    GROUP BY p.id ORDER BY p.created_at DESC LIMIT 4
");
$related_stmt->bind_param("ii", $product['company_id'], $product_id);
$related_stmt->execute();
$related_products = $related_stmt->get_result()->fetch_all(MYSQLI_ASSOC);

// Site stats
$stats_products = $conn->query("SELECT COUNT(*) AS c FROM products WHERE status='approved' AND quantity>0")->fetch_assoc()['c'] ?? 0;
$stats_sellers  = $conn->query("SELECT COUNT(*) AS c FROM companies")->fetch_assoc()['c'] ?? 0;
$stats_orders   = $conn->query("SELECT COUNT(*) AS c FROM orders")->fetch_assoc()['c'] ?? 0;

$final_price = $product['price']*(1+$commission_percentage/100)+$shipping_cost;

// apply rounding rule (0.5 steps)
$final_price = round($final_price * 2) / 2;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('includes/header.php'); ?>
  <title><?= htmlspecialchars($product['name']) ?> — Sigma SmartTech</title>
  <link rel="stylesheet" href="assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="assets/css/redesign/layouts/rd-customer-pages.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="assets/css/redesign/pages/rd-product-page.css">
</head>
<body class="shop-body">
<?php include('includes/navbar.php'); ?>

<!-- Breadcrumb -->
<nav class="pdx-breadcrumb-wrap">
  <a href="index.php">Home</a>
  <span class="sep">/</span>
  <span class="cur"><?= htmlspecialchars($product['name']) ?></span>
</nav>

<!-- ══ HERO ══ -->
<section class="pdx-hero">
  <div class="pdx-image-side">
    <div class="pdx-main-img" id="pdxMain">
      <?php foreach ($images as $i => $img): ?>
        <img src="assets/images/<?= htmlspecialchars($img) ?>"
             class="<?= $i===0?'active':'' ?>"
             alt="<?= htmlspecialchars($product['name']) ?>">
      <?php endforeach; ?>
      <?php foreach ($videos as $v => $vid): ?>
        <video class="<?= empty($images)&&$v===0?'active':'' ?>" controls preload="metadata">
          <source src="assets/videos/<?= htmlspecialchars($vid) ?>" type="video/mp4">
        </video>
      <?php endforeach; ?>
      <?php if (count($images)+count($videos)>1): ?>
        <button class="pdx-arrow pdx-arrow-prev" onclick="pdxShift(-1)">&#8249;</button>
        <button class="pdx-arrow pdx-arrow-next" onclick="pdxShift(1)">&#8250;</button>
      <?php endif; ?>
    </div>
    <?php if (count($images)+count($videos)>1): ?>
    <div class="pdx-thumbs">
      <?php foreach ($images as $i => $img): ?>
        <img class="pdx-thumb <?= $i===0?'active':'' ?>"
             src="assets/images/<?= htmlspecialchars($img) ?>"
             onclick="pdxShow(<?= $i ?>)">
      <?php endforeach; ?>
      <?php foreach ($videos as $v => $vid): ?>
        <div class="pdx-thumb <?= empty($images)&&$v===0?'active':'' ?>"
             onclick="pdxShow(<?= count($images)+$v ?>)">🎬</div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <div class="pdx-info-side">
    <div>
     
      <h1 class="pdx-title"><?= htmlspecialchars($product['name']) ?></h1>
    </div>
    <div class="pdx-rating">
      <div class="pdx-stars">
        <?php for($i=1;$i<=5;$i++) echo $avg_rating>=$i?'<span class="s-full">★</span>':'<span class="s-empty">★</span>'; ?>
      </div>
      <span class="pdx-rating-text"><?= number_format($avg_rating,1) ?> · <?= $review_count ?> review<?= $review_count!=1?'s':'' ?></span>
    </div>
    <div class="pdx-price-wrap">
      <span class="pdx-price">$<?= number_format($final_price,2) ?></span>
    </div>
    <hr class="pdx-divider">
    <?php if(!empty($product['description'])): ?>
      <p class="pdx-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
    <?php endif; ?>
    <div class="pdx-meta">
      <div class="pdx-meta-row">
        <span class="pdx-meta-key"><i class="fas fa-box" style="margin-right:6px;color:var(--rd-text-muted)"></i>In Stock</span>
        <span class="pdx-meta-val pdx-in-stock"><?= $product['quantity'] ?> units</span>
      </div>
      <div class="pdx-meta-row">
     
      
    </div>
    <div class="pdx-cta-box">
      <h3>Ready to purchase?</h3>
      <p>Sign in or create a free account to add this item to your cart.</p>
      <div class="pdx-cta-btns">
        <a href="auth/login.php" class="pdx-cta-login"><i class="fas fa-sign-in-alt"></i> Sign In</a>
        <a href="auth/register.php" class="pdx-cta-register"><i class="fas fa-user-plus"></i> Register Free</a>
      </div>
    </div>
  </div>
</section>

<!-- ══ 1. TRUST BADGES ══ -->
<section class="trust-section">
  <div class="trust-inner">
    <div class="trust-item">
      <div class="trust-icon"><i class="fas fa-shield-alt"></i></div>
      <div class="trust-text">
        <strong>Buyer Protection</strong>
        <span>100% secure orders</span>
      </div>
    </div>
    <div class="trust-divider"></div>
    <div class="trust-item">
      <div class="trust-icon"><i class="fas fa-shipping-fast"></i></div>
      <div class="trust-text">
        <strong>Air & Sea Shipping</strong>
        <span>Flexible worldwide delivery</span>
      </div>
    </div>
    <div class="trust-divider"></div>
    <div class="trust-item">
      <div class="trust-icon"><i class="fas fa-check-circle"></i></div>
      <div class="trust-text">
        <strong>Verified Sellers</strong>
        <span>All sellers are approved</span>
      </div>
    </div>
    <div class="trust-divider"></div>
    <div class="trust-item">
      <div class="trust-icon"><i class="fas fa-lock"></i></div>
      <div class="trust-text">
        <strong>Secure Payment</strong>
        <span>Your data is protected</span>
      </div>
    </div>
    <div class="trust-divider"></div>
    <div class="trust-item">
      <div class="trust-icon"><i class="fas fa-tags"></i></div>
      <div class="trust-text">
        <strong>No Hidden Fees</strong>
        <span>Final price shown upfront</span>
      </div>
    </div>
  </div>
</section>

<!-- ══ 2. STATS ══ -->
<section class="stats-section">
  <div class="stats-inner">
    <p class="stats-label">By The Numbers</p>
    <h2 class="stats-title">Trusted by buyers across the region</h2>
    <div class="stats-grid">
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-box-open"></i></div>
        <div class="stat-number"><?= $stats_products ?>+</div>
        <div class="stat-label">Active Products</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-store"></i></div>
        <div class="stat-number"><?= $stats_sellers ?>+</div>
        <div class="stat-label">Verified Sellers</div>
      </div>
      <div class="stat-card">
        <div class="stat-icon"><i class="fas fa-shopping-bag"></i></div>
        <div class="stat-number"><?= $stats_orders ?>+</div>
        <div class="stat-label">Orders Completed</div>
      </div>
    </div>
  </div>
</section>

<!-- ══ 3. HOW IT WORKS ══ -->
<section class="how-section">
  <div class="how-inner">
    <p class="how-label">Simple Process</p>
    <h2 class="how-title">How it works</h2>
    <div class="how-steps">
      <div class="how-step">
        <div class="how-step-num"><i class="fas fa-search"></i></div>
        <h3>Browse</h3>
        <p>Explore hundreds of products from verified sellers across categories.</p>
      </div>
      <div class="how-step">
        <div class="how-step-num"><i class="fas fa-user-plus"></i></div>
        <h3>Sign Up</h3>
        <p>Create a free account in seconds to unlock buying features.</p>
      </div>
      <div class="how-step">
        <div class="how-step-num"><i class="fas fa-credit-card"></i></div>
        <h3>Order</h3>
        <p>Add to cart and complete checkout with transparent pricing.</p>
      </div>
      <div class="how-step">
        <div class="how-step-num"><i class="fas fa-truck"></i></div>
        <h3>Receive</h3>
        <p>Your order ships via air or sea directly to your door.</p>
      </div>
    </div>
  </div>
</section>

<!-- ══ 4. RELATED PRODUCTS ══ -->
<?php if (!empty($related_products)): ?>
<section class="related-section">
  <div class="related-inner">
    <div class="related-head">
      <h2>More Products</h2>
      <a href="index.php">View all <i class="fas fa-arrow-right"></i></a>
    </div>
    <div class="related-grid">
      <?php foreach ($related_products as $rp):
        $rp_shipping = 0;
        $rp_type = normalizeShippingType($rp['shipping_type']);
        if ($rp_type === 'sea') {
            $rp_shipping = calculateSeaShipping($rp['cbm'], $pricePerCbm);
        } else {
            $rw = (float)$rp['weight_kg']; $rd = (int)$rp['is_dangerous'];
            $rs = $conn->prepare("SELECT extra_price FROM shipping_rules WHERE ? BETWEEN min_weight AND max_weight AND is_dangerous=? LIMIT 1");
            $rs->bind_param("di",$rw,$rd); $rs->execute();
            $rr = $rs->get_result();
            if ($rrw = $rr->fetch_assoc()) $rp_shipping = (float)$rrw['extra_price'];
            $rs->close();
        }
        $rp_final = $rp['price']*(1+$commission_percentage/100)+$rp_shipping;
        $rp_rating = round($rp['avg_rating']);
          


      ?>
      <a class="related-card" href="product.php?id=<?= $rp['id'] ?>">
        <div class="related-img">
          <?php if ($rp['image_path']): ?>
            <img src="assets/images/<?= htmlspecialchars($rp['image_path']) ?>" loading="lazy" alt="<?= htmlspecialchars($rp['name']) ?>">
          <?php else: ?>
            <div class="related-no-img">📦</div>
          <?php endif; ?>
        </div>
        <div class="related-body">
          <div class="related-name"><?= htmlspecialchars($rp['name']) ?></div>
          <div class="related-stars">
            <?php for($i=1;$i<=5;$i++) echo $i<=$rp_rating?'<span class="s-full">★</span>':'<span class="s-empty">★</span>'; ?>
          </div>
          <div class="related-price">$<?= number_format($rp_final,2) ?></div>
        </div>
      </a>
      <?php endforeach; ?>
    </div>
  </div>
</section>
<?php endif; ?>


<!-- ══ REVIEWS (read-only for guests) ══ -->
<?php if ($review_count > 0): ?>
<div class="pdx-reviews">
  <div class="pdx-reviews-head">
    <h2>Customer Reviews</h2>
    <div class="pdx-avg">
      <span class="pdx-avg-num"><?= number_format($avg_rating,1) ?></span>
      <div>
        <div class="pdx-stars" style="margin-bottom:4px;">
          <?php for($i=1;$i<=5;$i++) echo $i<=$avg_rating?'<span class="s-full">★</span>':'<span class="s-empty">★</span>'; ?>
        </div>
        <span class="pdx-avg-label"><?= $review_count ?> review<?= $review_count!=1?'s':'' ?></span>
      </div>
    </div>
  </div>
  <div class="review-login-prompt">
    <a href="auth/login.php">Sign in</a> to leave a review
  </div>
  <div class="reviews-box">
    <div class="reviews-list">
      <?php foreach ($reviews as $rv): ?>
        <div class="review-item">
          <div class="review-top">
            <div class="review-meta">
              <span class="review-avatar"><?= mb_strtoupper(mb_substr($rv['username'],0,1)) ?></span>
              <div>
                <span class="review-author"><?= htmlspecialchars($rv['username']) ?></span>
                <span class="review-date"><?= date('M j, Y', strtotime($rv['created_at'])) ?></span>
              </div>
            </div>
            <div class="review-stars-display">
              <?php for($i=1;$i<=5;$i++) echo $i<=$rv['rating']?'<span class="star full">★</span>':'<span class="star empty">★</span>'; ?>
            </div>
          </div>
          <?php if(!empty($rv['comment'])): ?>
            <p class="review-text"><?= htmlspecialchars($rv['comment']) ?></p>
          <?php endif; ?>
        </div>
      <?php endforeach; ?>
    </div>
  </div>
</div>
<?php endif; ?>

<!-- Footer -->
<footer class="site-footer">
  <div class="footer-inner">
    <div class="footer-brand">
      <a href="index.php" class="footer-logo-wrap">
        <img src="assets/images/logo.jpeg" alt="Sigma SmartTech">
        <span class="footer-brand-name">Sigma <em>SmartTech</em></span>
      </a>
      <p class="footer-brand-desc">Your trusted multi-vendor marketplace for tech, smart solutions, and more.</p>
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
        <li><a href="index.php">Home</a></li>
        <li><a href="auth/login.php">Sign In</a></li>
        <li><a href="auth/register.php">Create Account</a></li>
        <li><a href="auth/register_company.php">Sell With Us</a></li>
        <li><a href="contactus.php">Contact Us</a></li>
      </ul>
    </div>
    <div class="footer-col">
      <h4 class="footer-col-title">Get In Touch</h4>
      <ul class="footer-links">
        <li><a href="https://wa.me/96171108823" target="_blank">WhatsApp Us</a></li>
        <li><a href="https://www.facebook.com/sigmasmartech" target="_blank">Facebook</a></li>
        <li><a href="https://instagram.com/sigmasmartech" target="_blank">Instagram</a></li>
        <li><a href="https://tiktok.com/@sigma.smart.tech" target="_blank">TikTok</a></li>
      </ul>
    </div>
  </div>
  <div class="footer-bottom-bar">
    <p>&copy; <?= date('Y') ?> <strong>Sigma SmartTech</strong>. All rights reserved.</p>
  </div>
</footer>

<!-- Zoom -->
<div class="pdx-zoom" id="pdxZoom" onclick="pdxCloseZoom()">
  <img id="pdxZoomImg" alt="" style="display:none;">
  <video id="pdxZoomVid" controls style="display:none;"></video>
  <button class="pdx-zoom-close" onclick="pdxCloseZoom()">✕</button>
</div>

<script>
const pdxItems=document.querySelectorAll('#pdxMain img,#pdxMain video');
const pdxThumbs=document.querySelectorAll('.pdx-thumb');
let pdxIndex=0;
function pdxShow(i){pdxItems.forEach(el=>{el.classList.remove('active');if(el.tagName==='VIDEO')el.pause();});pdxThumbs.forEach(el=>el.classList.remove('active'));pdxItems[i].classList.add('active');if(pdxThumbs[i])pdxThumbs[i].classList.add('active');pdxIndex=i;}
function pdxShift(dir){pdxShow((pdxIndex+dir+pdxItems.length)%pdxItems.length);}
const pdxZoom=document.getElementById('pdxZoom');
const pdxZoomImg=document.getElementById('pdxZoomImg');
const pdxZoomVid=document.getElementById('pdxZoomVid');
document.getElementById('pdxMain').addEventListener('click',e=>{
  if(e.target.closest('.pdx-arrow'))return;
  const el=pdxItems[pdxIndex];
  if(el.tagName==='IMG'){pdxZoomImg.src=el.src;pdxZoomImg.style.display='block';pdxZoomVid.style.display='none';}
  else if(el.tagName==='VIDEO'){pdxZoomVid.src=el.querySelector('source').src;pdxZoomVid.style.display='block';pdxZoomImg.style.display='none';}
  pdxZoom.style.display='flex';document.body.style.overflow='hidden';
});
function pdxCloseZoom(){pdxZoom.style.display='none';pdxZoomVid.pause();document.body.style.overflow='';}
document.addEventListener('keydown',e=>{if(e.key==='Escape')pdxCloseZoom();});
let startX=0;
document.getElementById('pdxMain').addEventListener('touchstart',e=>startX=e.touches[0].clientX,{passive:true});
document.getElementById('pdxMain').addEventListener('touchend',e=>{const dx=e.changedTouches[0].clientX-startX;if(dx>50)pdxShift(-1);if(dx<-50)pdxShift(1);});

function handleNewsletter(e){
  e.preventDefault();
  e.target.querySelector('.newsletter-input').value='';
  document.getElementById('nl-msg').style.display='block';
  setTimeout(()=>document.getElementById('nl-msg').style.display='none',4000);
}
</script>
</body>
</html>