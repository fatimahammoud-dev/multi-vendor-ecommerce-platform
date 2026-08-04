<?php
include('../config/db.php');
session_start();

header('Content-Type: application/json');

$weight = floatval($_GET['weight'] ?? 0);
$country_code = $_GET['country_code'] ?? '';
$is_dangerous = intval($_GET['is_dangerous'] ?? 0);

$weight_cost = 0;

$stmt = $conn->prepare("
    SELECT extra_price 
    FROM shipping_rules 
    WHERE country_code=? 
      AND is_dangerous=? 
      AND ? BETWEEN min_weight AND max_weight
    ORDER BY min_weight ASC 
    LIMIT 1
");

$stmt->bind_param("sid", $country_code, $is_dangerous, $weight);
$stmt->execute();

$res = $stmt->get_result();

if ($row = $res->fetch_assoc()) {
    $weight_cost = floatval($row['extra_price']);
}

echo json_encode([
    'weight_cost' => $weight_cost
]);