<?php
include('../config/db.php');
session_start();

$type = $_GET['type'];
$id = intval($_GET['id']);
$product = intval($_GET['product']);

if ($type == 'image') {
    $conn->query("DELETE FROM product_images WHERE id=$id");
}

if ($type == 'video') {
    $conn->query("DELETE FROM product_videos WHERE id=$id");
}

header("Location: edit_product.php?id=$product");
exit;