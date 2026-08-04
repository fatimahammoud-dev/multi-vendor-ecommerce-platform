<?php
/**
 * ============================================
 *  Sigma SmartTech — AI Chatbot Configuration
 * ============================================
 */

require_once __DIR__ . '/../config/db.php';

// -------------------------------------------
// 🔑 Gemini API Key
// -------------------------------------------
// IMPORTANT: ضع مفتاح Gemini API الخاص بك هنا.
// لا تشارك هذا الملف أو ترفعه على Git/GitHub بعد إضافة المفتاح الحقيقي.
// احصل على مفتاحك من: https://aistudio.google.com/app/apikey
define('GEMINI_API_KEY', 'PUT_YOUR_GEMINI_KEY_HERE');

// -------------------------------------------
// 📁 مسار الـ widget (يُستخدم في widget.php)
// -------------------------------------------
// المسار النسبي لمجلد "ai" بالنسبة لجذر الموقع.
// مثال: لو المشروع على https://example.com/ecommerce و مجلد ai في
// /ecommerce/ai → اتركه '/ecommerce/ai'. إذا كان "ai" في جذر الموقع، استخدم '/ai'.
if (!defined('AI_WIDGET_PATH')) {
    define('AI_WIDGET_PATH', '/ecommerce/ai');
}
