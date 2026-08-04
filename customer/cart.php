<?php
include('../config/db.php');
session_start();
include('shipping_helper.php');

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../auth/login.php"); exit;
}

$customer_id = $_SESSION['user_id'];

$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = $setting['admin_commission_percentage'] ?? 0;

$cbm_setting = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1");
$pricePerCbm = $cbm_setting ? (float)$cbm_setting->fetch_assoc()['price_per_cbm'] : 0;

if (isset($_POST['remove'])) {
    $item_id = intval($_POST['item_id']);
    $stmt = $conn->prepare("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE ci.id = ? AND c.user_id = ?");
    $stmt->bind_param("ii", $item_id, $customer_id);
    $stmt->execute();
    header("Location: cart.php"); exit;
}

$cart_items = $conn->query("SELECT ci.id AS item_id, p.id AS product_id, p.name, p.price, ci.quantity, p.weight_kg, p.cbm, p.is_dangerous, pi.image_path FROM carts ca JOIN cart_items ci ON ca.id = ci.cart_id JOIN products p ON ci.product_id = p.id LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main = 1 WHERE ca.user_id = $customer_id");

$total = 0;
$rows = [];
while ($r = $cart_items->fetch_assoc()) {
    $shipping_cost = 0;
    if (!empty($r['cbm']) && $r['cbm'] > 0) {
        $shipping_cost = calculateSeaShipping($r['cbm'], $pricePerCbm);
    } else {
        $weight = (float)$r['weight_kg'];
        $is_dangerous = (int)$r['is_dangerous'];
        $stmt = $conn->prepare("SELECT extra_price FROM shipping_rules WHERE ? BETWEEN min_weight AND max_weight AND is_dangerous = ? LIMIT 1");
        $stmt->bind_param("di", $weight, $is_dangerous);
        $stmt->execute();
        $res = $stmt->get_result();
        if ($row_sr = $res->fetch_assoc()) $shipping_cost = (float)$row_sr['extra_price'];
        $stmt->close();
    }
    $final_price_per_item = ($r['price'] * (1 + $commission_percentage/100)) + $shipping_cost; 
    $r['final_price_per_item'] = $final_price_per_item;
    $r['subtotal'] = $final_price_per_item * $r['quantity'];
    $rows[] = $r;
    $total += $r['subtotal'];
    $final_price_per_item  = round($final_price_per_item  * 2) / 2;
}

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>My Cart — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<div class="rd-page">
  <div class="rd-page-header">
    <h1 class="rd-page-title">My Cart</h1>
    <a href="home.php" class="rd-back-link">← Continue Shopping</a>
  </div>

  <?php if (empty($rows)): ?>
    <div class="rd-cart-panel">
      <div class="cart-empty-state">
        <div class="cart-empty-icon">🛒</div>
        <p>Your cart is empty.</p>
        <a href="home.php" class="btn-browse">Browse Products</a>
      </div>
    </div>
  <?php else: ?>
    <div class="rd-cart-grid">
      <div class="rd-cart-panel">
        <table class="rd-table">
          <thead>
            <tr>
              <th>Product</th>
              <th>Qty</th>
              <th>Subtotal</th>
              <th></th>
            </tr>
          </thead>
          <tbody>
            <?php foreach ($rows as $row): ?>
            <tr>
              <td>
                <div class="cart-product-cell">
                  <?php if ($row['image_path']): ?>
                    <img src="../assets/images/<?= htmlspecialchars($row['image_path']) ?>" class="cart-product-img">
                  <?php else: ?>
                    <div style="width:52px;height:52px;display:flex;align-items:center;justify-content:center;font-size:1.5rem;opacity:.3;">📦</div>
                  <?php endif; ?>
                  <span class="cart-product-name"><?= htmlspecialchars($row['name']) ?></span>
                </div>
              </td>
              <td><?= (int)$row['quantity'] ?></td>
              <td><span class="cart-subtotal-val">$<?= number_format($row['subtotal'], 2) ?></span></td>
              <td>
                <form method="POST">
                  <input type="hidden" name="item_id" value="<?= $row['item_id'] ?>">
                  <button type="submit" name="remove" class="btn-remove">Remove</button>
                </form>
              </td>
            </tr>
            <?php endforeach; ?>
          </tbody>
        </table>
      </div>

      <div class="rd-cart-summary">
        <p class="rd-summary-title">Order Summary</p>
        <div class="rd-summary-row">
          <span>Items (<?= count($rows) ?>)</span>
          <span>$<?= number_format($total, 2) ?></span>
        </div>
        <div class="rd-summary-row">
          <span>Shipping</span>
          <span>Included</span>
        </div>
        <div class="rd-summary-total">
          <span>Total</span>
          <span>$<?= number_format($total, 2) ?></span>
        </div>
        <a href="checkout.php" class="btn-checkout">Proceed to Checkout →</a>
      </div>
    </div>
  <?php endif; ?>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>