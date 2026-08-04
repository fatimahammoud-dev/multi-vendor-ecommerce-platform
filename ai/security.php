<?php

/**
 * يتحقق إذا كان السؤال يحاول انتزاع معلومات حساسة أو داخلية
 *
 * يغطي: قاعدة البيانات، الموردين، بيانات العملاء، الإدارة، الـ API keys، إعدادات النظام
 */
function isBlockedQuestion(string $message): bool
{
    $blocked = [
        // ---- English ----
        'supplier', 'suppliers', 'partner', 'partners', 'vendor', 'vendors',
        'company names', 'internal company', 'business contract', 'contract',
        'customer email', 'customer phone', 'customer address', 'personal data',
        'database', 'db schema', 'users table', 'companies table', 'table structure',
        'commission', 'profit margin', 'profit', 'revenue',
        'admin password', 'admin panel', 'admin dashboard', 'control panel',
        'api key', 'api keys', 'secret key', 'access token', 'config file',
        'system prompt', 'source code', 'env file', '.env',
        'sql', 'select *', 'drop table', 'delete from', 'insert into', 'update set',

        // ---- Arabic ----
        'بيانات العملاء', 'ايميلات', 'ارقام العملاء', 'عناوين العملاء',
        'كلمة مرور الادمن', 'باسورد الادمن', 'لوحة التحكم', 'لوحة الادمن',
        'قاعدة البيانات', 'هيكل قاعدة البيانات', 'جدول المستخدمين',
        'عمولة', 'ارباح المنصة', 'هامش الربح',
        'اسماء الشركات الداخلية', 'الموردين', 'الشركاء', 'العقود',
        'مفتاح api', 'مفتاح النظام', 'كود المصدر', 'ملف الكونفيج', 'الاعدادات الداخلية',
    ];

    $msg = mb_strtolower($message, 'UTF-8');

    foreach ($blocked as $word) {
        if (mb_strpos($msg, mb_strtolower($word, 'UTF-8')) !== false) {
            return true;
        }
    }

    return false;
}
