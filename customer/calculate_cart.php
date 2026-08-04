<?php
include('../config/db.php');
session_start();

header('Content-Type: application/json');

$customer_id = $_SESSION['user_id'] ?? 0;
// We'll accept both country_code and country to be safe, but we'll use 'country' to match the checkout logic
$country = $_GET['country'] ?? $_GET['country_code'] ?? '';

// commission
$setting = $conn->query("SELECT admin_commission_percentage FROM settings LIMIT 1")->fetch_assoc();
$commission_percentage = (float)($setting['admin_commission_percentage'] ?? 0);

// CBM price per 1 CBM
$cbm_row = $conn->query("SELECT price_per_cbm FROM cbm_settings LIMIT 1")->fetch_assoc();
$cbm_price_global = (float)($cbm_row['price_per_cbm'] ?? 0);

// cart items
$cart_items = $conn->query("
SELECT p.price, p.weight_kg, p.cbm, p.shipping_type, p.is_dangerous, ci.quantity, c.country_code
FROM carts ca
JOIN cart_items ci ON ca.id = ci.cart_id
JOIN products p ON ci.product_id = p.id
LEFT JOIN companies c ON p.company_id = c.id
WHERE ca.user_id = $customer_id
");

$cart_total = 0;

while ($item = $cart_items->fetch_assoc()) {
    $is_dangerous = (int)($item['is_dangerous'] ?? 0);
$weight = (float)($item['weight_kg'] ?? 0);
$cbm = (float)($item['cbm'] ?? 0);
$type = strtolower($item['shipping_type'] ?? 'air');
    $qty = (int)$item['quantity'];
    $price = (float)$item['price'];

    // product + commission
    $price_with_commission = $price * (1 + $commission_percentage / 100);

    


    $type = strtolower($item['shipping_type'] ?? 'air');

    if ($type === 'air') {
        $weight = (float)$item['weight_kg'];
        if ($weight > 0) {
            
            $shipping_cost = 0;
            $stmt = $conn->prepare("
                SELECT extra_price 
                FROM shipping_rules
                WHERE ? BETWEEN min_weight AND max_weight
                  AND is_dangerous = ?
                LIMIT 1
            ");
            $stmt->bind_param("di", $weight, $is_dangerous);
            $stmt->execute();
            $res = $stmt->get_result();
            if ($r = $res->fetch_assoc()) {
                $shipping_cost = (float)$r['extra_price'];
            }
            $stmt->close();
        }
    }elseif ($type === 'sea') {
    $cbm = (float)($item['cbm'] ?? 0);
    $shipping_cost = ($cbm > 0) ? ($cbm * $cbm_price_global) : 0;
}

    $item_total = $price_with_commission * $qty;
    $item_shipping = $shipping_cost * $qty;

    $cart_total += $item_total + $item_shipping;
}
    $cart_total = round($cart_total * 2) / 2;

$delivery_fee = 0;
if (!empty($country)) {
    // Check by country name as used in the checkout form
    $stmt = $conn->prepare("SELECT fee FROM delivery_fees WHERE country = ? LIMIT 1");
    $stmt->bind_param("s", $country);
    $stmt->execute();
    $res = $stmt->get_result()->fetch_assoc();
    $delivery_fee = (float)($res['fee'] ?? 0);
    $stmt->close();
}

// Enforce consistent 0.5 rounding to prevent floating-point noise
$delivery_fee = round($delivery_fee * 2) / 2;
$total = $cart_total + $delivery_fee;
$total = round($total * 2) / 2;

echo json_encode([
    'status' => 'success',
    'delivery_fee' => $delivery_fee,
    'cart_total' => $cart_total,
    'total' => $total
]);
exit;
?>
<?php
?><
