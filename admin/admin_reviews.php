<?php
include('../config/db.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

// Delete review
if (isset($_GET['delete_id'])) {
    $delete_id = intval($_GET['delete_id']);
    $stmt = $conn->prepare("DELETE FROM reviews WHERE id=?");
    $stmt->bind_param("i", $delete_id);
    $stmt->execute();
    header("Location: admin_reviews.php"); exit;
}

// Search
$search     = isset($_GET['search']) ? trim($_GET['search']) : '';
$like       = "%$search%";

if ($search) {
    $stmt = $conn->prepare("
        SELECT r.id AS review_id, r.rating, r.comment, r.created_at,
               r.customer_name, p.name AS product_name
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        WHERE r.customer_name LIKE ? OR p.name LIKE ?
        ORDER BY r.created_at DESC
    ");
    $stmt->bind_param("ss", $like, $like);
    $stmt->execute();
    $reviews = $stmt->get_result();
} else {
    $reviews = $conn->query("
        SELECT r.id AS review_id, r.rating, r.comment, r.created_at,
               r.customer_name, p.name AS product_name
        FROM reviews r
        JOIN products p ON r.product_id = p.id
        ORDER BY r.created_at DESC
    ");
}

// Stats
$total_reviews = $conn->query("SELECT COUNT(*) AS c FROM reviews")->fetch_assoc()['c'];
$avg_rating    = $conn->query("SELECT ROUND(AVG(rating),1) AS a FROM reviews")->fetch_assoc()['a'] ?? '—';
$low_reviews   = $conn->query("SELECT COUNT(*) AS c FROM reviews WHERE rating <= 2")->fetch_assoc()['c'];
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Reviews — Sigma SmartTech Admin</title>

  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-reviews.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <!-- Top Bar -->
  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span>
        <span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Reviews</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <span class="topbar-greeting">Welcome back, <strong><?= htmlspecialchars($_SESSION['username']) ?></strong></span>
    </div>
  </header>

  <main class="admin-content">

    <!-- Page Header -->
    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Customer Reviews</h1>
        <p class="admin-page-subtitle">Manage and moderate all product reviews</p>
      </div>
    </div>

    <!-- Stats -->
    <div class="reviews-stats">

      <div class="rv-stat-card">
        <div class="rv-stat-icon orange">
          <!-- Star icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"/>
          </svg>
        </div>
        <div>
          <div class="rv-stat-val"><?= $total_reviews ?></div>
          <div class="rv-stat-lbl">Total Reviews</div>
        </div>
      </div>

      <div class="rv-stat-card">
        <div class="rv-stat-icon gold">
          <!-- Bar chart icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <line x1="18" y1="20" x2="18" y2="10"/>
            <line x1="12" y1="20" x2="12" y2="4"/>
            <line x1="6"  y1="20" x2="6"  y2="14"/>
            <line x1="2"  y1="20" x2="22" y2="20"/>
          </svg>
        </div>
        <div>
          <div class="rv-stat-val"><?= $avg_rating ?></div>
          <div class="rv-stat-lbl">Average Rating</div>
        </div>
      </div>

      <div class="rv-stat-card">
        <div class="rv-stat-icon red">
          <!-- Thumbs down icon -->
          <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
            <path d="M10 15v4a3 3 0 0 0 3 3l4-9V2H5.72a2 2 0 0 0-2 1.7l-1.38 9a2 2 0 0 0 2 2.3H10z"/>
            <path d="M17 2h2.67A2.31 2.31 0 0 1 22 4v7a2.31 2.31 0 0 1-2.33 2H17"/>
          </svg>
        </div>
        <div>
          <div class="rv-stat-val"><?= $low_reviews ?></div>
          <div class="rv-stat-lbl">Low Ratings (≤2★)</div>
        </div>
      </div>

    </div>

    <!-- Reviews Card -->
    <div class="admin-card">

      <div class="admin-card-head">
        <h2 class="admin-card-title">All Reviews</h2>
        <form class="reviews-search-form" method="GET">
          <div class="reviews-search-wrap">
            <span class="search-icon">
              <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                <circle cx="11" cy="11" r="8"/>
                <line x1="21" y1="21" x2="16.65" y2="16.65"/>
              </svg>
            </span>
            <input
              type="text"
              name="search"
              class="reviews-search-input"
              placeholder="Search by customer or product…"
              value="<?= htmlspecialchars($search) ?>"
            >
          </div>
          <button type="submit" class="btn-search">Search</button>
          <?php if ($search): ?>
            <a href="admin_reviews.php" class="btn-reset">
              <svg viewBox="0 0 24 24" fill="none" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg" style="width:13px;height:13px;stroke:currentColor">
                <line x1="18" y1="6" x2="6" y2="18"/>
                <line x1="6"  y1="6" x2="18" y2="18"/>
              </svg>
              Reset
            </a>
          <?php endif; ?>
        </form>
      </div>

      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Customer</th>
              <th>Product</th>
              <th>Rating</th>
              <th>Comment</th>
              <th>Date</th>
              <th>Action</th>
            </tr>
          </thead>
          <tbody>
            <?php
            $rows = $reviews->fetch_all(MYSQLI_ASSOC);
            if (count($rows) === 0):
            ?>
            <tr>
              <td colspan="6">
                <div class="admin-empty">
                  <div class="admin-empty-icon">⭐</div>
                  <p><?= $search ? 'No reviews match your search.' : 'No reviews yet.' ?></p>
                </div>
              </td>
            </tr>
            <?php else: foreach ($rows as $row): ?>
            <tr>
              <td>
                <div class="rv-customer">
                  <div class="rv-avatar">
                    <?= strtoupper(substr($row['customer_name'], 0, 1)) ?>
                  </div>
                  <span class="rv-customer-name"><?= htmlspecialchars($row['customer_name']) ?></span>
                </div>
              </td>
              <td>
                <span class="rv-product"><?= htmlspecialchars($row['product_name']) ?></span>
              </td>
              <td>
                <div class="rv-stars">
                  <?php
                  $full  = intval($row['rating']);
                  $empty = 5 - $full;
                  for ($i = 0; $i < $full;  $i++) echo '<span class="s-full">★</span>';
                  for ($i = 0; $i < $empty; $i++) echo '<span class="s-empty">☆</span>';
                  ?>
                  <span class="rv-rating-num"><?= $row['rating'] ?>.0</span>
                </div>
              </td>
              <td>
                <span class="rv-comment" title="<?= htmlspecialchars($row['comment']) ?>">
                  <?= htmlspecialchars($row['comment']) ?>
                </span>
              </td>
              <td>
                <span class="rv-date"><?= date('M d, Y', strtotime($row['created_at'])) ?></span>
              </td>
              <td>
                <a
                  href="admin_reviews.php?delete_id=<?= $row['review_id'] ?>"
                  class="btn-delete-rv"
                  onclick="return confirm('Delete this review?');"
                >
                  <!-- Trash icon -->
                  <svg viewBox="0 0 24 24" fill="none" stroke-width="1.8" stroke-linecap="round" stroke-linejoin="round" xmlns="http://www.w3.org/2000/svg">
                    <polyline points="3 6 5 6 21 6"/>
                    <path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/>
                    <path d="M10 11v6M14 11v6"/>
                    <path d="M9 6V4a1 1 0 0 1 1-1h4a1 1 0 0 1 1 1v2"/>
                  </svg>
                  Delete
                </a>
              </td>
            </tr>
            <?php endforeach; endif; ?>
          </tbody>
        </table>
      </div>

    </div><!-- /admin-card -->

  </main>
</div>

</body>
</html>