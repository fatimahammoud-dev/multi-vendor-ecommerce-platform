<?php

function handleProductQuestion($message)
{
    global $conn;

    $products = [];

    // If a DB connection is available, fetch products
    if (isset($conn) && $conn !== null) {
        $sql = "
            SELECT
                p.name,
                p.price,
                p.stock,
                c.name AS category
            FROM products p
            LEFT JOIN categories c ON c.id = p.category_id
            WHERE p.status = 'approved'
            ORDER BY p.created_at DESC
            LIMIT 30
        ";

        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $products[] = $row;
            }
        }
    }

    if (empty($products)) {
        $productInfo = "No product data is available at the moment.";
    } else {
        $productInfo = json_encode($products, JSON_UNESCAPED_UNICODE);
    }

    $prompt = "
Customer question:
\"{$message}\"

Available products in the store:
{$productInfo}

Instructions:
- Answer only based on the data provided above
- Never invent prices or products that aren't in the data
- If the customer can't find what they want, suggest they contact support
- Be concise and friendly
";

    return askOpenAI($prompt);
}
