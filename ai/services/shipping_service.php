<?php

function handleShippingQuestion($message)
{
    global $conn;

    $fees = [];

    // If a DB connection is available, fetch shipping fees
    if (isset($conn) && $conn !== null) {
        $sql = "
            SELECT
                country,
                fee,
                type
            FROM delivery_fees
            ORDER BY country
        ";

        $result = $conn->query($sql);

        if ($result) {
            while ($row = $result->fetch_assoc()) {
                $fees[] = $row;
            }
        }
    }

    if (empty($fees)) {
        $feesInfo = "No shipping fee information is available at the moment.";
    } else {
        $feesInfo = json_encode($fees, JSON_UNESCAPED_UNICODE);
    }

    $prompt = "
Customer question:
\"{$message}\"

Available delivery fees:
{$feesInfo}

Instructions:
- Answer only based on the data provided above
- Mention the shipping type (air/sea) if it's specified
- If no info is available for the requested country, suggest contacting support
- Be concise and friendly
";

    return askOpenAI($prompt);
}
