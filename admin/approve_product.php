<?php

include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php");
    exit;
}

/* ══ Backend — لم نلمسه ══ */
if (isset($_POST['action'])) {
    $product_id = intval($_POST['product_id']);
    $action     = $_POST['action'];
    $note       = $conn->real_escape_string($_POST['note'] ?? '');

    if ($action === 'approved' || $action === 'rejected') {
        $stmt = $conn->prepare("UPDATE products SET status=? WHERE id=?");
        $stmt->bind_param("si", $action, $product_id);
        $stmt->execute();
        $stmt->close();
    }
if ($action === 'delete') {

    // check if product exists in orders
    $check = $conn->prepare("
        SELECT id 
        FROM order_items 
        WHERE product_id = ?
        LIMIT 1
    ");

    $check->bind_param("i", $product_id);
    $check->execute();

    $resultCheck = $check->get_result();

    // if product exists in customer orders
    if ($resultCheck->num_rows > 0) {

        $_SESSION['error_message'] =
        "Cannot delete this product because it exists in customer orders.";

        header("Location: approve_product.php");
        exit;
    }

    // delete from cart_items
    $stmt = $conn->prepare("
        DELETE FROM cart_items 
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // delete product images
    $stmt = $conn->prepare("
        DELETE FROM product_images 
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // delete product videos
    $stmt = $conn->prepare("
        DELETE FROM product_videos 
        WHERE product_id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    // delete product
    $stmt = $conn->prepare("
        DELETE FROM products 
        WHERE id = ?
    ");

    $stmt->bind_param("i", $product_id);
    $stmt->execute();
    $stmt->close();

    $_SESSION['success_message'] =
    "Product deleted successfully!";
}

    if ($action === 'send_note' && !empty($note)) {
        $stmt = $conn->prepare("UPDATE products SET note=? WHERE id=?");
        $stmt->bind_param("si", $note, $product_id);
        $stmt->execute();
        $stmt->close();
    }

    if ($action === 'approved')    $_SESSION['success_message'] = "Product approved successfully!";
    elseif ($action === 'rejected') $_SESSION['success_message'] = "Product rejected.";
    elseif ($action === 'send_note') $_SESSION['success_message'] = "Comment sent.";

    header("Location: approve_product.php");
    exit;
}

$result = $conn->query("
  SELECT
    p.id, p.name, p.price, p.status, p.note,p.is_dangerous,
    c.name AS company_name,
    GROUP_CONCAT(DISTINCT pi.image_path) AS images,
    GROUP_CONCAT(DISTINCT pv.video_path) AS videos
  FROM products p
  JOIN companies c ON p.company_id = c.id
  LEFT JOIN product_images pi ON p.id = pi.product_id
  LEFT JOIN product_videos pv ON p.id = pv.product_id
  GROUP BY p.id
  ORDER BY p.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Product Approvals — Admin</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-approve.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span><span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Product Approvals</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <a href="dashboard.php" class="admin-btn admin-btn-ghost admin-btn-sm">← Dashboard</a>
    </div>
  </header>

  <main class="admin-content">

    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Product Approvals</h1>
        <p class="admin-page-subtitle">Review, approve, reject, or leave comments on submitted products</p>
      </div>
    </div>

    <?php if (isset($_SESSION['success_message'])): ?>
      <div class="admin-alert admin-alert-success"><?= $_SESSION['success_message'] ?></div>
      <?php unset($_SESSION['success_message']); ?>
    <?php endif; ?>
    <?php if (isset($_SESSION['error_message'])): ?>
  <div class="admin-alert admin-alert-error">
    <?= $_SESSION['error_message'] ?>
  </div>
  <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>

    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">All Products</h2>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Images</th>
              <th>Videos</th>
              <th>Product</th>
              <th>Price</th>
              <th>Company</th>
              <th>Danger ⚠️</th>
              <th>Status</th>
              <th>Actions</th>
              <th>Comment</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>

              <!-- Images -->
              <td>
                <div class="media-scroll">
                <?php if (!empty($row['images'])):
                  foreach (explode(',', $row['images']) as $img): ?>
                    <img src="../assets/images/<?= htmlspecialchars($img) ?>"
                         class="media-item"
                         onclick="openMedia('../assets/images/<?= htmlspecialchars($img) ?>')"
                         alt="product">
                  <?php endforeach; else: ?>
                    <span class="ap-no-media">No images</span>
                <?php endif; ?>
                </div>
              </td>

              <!-- Videos -->
              <td>
                <div class="media-scroll">
                <?php if (!empty($row['videos'])):
                  foreach (explode(',', $row['videos']) as $vid): ?>
                    <video class="media-item"
                           onclick="openMedia('../assets/videos/<?= htmlspecialchars($vid) ?>')">
                      <source src="../assets/videos/<?= htmlspecialchars($vid) ?>" type="video/mp4">
                    </video>
                  <?php endforeach; else: ?>
                    <span class="ap-no-media">No video</span>
                <?php endif; ?>
                </div>
              </td>

              <!-- Name -->
              <td><span class="ap-prod-name" title="<?= htmlspecialchars($row['name']) ?>"><?= htmlspecialchars($row['name']) ?></span></td>

              <!-- Price -->
              <td><span class="ap-price">$<?= number_format($row['price'], 2) ?></span></td>

              <!-- Company -->
              <td style="color:var(--admin-text-2);font-size:13px"><?= htmlspecialchars($row['company_name']) ?></td>
              
              <!-- dangerous  -->
               <td>
<?php
if ($row['is_dangerous'] == 1) {
    echo 'Dangerous ⚠️';
} elseif ($row['is_dangerous'] == 0) {
    echo 'Non Dangerous ✅';
} else {
    echo 'Not Applicable';
}
?>
</td>
              <!-- Status -->
              <td>
                <?php
                  $s = strtolower($row['status']);
                  $map = ['pending'=>'badge-pending','approved'=>'badge-approved','rejected'=>'badge-rejected'];
                  $cls = $map[$s] ?? 'badge-info';
                ?>
                <span class="admin-badge <?= $cls ?>"><?= ucfirst($row['status']) ?></span>
              </td>

              <!-- Actions -->

              <td>
                <div class="ap-action-row">

                  <!-- Approve -->
                  <form method="POST" style="display:contents">
                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                    <button type="submit" name="action" value="approved" class="ap-approve-btn">
                      Approve
                    </button>
                  </form>

                  <!-- Reject -->
                  <form method="POST" style="display:contents">
                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                    <button type="submit" name="action" value="rejected" class="ap-reject-btn">
                      Reject
                    </button>
                  </form>

                  <!-- Delete -->
                  <form method="POST"
                        onsubmit="return confirm('Are you sure you want to delete this product?')"
                        style="display:contents">

                    <input type="hidden" name="product_id" value="<?= $row['id'] ?>">

                    <button type="submit"
                            name="action"
              value="delete"
                            class="ap-delete-btn">
                      🗑 Delete
                    </button>
                  </form>

                </div>
              </td>

              <!-- Comment -->
              <td>
                <form method="POST" style="display:contents">
                  <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
                  <div class="ap-note-row">
                    <input type="text" name="note" class="ap-note-input"
                           placeholder="Write comment…"
                           value="<?= htmlspecialchars($row['note'] ?? '') ?>">
                    <button type="submit" name="action" value="send_note" class="ap-send-btn">Send</button>
                  </div>
                </form>
              </td>

            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

<!-- Lightbox Modal -->
<div id="ap-modal" class="ap-modal" onclick="closeModal()">
  <span class="ap-modal-close" onclick="closeModal()">✕</span>
  <img id="ap-modal-img" style="display:none" alt="">
  <video id="ap-modal-vid" controls style="display:none"></video>
</div>

<script>
function openMedia(src) {
  const modal = document.getElementById('ap-modal');
  const img   = document.getElementById('ap-modal-img');
  const vid   = document.getElementById('ap-modal-vid');
  if (src.match(/\.mp4/i)) {
    vid.src = src; vid.style.display = 'block';
    img.style.display = 'none';
  } else {
    img.src = src; img.style.display = 'block';
    vid.style.display = 'none';
  }
  modal.classList.add('open');
}
function closeModal() {
  document.getElementById('ap-modal').classList.remove('open');
  document.getElementById('ap-modal-vid').pause();
}
</script>
</body>
</html>