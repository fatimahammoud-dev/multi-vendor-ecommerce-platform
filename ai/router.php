<?php

function detectIntent($message)
{
    $msg = mb_strtolower($message, 'UTF-8');

    // كلمات تتعلق بالأسعار والمنتجات (عربي + إنجليزي)
    $productKeywords = [
        'price', 'prices', 'cost', 'how much', 'سعر', 'أسعار', 'كم سعر',
        'بكم', 'كم يكلف', 'منتج', 'منتجات', 'product', 'products',
        'buy', 'purchase', 'شراء', 'اشتري', 'متوفر', 'available', 'stock',
        'مخزون', 'كمية'
    ];

    // كلمات تتعلق بالشحن والتوصيل (عربي + إنجليزي)
    $shippingKeywords = [
        'shipping', 'delivery', 'ship', 'deliver', 'شحن', 'توصيل',
        'كم يستغرق', 'متى يوصل', 'رسوم الشحن', 'تكلفة الشحن',
        'shipping cost', 'shipping fee', 'how long', 'tracking'
    ];

    // كلمات تتعلق بالطلبات (عربي + إنجليزي)
    $orderKeywords = [
        'order', 'orders', 'طلب', 'طلبات', 'طلبي', 'my order',
        'cancel', 'إلغاء', 'return', 'استرجاع', 'refund', 'استرداد',
        'status', 'حالة', 'track', 'تتبع'
    ];

    foreach ($productKeywords as $kw) {
        if (mb_strpos($msg, $kw) !== false) {
            return 'product_price';
        }
    }

    foreach ($shippingKeywords as $kw) {
        if (mb_strpos($msg, $kw) !== false) {
            return 'shipping';
        }
    }

    foreach ($orderKeywords as $kw) {
        if (mb_strpos($msg, $kw) !== false) {
            return 'order';
        }
    }

    return 'general';
}
