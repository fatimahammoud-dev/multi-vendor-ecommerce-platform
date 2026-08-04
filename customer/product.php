<?php
include("../config/db.php");
session_start();

if (!isset($_GET['id'])) { header("Location: home.php"); exit; }
$product_id = intval($_GET['id']);

$customer_id = $_SESSION['user_id'] ?? 0;

$customer_query = $conn->prepare("SELECT country_code FROM users WHERE id = ?");
$customer_query->bind_param("i", $customer_id);
$customer_query->execute();
$customer = $customer_query->get_result()->fetch_assoc();

$stmt = $conn->prepare("SELECT p.*, c.name AS company_name, u.country_code AS company_country 
FROM products p 
JOIN companies c ON p.company_id = c.id 
JOIN users u ON c.user_id = u.id 
WHERE p.id=? AND p.status='approved'");
$stmt->bind_param("i", $product_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product || $product['quantity'] <= 0) {
    header("Location: home.php");
    exit;
}


$customer_country = strtolower(substr(trim($customer['country_code'] ?? ''), 0, 2));
$company_country  = strtolower(substr(trim($product['company_country'] ?? ''), 0, 2));




$is_local = ($customer_country === $company_country);

include('shipping_helper.php');
$shipping_type = normalizeShippingType($product['shipping_type']);

if ($shipping_type === 'sea') {
    $delivery_time = "60 days";
} else {
    $delivery_time = $is_local ? "2 - 4 days" : "15 - 30 days";
}

$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;
$cbm_price_result = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1");
$pricePerCbm = $cbm_price_result ? (float)$cbm_price_result->fetch_assoc()['price_per_cbm'] : 0;

$shipping_cost = 0;
if ($shipping_type === 'sea') {
    $shipping_cost = calculateSeaShipping($product['cbm'], $pricePerCbm);
} else {
    $weight = (float)$product['weight_kg']; $is_dangerous = (int)$product['is_dangerous'];
    $stmt2 = $conn->prepare("
    SELECT extra_price 
    FROM shipping_rules 
    WHERE ? 
     BETWEEN min_weight AND max_weight 
      AND is_dangerous = ? 
    LIMIT 1
");

$stmt2->bind_param("di",  $weight, $is_dangerous);
$stmt2->execute();    
$res2 = $stmt2->get_result();
    
if ($row2 = $res2->fetch_assoc())
   $shipping_cost = (float)$row2['extra_price'];
  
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

$rating_msg = ''; $rating_err = '';
if (isset($_POST['submit_rating']) && isset($_SESSION['user_id'])) {
    $r_uid = intval($_SESSION['user_id']); $r_rating = intval($_POST['rating'] ?? 0);
    $r_comment = trim($conn->real_escape_string($_POST['comment'] ?? ''));
    if ($r_rating < 1 || $r_rating > 5) { $rating_err = "Please select a star rating."; }
    else {
        $exists = $conn->query("SELECT id FROM reviews WHERE user_id=$r_uid AND product_id=$product_id")->fetch_assoc();
        if ($exists) $conn->query("UPDATE reviews SET rating=$r_rating, comment='$r_comment', created_at=NOW() WHERE id=".$exists['id']);
        else $conn->query("INSERT INTO reviews (user_id, product_id, rating, comment) VALUES ($r_uid, $product_id, $r_rating, '$r_comment')");
        header("Location: product.php?id=$product_id&reviewed=1"); exit;
    }
}
if (isset($_GET['reviewed'])) $rating_msg = "Your review has been saved!";

$msg = '';
if (isset($_POST['add_to_cart'])) {
    if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
    $qty = max(1, intval($_POST['qty'])); $uid = $_SESSION['user_id'];
    $cart = $conn->query("SELECT id FROM carts WHERE user_id=$uid")->fetch_assoc();
    if (!$cart) { $conn->query("INSERT INTO carts (user_id) VALUES ($uid)"); $cart_id = $conn->insert_id; }
    else { $cart_id = $cart['id']; }
    $existing = $conn->query("SELECT id, quantity FROM cart_items WHERE cart_id=$cart_id AND product_id=$product_id")->fetch_assoc();
    if ($existing) $conn->query("UPDATE cart_items SET quantity=".($existing['quantity']+$qty)." WHERE id=".$existing['id']);
    else $conn->query("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ($cart_id, $product_id, $qty)");
    $msg = "Added to cart!";
}
if (isset($_POST['buy_now'])) {
    if (!isset($_SESSION['user_id'])) { header("Location: ../auth/login.php"); exit; }
    $qty = max(1, intval($_POST['qty'])); $uid = $_SESSION['user_id'];
    $cart = $conn->query("SELECT id FROM carts WHERE user_id=$uid")->fetch_assoc();
    if (!$cart) { $conn->query("INSERT INTO carts (user_id) VALUES ($uid)"); $cart_id = $conn->insert_id; }
    else { $cart_id = $cart['id']; }
    $conn->query("DELETE FROM cart_items WHERE cart_id=$cart_id");
    $conn->query("INSERT INTO cart_items (cart_id, product_id, quantity) VALUES ($cart_id, $product_id, $qty)");
    header("Location: checkout.php"); exit;
}

$final_price = $product['price']*(1+$commission_percentage/100)+$shipping_cost;
$final_price = round($final_price * 2) / 2;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title><?= htmlspecialchars($product['name']) ?> — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
  <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
  <link rel="stylesheet" href="../assets/css/redesign/pages/rd-product-page.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<!-- Breadcrumb -->
<nav class="pdx-breadcrumb-wrap">
  <a href="home.php">Shop</a>
  <span class="sep">/</span>
  <span class="cur"><?= htmlspecialchars($product['name']) ?></span>
</nav>

<?php if ($msg): ?>
  <div class="rd-alert rd-alert-success"><?= htmlspecialchars($msg) ?></div>
<?php endif; ?>
<?php if ($rating_msg): ?>
  <div class="rd-alert rd-alert-success"><?= htmlspecialchars($rating_msg) ?></div>
<?php endif; ?>
<?php if ($rating_err): ?>
  <div class="rd-alert rd-alert-error"><?= htmlspecialchars($rating_err) ?></div>
<?php endif; ?>

<!-- ══ HERO ══ -->
<section class="pdx-hero">

  <!-- Image Side -->
  <div class="pdx-image-side">
    <div class="pdx-main-img" id="pdxMain">

      <?php foreach ($images as $i => $img): ?>
        <img src="../assets/images/<?= htmlspecialchars($img) ?>"
             class="<?= $i===0 ? 'active' : '' ?>"
             alt="<?= htmlspecialchars($product['name']) ?>">
      <?php endforeach; ?>

      <?php foreach ($videos as $v => $vid): ?>
        <video class="<?= empty($images) && $v===0 ? 'active' : '' ?>" controls preload="metadata">
          <source src="../assets/videos/<?= htmlspecialchars($vid) ?>" type="video/mp4">
        </video>
      <?php endforeach; ?>

      <?php if (count($images) + count($videos) > 1): ?>
        <button class="pdx-arrow pdx-arrow-prev" onclick="pdxShift(-1)">&#8249;</button>
        <button class="pdx-arrow pdx-arrow-next" onclick="pdxShift(1)">&#8250;</button>
      <?php endif; ?>
    </div>

    <?php if (count($images) + count($videos) > 1): ?>
    <div class="pdx-thumbs">
      <?php foreach ($images as $i => $img): ?>
        <img class="pdx-thumb <?= $i===0 ? 'active' : '' ?>"
             src="../assets/images/<?= htmlspecialchars($img) ?>"
             alt="thumb <?= $i+1 ?>"
             onclick="pdxShow(<?= $i ?>)">
      <?php endforeach; ?>
      <?php foreach ($videos as $v => $vid): ?>
        <div class="pdx-thumb <?= empty($images) && $v===0 ? 'active' : '' ?>"
             onclick="pdxShow(<?= count($images)+$v ?>)">🎬</div>
      <?php endforeach; ?>
    </div>
    <?php endif; ?>
  </div>

  <!-- Info Side -->
  <div class="pdx-info-side">

    <div>
     
      <h1 class="pdx-title"><?= htmlspecialchars($product['name']) ?></h1>
    </div>

    <div class="pdx-rating">
      <div class="pdx-stars">
        <?php for ($i=1;$i<=5;$i++): ?>
          <?php echo $avg_rating>=$i ? '<span class="s-full">★</span>' : '<span class="s-empty">★</span>'; ?>
        <?php endfor; ?>
      </div>
      <span class="pdx-rating-text"><?= number_format($avg_rating,1) ?> · <?= $review_count ?> review<?= $review_count!=1?'s':'' ?></span>
    </div>

    <div class="pdx-price-wrap">
      <span class="pdx-price">$<?= number_format($final_price, 2) ?></span>
    </div>

    <hr class="pdx-divider">

    <?php if (!empty($product['description'])): ?>
      <p class="pdx-desc"><?= nl2br(htmlspecialchars($product['description'])) ?></p>
    <?php endif; ?>

    <div class="pdx-meta">
      <div class="pdx-meta-row">
        <span class="pdx-meta-key"><i class="fas fa-box"></i>In Stock</span>
        <span class="pdx-meta-val <?= $product['quantity']>0 ? 'pdx-in-stock' : 'pdx-out-stock' ?>">
          <?= $product['quantity']>0 ? $product['quantity'].' units' : 'Out of stock' ?>
        </span>
      </div>
      <div class="pdx-meta-row">
        <span class="pdx-meta-key"><i class="fas fa-clock"></i>Delivery</span>
        <span class="pdx-meta-val"><?= $delivery_time ?></span>
      </div>
    

    <?php if ($product['quantity'] > 0): ?>
      <form method="POST">
        <div class="pdx-buy">
          <div class="pdx-qty">
            <span class="pdx-qty-label">Qty</span>
            <input type="number" name="qty" class="pdx-qty-input"
                   value="1" min="1" max="<?= $product['quantity'] ?>">
          </div>
          <div class="pdx-btns">
            <button type="submit" name="add_to_cart" class="pdx-btn-cart">
              <i class="fas fa-cart-plus"></i> Add to Cart
            </button>
            <button type="submit" name="buy_now" class="pdx-btn-now">
              <i class="fas fa-bolt"></i> Buy Now
            </button>
          </div>
        </div>
      </form>
    <?php else: ?>
      <div class="pdx-buy">
        <button class="pdx-btn-disabled" disabled>Out of Stock</button>
      </div>
    <?php endif; ?>

  </div>
</section>

<!-- ══ REVIEWS ══ -->
<div class="pdx-reviews">
  <div class="pdx-reviews-head">
    <h2>Customer Reviews</h2>
    <?php if ($review_count > 0): ?>
      <div class="pdx-avg">
        <span class="pdx-avg-num"><?= number_format($avg_rating,1) ?></span>
        <div>
          <div class="pdx-stars" style="margin-bottom:4px;">
            <?php for ($i=1;$i<=5;$i++) echo $i<=$avg_rating ? '<span class="s-full">★</span>' : '<span class="s-empty">★</span>'; ?>
          </div>
          <span class="pdx-avg-label"><?= $review_count ?> review<?= $review_count!=1?'s':'' ?></span>
        </div>
      </div>
    <?php endif; ?>
  </div>

  <?php if (isset($_SESSION['user_id']) && $_SESSION['role_id']==3): ?>
    <div class="review-form-wrap">
      <h3 class="review-form-title">Write a Review</h3>
      <form method="POST">
        <input type="hidden" name="rating" id="ratingVal" value="0">
        <div class="star-picker">
          <?php for ($i=1;$i<=5;$i++): ?>
            <span class="star-pick" data-val="<?= $i ?>" onclick="setRating(<?= $i ?>)">★</span>
          <?php endfor; ?>
        </div>
        <span class="star-hint" id="starHint">Tap to rate</span>
        <textarea name="comment" class="review-textarea"
                  placeholder="Share your experience with this product..." rows="3"></textarea>
        <button type="submit" name="submit_rating" class="btn-submit-review">Submit Review</button>
      </form>
    </div>
  <?php elseif (!isset($_SESSION['user_id'])): ?>
    <div class="review-login-prompt">
      <a href="../auth/login.php">Sign in</a> to leave a review
    </div>
  <?php endif; ?>

  <?php if ($review_count > 0): ?>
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
                <?php for ($i=1;$i<=5;$i++) echo $i<=$rv['rating'] ? '<span class="star full">★</span>' : '<span class="star empty">★</span>'; ?>
              </div>
            </div>
            <?php if (!empty($rv['comment'])): ?>
              <p class="review-text"><?= htmlspecialchars($rv['comment']) ?></p>
            <?php endif; ?>
          </div>
        <?php endforeach; ?>
      </div>
    </div>
  <?php else: ?>
    <div class="no-reviews">
      <div class="no-reviews-icon">💬</div>
      <p>No reviews yet — be the first to share your thoughts!</p>
    </div>
  <?php endif; ?>
</div>

<!-- Zoom Lightbox -->
<div class="pdx-zoom" id="pdxZoom" onclick="pdxCloseZoom()">
  <img id="pdxZoomImg" alt="" style="display:none;">
  <video id="pdxZoomVid" controls style="display:none;"></video>
  <button class="pdx-zoom-close" onclick="pdxCloseZoom()">✕</button>
</div>

<script>
const pdxItems  = document.querySelectorAll('#pdxMain img, #pdxMain video');
const pdxThumbs = document.querySelectorAll('.pdx-thumb');
let pdxIndex = 0;

function pdxShow(i) {
  pdxItems.forEach(el => { el.classList.remove('active'); if (el.tagName==='VIDEO') el.pause(); });
  pdxThumbs.forEach(el => el.classList.remove('active'));
  pdxItems[i].classList.add('active');
  if (pdxThumbs[i]) pdxThumbs[i].classList.add('active');
  pdxIndex = i;
}
function pdxShift(dir) { pdxShow((pdxIndex + dir + pdxItems.length) % pdxItems.length); }

// Zoom
const pdxZoom    = document.getElementById('pdxZoom');
const pdxZoomImg = document.getElementById('pdxZoomImg');
const pdxZoomVid = document.getElementById('pdxZoomVid');

document.getElementById('pdxMain').addEventListener('click', e => {
  if (e.target.closest('.pdx-arrow')) return;
  const el = pdxItems[pdxIndex];
  if (el.tagName === 'IMG') {
    pdxZoomImg.src = el.src;
    pdxZoomImg.style.display = 'block';
    pdxZoomVid.style.display = 'none';
  } else if (el.tagName === 'VIDEO') {
    pdxZoomVid.src = el.querySelector('source').src;
    pdxZoomVid.style.display = 'block';
    pdxZoomImg.style.display = 'none';
  }
  pdxZoom.style.display = 'flex';
  document.body.style.overflow = 'hidden';
});

function pdxCloseZoom() {
  pdxZoom.style.display = 'none';
  pdxZoomVid.pause();
  document.body.style.overflow = '';
}
document.addEventListener('keydown', e => { if (e.key === 'Escape') pdxCloseZoom(); });

// Swipe
let startX = 0;
document.getElementById('pdxMain').addEventListener('touchstart', e => startX = e.touches[0].clientX, {passive:true});
document.getElementById('pdxMain').addEventListener('touchend', e => {
  const dx = e.changedTouches[0].clientX - startX;
  if (dx > 50) pdxShift(-1);
  if (dx < -50) pdxShift(1);
});

// Star rating
const labels = ['','Terrible','Poor','Average','Good','Excellent'];
function setRating(val) {
  document.getElementById('ratingVal').value = val;
  document.getElementById('starHint').textContent = labels[val];
  document.querySelectorAll('.star-pick').forEach((s,i) => s.classList.toggle('active', i < val));
}
document.querySelectorAll('.star-pick').forEach(s => {
  s.addEventListener('mouseover', () => {
    const v = parseInt(s.dataset.val);
    document.querySelectorAll('.star-pick').forEach((el,i) => el.classList.toggle('hover', i < v));
  });
  s.addEventListener('mouseout', () => {
    document.querySelectorAll('.star-pick').forEach(el => el.classList.remove('hover'));
  });
});
</script>
</body>
</html>