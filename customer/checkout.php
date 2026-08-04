<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../auth/login.php"); exit;
}
$customer_id = $_SESSION['user_id'] ?? 0;

$customer_query = $conn->prepare("SELECT country_code FROM users WHERE id = ?");
$customer_query->bind_param("i", $customer_id);
$customer_query->execute();
$customer = $customer_query->get_result()->fetch_assoc();

$customer_country = strtolower($customer['country_code'] ?? '');



$customer_id = (int)$_SESSION['user_id'];
$order_placed = false;

$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;

$cbm_row = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1")->fetch_assoc();
$cbm_price_global = (float)($cbm_row['price_per_cbm'] ?? 0);

$cart_items = $conn->query("SELECT p.id, p.name, p.price, p.quantity AS stock_qty, ci.quantity, p.weight_kg, p.cbm, p.shipping_type, p.is_dangerous, c.country_code FROM carts ca JOIN cart_items ci ON ca.id = ci.cart_id JOIN products p ON ci.product_id = p.id LEFT JOIN companies c ON p.company_id = c.id WHERE ca.user_id = $customer_id");

$total_cart_price = 0;
$cart_data = [];
$cart_display = [];

while ($row = $cart_items->fetch_assoc()) {
$shipping_cost = 0;

    $type = strtolower($row['shipping_type'] ?? 'air');

    if ($type === 'air') {

        $stmt = $conn->prepare("

            SELECT extra_price 

            FROM shipping_rules 

            WHERE ?
            
             BETWEEN min_weight AND max_weight 

              AND is_dangerous = ? 

            LIMIT 1

        ");

        $stmt->bind_param("di",

           

            $row['weight_kg'],

            $row['is_dangerous']

        );

        $stmt->execute();

        $res = $stmt->get_result();

        if ($r = $res->fetch_assoc()) {

            $shipping_cost = (float)$r['extra_price'];

        }

        $stmt->close();

    }

    elseif ($type === 'sea') {

        $shipping_cost = (float)$row['cbm'] * $cbm_price_global;

    }
    $final_unit_price = ($row['price'] * (1 + $commission_percentage/100)) + $shipping_cost;

    $subtotal = $final_unit_price * $row['quantity'];
    $total_cart_price += $subtotal;
    $cart_data[] = ['id' => $row['id'], 'final_unit_price' => $final_unit_price, 'quantity' => $row['quantity']];
    $cart_display[] = ['name' => $row['name'], 'qty' => $row['quantity'], 'subtotal' => $subtotal];
}
    $final_unit_price  = round($final_unit_price * 2) / 2;
    
$delivery_options = $conn->query("SELECT DISTINCT country FROM delivery_fees ORDER BY country ASC");

if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['place_order'])) {
    $country = $_POST['country'] ?? '';
    $r = $conn->query("SELECT fee FROM delivery_fees WHERE country='$country' LIMIT 1")->fetch_assoc();
    $delivery_fee = (float)($r['fee'] ?? 0);
    $final_price = $total_cart_price + $delivery_fee;
    
    $conn->begin_transaction();
    try {
        $stmt = $conn->prepare("INSERT INTO orders (user_id, fullname, phone, email, address, city, country, notes, total_price, delivery_fee, status, created_at) VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 'pending', NOW())");
        $stmt->bind_param("issssssddd", $customer_id, $_POST['fullname'], $_POST['phone'], $_POST['email'], $_POST['address'], $_POST['city'], $country, $_POST['notes'], $final_price, $delivery_fee);
        $stmt->execute();
        $order_id = $conn->insert_id;
        foreach ($cart_data as $item) {
            $stmt_item = $conn->prepare("INSERT INTO order_items (order_id, product_id, quantity, price) VALUES (?, ?, ?, ?)");
            $stmt_item->bind_param("iiid", $order_id, $item['id'], $item['quantity'], $item['final_unit_price']);
            $stmt_item->execute();
            $stmt_item->close();
            $conn->query("UPDATE products SET quantity = quantity - {$item['quantity']} WHERE id = {$item['id']}");
        }
        $cart_row = $conn->query("SELECT id FROM carts WHERE user_id = $customer_id")->fetch_assoc();
        if ($cart_row) $conn->query("DELETE FROM cart_items WHERE cart_id = {$cart_row['id']}");
        $conn->commit();
        $order_placed = true;
        $placed_order_id = $order_id;
        $placed_total = $final_price;
    } catch (Exception $e) {
        $conn->rollback();
        die("Order failed: " . $e->getMessage());
    }
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Checkout — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<?php if ($order_placed): ?>
<div class="rd-success-wrap">
  <div class="rd-success-icon">✅</div>
  <h2>Order Placed Successfully!</h2>
  <p>Your order has been received and is being processed.</p>
  <div class="rd-success-meta">
    <div class="rd-success-meta-row">
      <span>Order ID</span>
      <span>#<?= $placed_order_id ?></span>
    </div>
    <div class="rd-success-meta-row">
      <span>Total Paid</span>
      <span>$<?= number_format($placed_total, 2) ?></span>
    </div>
    <div class="rd-success-meta-row">
      <span>Status</span>
      <span><span class="rd-status-badge status-pending">Pending</span></span>
    </div>
  </div>
  <div class="rd-success-btns">
    <a href="home.php" class="rd-btn-primary">Continue Shopping</a>
    <a href="orders.php" class="rd-btn-ghost">View My Orders</a>
  </div>
</div>

<?php else: ?>

<div class="rd-page">
  <div class="rd-page-header">
    <h1 class="rd-page-title">Checkout</h1>
    <a href="cart.php" class="rd-back-link">← Back to Cart</a>
  </div>

  <div class="rd-checkout-grid">
    <div class="rd-form-card">
      <div class="rd-form-card-head"><h2>Delivery Information</h2></div>
      <div class="rd-form-body">
        <form method="POST" id="checkoutForm">
          <div class="rd-form-section">Customer Information</div>
          <div class="rd-form-row">
            <label class="rd-form-label">Full Name *</label>
            <input type="text" name="fullname" placeholder="Your full name" required>
          </div>
          <div class="rd-form-row">
            <label class="rd-form-label">Phone *</label>
            <input type="tel" name="phone" placeholder="Phone number" required>
          </div>
          <div class="rd-form-row">
            <label class="rd-form-label">Email</label>
            <input type="email" name="email" placeholder="your@email.com">
          </div>

          <div class="rd-form-section" style="margin-top:24px;">Delivery Address</div>
          <div class="rd-form-row">
            <label class="rd-form-label">Address *</label>
            <input type="text" name="address" placeholder="Street address" required>
          </div>
          <div class="rd-form-row">
            <label class="rd-form-label">City *</label>
            <input type="text" name="city" placeholder="City" required>
          </div>
          <div class="rd-form-row">
            <label class="rd-form-label">Country *</label>
<select name="country" required id="countrySelect">
  <option value="">Select country</option>
  <?php while ($c = $delivery_options->fetch_assoc()): ?>
    <option value="<?= $c['country'] ?>">
      <?= $c['country'] ?>
    </option>
  <?php endwhile; ?>
</select>
          </div>

         <div class="terms-wrap">
  <label>
    <input type="checkbox" id="accept_terms" name="accept_terms" value="1">
    To ensure fairness and secure your order, a 20% deposit is required at checkout.
  </label>

  <div id="termsError" style="color:red; font-size:14px; margin-top:6px; display:none;">
    You must accept the terms to continue.
  </div>

  <ul class="terms-list">
    <li>The remaining amount will be paid upon delivery.</li>
    <li>Payments can be made via Wish Money, OMT, or Visa/MasterCard using the provided contact number <strong>+961 71 108 823</strong>.</li>
  </ul>
</div>




          <div class="rd-form-row">
            <label class="rd-form-label">Notes</label>
            <input type="text" name="notes" placeholder="Optional delivery notes">
          </div>
          <button type="submit" name="place_order" class="rd-place-order"  id="orderBtn" >Confirm & Place Order →</button>
        </form>
      </div>
    </div>

    <div class="rd-order-summary">
      <div class="rd-order-summary-head"><h3>Order Summary</h3></div>
      <div class="rd-order-summary-body">
        <?php foreach ($cart_display as $item): ?>
          <div class="rd-order-item">
            <span><?= htmlspecialchars($item['name']) ?> × <?= $item['qty'] ?></span>
            <span>$<?= number_format($item['subtotal'], 2) ?></span>
          </div>
        <?php endforeach; ?>
        <div class="rd-order-item">
          <span>Delivery Fee</span>
          <span id="delivery_cost_display">$0.00</span>
        </div>
        <div class="rd-order-total">
          <span>Total</span>
          <span id="total_display">$<?= number_format($total_cart_price, 2) ?></span>
        </div>
      </div>
    </div>
  </div>
</div>

<script>
const countrySelect = document.getElementById('countrySelect');
const cartTotal = <?= $total_cart_price ?>;

function updateTotals() {
  const country = countrySelect.value;
  if (!country) return;
  fetch(`calculate_cart.php?country_code=${country}`)
    .then(res => res.json())
    .then(data => {
      document.getElementById('delivery_cost_display').textContent = '$' + parseFloat(data.delivery_fee||0).toFixed(2);
      document.getElementById('total_display').textContent = '$' + parseFloat(data.total||0).toFixed(2);
    });
}
countrySelect.addEventListener('change', updateTotals);
</script>
<script>
const form = document.getElementById('checkoutForm');
const checkbox = document.getElementById('accept_terms');
const error = document.getElementById('termsError');

form.addEventListener('submit', function(e) {
  if (!checkbox.checked) {
    e.preventDefault();
    error.style.display = 'block';
    checkbox.scrollIntoView({ behavior: 'smooth', block: 'center' });
  }
});

// يخفي الخطأ لما يعمل check
checkbox.addEventListener('change', function() {
  if (this.checked) {
    error.style.display = 'none';
  }
});
</script>
<?php endif; ?>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>