<?php

session_start();

require_once 'config.php';
require_once 'security.php';
require_once 'router.php';
require_once 'openai.php';
require_once 'save_chat.php';

header('Content-Type: application/json; charset=utf-8');

// منع caching للـ AJAX
header('Cache-Control: no-cache, no-store, must-revalidate');

// قبول طلبات POST فقط
if ($_SERVER['REQUEST_METHOD'] !== 'POST') {
    http_response_code(405);
    echo json_encode(['reply' => 'Method not allowed.']);
    exit;
}

$raw  = file_get_contents("php://input");
$data = json_decode($raw, true);

$message = trim($data['message'] ?? '');

if ($message === '') {
    echo json_encode(['reply' => 'Please type your question.']);
    exit;
}

// Protection: check message length
if (mb_strlen($message) > 1000) {
    echo json_encode(['reply' => 'Your message is too long. Please shorten it.']);
    exit;
}

// Filter restricted questions
if (isBlockedQuestion($message)) {
    $reply = "I'm sorry, I cannot provide internal or private information.";

    saveChat(
        $_SESSION['user_id'] ?? null,
        $message,
        $reply
    );

    echo json_encode(['reply' => $reply]);
    exit;
}

// تحديد نوع السؤال والرد المناسب
$intent = detectIntent($message);

switch ($intent) {
    case 'product_price':
        require_once 'services/product_service.php';
        $reply = handleProductQuestion($message);
        break;

    case 'shipping':
        require_once 'services/shipping_service.php';
        $reply = handleShippingQuestion($message);
        break;

    case 'order':
        $reply = askOpenAI(
            "Customer question about their order:\n\"{$message}\"\n\n" .
            "Instructions: Tell the customer they can track their order from the " .
            "'My Orders' page in their account. Ask for the order ID only if needed " .
            "for general guidance — never reveal real order data. If they have a " .
            "problem, suggest contacting support."
        );
        break;

    default:
        $reply = askOpenAI(
            "Customer question:\n\"{$message}\"\n\n" .
            "Instructions: Answer concisely and in a friendly tone."
        );
}

saveChat(
    $_SESSION['user_id'] ?? null,
    $message,
    $reply
);

echo json_encode(
    ['reply' => $reply],
    JSON_UNESCAPED_UNICODE
);
