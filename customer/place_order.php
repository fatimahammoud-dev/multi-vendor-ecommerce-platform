<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 3) {
    header("Location: ../auth/login.php"); exit;
}

$customer_id = $_SESSION['user_id'];

if ($_SERVER["REQUEST_METHOD"] !== "POST") {
    header("Location: cart.php"); exit;
}

$fullname = trim($_POST['fullname'] ?? '');
$phone    = trim($_POST['phone'] ?? '');
$email    = trim($_POST['email'] ?? '');
$address  = trim($_POST['address'] ?? '');
$city     = trim($_POST['city'] ?? '');
$notes    = trim($_POST['notes'] ?? '');

if (empty($fullname) || empty($phone) || empty($address) || empty($city)) die("Please fill all required fields.");

$result = $conn->query("
SELECT 
SUM(p.price * ci.quantity) AS total 
FROM carts c 
JOIN cart_items ci ON c.id = ci.cart_id 
JOIN products p ON ci.product_id = p.id 
WHERE c.user_id = $customer_id
");
$row = $result->fetch_assoc();
$total_price = $row['total'] ?? 0;
if ($total_price <= 0) die("Your cart is empty.");

$conn->begin_transaction();
try {
    $stmt = $conn->prepare("INSERT INTO orders (user_id, total_price, fullname, phone, email, address, city, notes) VALUES (?, ?, ?, ?, ?, ?, ?, ?)");
    $stmt->bind_param("idssssss", $customer_id, $total_price, $fullname, $phone, $email, $address, $city, $notes);
    $stmt->execute();
    $order_id = $stmt->insert_id;
    $stmt->close();

    $items = $conn->query("SELECT ci.product_id, ci.quantity, p.price FROM carts c JOIN cart_items ci ON c.id = ci.cart_id JOIN products p ON ci.product_id = p.id WHERE c.user_id = $customer_id");
    $stmt = $conn->prepare("INSERT INTO order_items (order_id, product_id, price, quantity) VALUES (?, ?, ?, ?)");
    while ($item = $items->fetch_assoc()) {
        $stmt->bind_param("iidi", $order_id, $item['product_id'], $item['price'], $item['quantity']);
        $stmt->execute();
    }
    $stmt->close();

    $conn->query("DELETE ci FROM cart_items ci JOIN carts c ON ci.cart_id = c.id WHERE c.user_id = $customer_id");
    $conn->commit();
} catch (Exception $e) {
    $conn->rollback();
    die("Order failed. Try again.");
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Order Success — Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/components/rd-navbar.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/layouts/rd-customer-pages.css">
</head>
<body class="shop-body">
<?php include('../includes/navbar.php'); ?>

<div class="rd-success-wrap">
  <div class="rd-success-icon">✅</div>
  <h2>Order Placed Successfully!</h2>
  <p>Your order has been received and is being processed.</p>
  <div class="rd-success-meta">
    <div class="rd-success-meta-row">
      <span>Order ID</span>
      <span>#<?= $order_id ?></span>
    </div>
    <div class="rd-success-meta-row">
      <span>Total</span>
      <span>$<?= number_format($total_price, 2) ?></span>
    </div>

  <div class="rd-success-btns">
    <a href="home.php" class="rd-btn-primary">Continue Shopping</a>
    <a href="orders.php" class="rd-btn-ghost">View My Orders</a>
  </div>
</div>

<link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.5.0/css/all.min.css">
</body>
</html>