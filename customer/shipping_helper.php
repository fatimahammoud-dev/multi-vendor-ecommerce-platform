<?php

// -------------------------
// Normalize shipping type
// -------------------------
function normalizeShippingType($type) {
    return strtolower(trim($type ?? 'air'));
}

// -------------------------
// Normalize CBM safely
// -------------------------
function normalizeCbm($cbm) {
    if ($cbm === null || $cbm === '') return 0.0;

    $cbm = str_replace(',', '.', $cbm);
    return (float)$cbm;
}

// -------------------------
// SEA shipping
// -------------------------
function calculateSeaShipping($cbm, $pricePerCbm) {
    $cbm = normalizeCbm($cbm);
    $pricePerCbm = (float)$pricePerCbm;

    if ($cbm <= 0 || $pricePerCbm <= 0) return 0.0;

    return round($cbm * $pricePerCbm, 2);
}

// -------------------------
// AIR shipping
// -------------------------
function calculateAirShipping($pdo, $weight, $isDangerous, $country_code) {

    $weight = (float)$weight;
    $country_code = strtoupper(trim($country_code));

    if ($weight <= 0 || empty($country_code)) return 0.0;

    $stmt = $pdo->prepare("
        SELECT extra_price
        FROM shipping_rules
        WHERE :weight BETWEEN min_weight AND max_weight
          AND is_dangerous = :danger
          AND UPPER(country_code) = :country
        ORDER BY min_weight ASC
        LIMIT 1
    ");

    $stmt->execute([
        ':weight'  => $weight,
        ':danger'  => (int)$isDangerous,
        ':country' => $country_code
    ]);

    $row = $stmt->fetch(PDO::FETCH_ASSOC);

    return isset($row['extra_price']) ? (float)$row['extra_price'] : 0.0;
}