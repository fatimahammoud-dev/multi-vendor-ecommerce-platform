<?php

function saveChat($userId, $message, $response)
{
    global $conn;

    // لو ما في connection بقاعدة البيانات، تجاهل الحفظ بدون crash
    if (!isset($conn) || $conn === null) {
        return;
    }

    try {
        $stmt = $conn->prepare("
            INSERT INTO ai_chats
            (user_id, message, response, created_at)
            VALUES (?, ?, ?, NOW())
        ");

        if (!$stmt) {
            return;
        }

        $stmt->bind_param(
            "iss",
            $userId,
            $message,
            $response
        );

        $stmt->execute();
        $stmt->close();

    } catch (Exception $e) {
        // فشل الحفظ لا يوقف الرد للمستخدم
        error_log("AI Chat save error: " . $e->getMessage());
    }
}
