<?php
include('../config/db.php');

$id = intval($_POST['id'] ?? 0);
$type = $_POST['type'] ?? '';

if ($type === 'image') {

    $img = $conn->query("SELECT image_path FROM product_images WHERE id=$id")->fetch_assoc();
    if ($img) {
        @unlink("../assets/images/" . $img['image_path']);
        $conn->query("DELETE FROM product_images WHERE id=$id");
    }

    echo "success";
}

elseif ($type === 'video') {

    $vid = $conn->query("SELECT video_path FROM product_videos WHERE id=$id")->fetch_assoc();
    if ($vid) {
        @unlink("../assets/videos/" . $vid['video_path']);
        $conn->query("DELETE FROM product_videos WHERE id=$id");
    }

    echo "success";
}
?>