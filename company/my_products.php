<?php
// Path: company/my_products.php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

if (isset($_POST['action']) && $_POST['action'] === 'delete') {

    $product_id = intval($_POST['product_id']);

    try {

        // حذف من cart_items (إذا موجود)
        $stmt = $conn->prepare("DELETE FROM cart_items WHERE product_id=?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        // حذف الصور
        $stmt = $conn->prepare("DELETE FROM product_images WHERE product_id=?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        // حذف الفيديوهات
        $stmt = $conn->prepare("DELETE FROM product_videos WHERE product_id=?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        // حذف المنتج نفسه
        $stmt = $conn->prepare("DELETE FROM products WHERE id=?");
        $stmt->bind_param("i", $product_id);
        $stmt->execute();

        $_SESSION['success_message'] = "Product deleted successfully!";

    } catch (Exception $e) {
        $_SESSION['error_message'] = "Cannot delete this product because it exists in customer orders.";
    }

    header("Location: my_products.php");
    exit;
}

$user_id      = $_SESSION['user_id'];
$company      = $conn->query("SELECT id, name FROM companies WHERE user_id=$user_id")->fetch_assoc();
$company_name = $company['name'] ?? 'Company';

$stmt = $conn->prepare("
    SELECT p.id, p.name, p.price, p.quantity, p.status, p.note
    FROM products p
    JOIN companies c ON p.company_id = c.id
    WHERE c.user_id = ?
    ORDER BY p.id DESC
");
$stmt->bind_param("i", $user_id);
$stmt->execute();
$result = $stmt->get_result();

$active_page = 'my_products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>My Products — Sigma Smart Tech</title>
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-pages.css">
</head>
<body class="co-panel">

<?php include('../includes/company_sidebar.php'); ?>

<div class="co-main">
  <header class="co-topbar">
    <div class="co-topbar-left">
      <button class="co-menu-toggle" id="menuToggle">
        <svg viewBox="0 0 24 24"><line x1="3" y1="6" x2="21" y2="6"/><line x1="3" y1="12" x2="21" y2="12"/><line x1="3" y1="18" x2="21" y2="18"/></svg>
      </button>
      <div>
        <div class="co-topbar-title">My Products</div>
        <div class="co-breadcrumb"><span>Dashboard</span> / Products</div>
      </div>
    </div>
    <div class="co-topbar-right">
      <a href="add_product.php" class="co-btn co-btn-primary" style="padding:8px 16px;font-size:13px;display:inline-flex;align-items:center;gap:6px;text-decoration:none;border-radius:8px;">
        <svg viewBox="0 0 24 24" style="width:13px;height:13px;stroke:#fff;fill:none;stroke-width:2.5;stroke-linecap:round;">
          <line x1="12" y1="5" x2="12" y2="19"/><line x1="5" y1="12" x2="19" y2="12"/>
        </svg>
        Add Product
      </a>
    </div>
  </header>

  <main class="co-content">
    <div class="co-page-header">
      <div>
        <div class="co-page-title">Product Catalog</div>
        <div class="co-page-sub">Manage and track all your submitted products</div>
      </div>

    </div>



   <div class="co-panel">

  <!-- SUCCESS -->
  <?php if (!empty($_SESSION['success_message'])): ?>
    <div class="co-alert co-alert-success">
      <?= htmlspecialchars($_SESSION['success_message']); ?>
    </div>
    <?php unset($_SESSION['success_message']); ?>
  <?php endif; ?>

  <!-- ERROR -->
  <?php if (!empty($_SESSION['error_message'])): ?>
    <div class="co-alert co-alert-error">
      <?= htmlspecialchars($_SESSION['error_message']); ?>
    </div>
    <?php unset($_SESSION['error_message']); ?>
  <?php endif; ?>

  <div class="co-panel-head">
        <div class="co-panel-title">All Products</div>
        <div class="co-controls">
          <div class="co-search">
            <svg viewBox="0 0 24 24"><circle cx="11" cy="11" r="8"/><line x1="21" y1="21" x2="16.65" y2="16.65"/></svg>
            <input type="text" id="searchInput" placeholder="Search product..." onkeyup="searchTable()">
          </div>
        </div>
      </div>

      <div class="co-scroll">
        <?php if ($result->num_rows === 0): ?>
          <div class="co-empty">
            <div class="co-empty-icon">
              <svg viewBox="0 0 24 24"><path d="M21 16V8a2 2 0 0 0-1-1.73l-7-4a2 2 0 0 0-2 0l-7 4A2 2 0 0 0 3 8v8a2 2 0 0 0 1 1.73l7 4a2 2 0 0 0 2 0l7-4A2 2 0 0 0 21 16z"/></svg>
            </div>
            <h3>No products yet</h3>
            <p>Start adding products to your catalog.</p>
            <a href="add_product.php" class="co-btn co-btn-primary">Add First Product</a>
          </div>
        <?php else: ?>


<?php if (isset($_SESSION['error_message'])): ?>
  <div style="color:red;font-weight:600;margin-bottom:10px;">
    <?= $_SESSION['error_message']; ?>
  </div>
  <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>
        <table class="co-tbl" id="productsTable">
          <thead>
            <tr>
              <th>#</th>
              <th>Product Name</th>
              <th>Price</th>
              <th>Qty</th>
              <th>Status</th>
              <th>Admin Note</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php $i = 1; while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td style="color:var(--co-text-3);font-size:12px;"><?= $i++ ?></td>
              <td class="strong"><?= htmlspecialchars($row['name']) ?></td>
              <td style="color:var(--co-accent);font-weight:700;">$<?= number_format($row['price'], 2) ?></td>
              <td style="font-weight:600;color:var(--co-text-1);"><?= (int)$row['quantity'] ?></td>
              <td><span class="co-badge co-badge-<?= $row['status'] ?>"><?= ucfirst($row['status']) ?></span></td>
              <td>
                <?php if (!empty($row['note'])): ?>
                  <span class="co-admin-note"><?= htmlspecialchars($row['note']) ?></span>
                <?php else: ?>
                  <span style="color:var(--co-text-3);font-size:12px;">—</span>
                <?php endif; ?>
              </td>
              <td>
                <div class="co-actions">
                  <a href="edit_product.php?id=<?= $row['id'] ?>" class="co-act-btn co-act-edit">
                    <svg viewBox="0 0 24 24"><path d="M11 4H4a2 2 0 0 0-2 2v14a2 2 0 0 0 2 2h14a2 2 0 0 0 2-2v-7"/><path d="M18.5 2.5a2.121 2.121 0 0 1 3 3L12 15l-4 1 1-4 9.5-9.5z"/></svg>
                    Edit
                  </a>
                 <form method="POST" style="display:inline" onsubmit="return confirm('Delete this product permanently?')">
  <input type="hidden" name="product_id" value="<?= $row['id'] ?>">
  <button type="submit" name="action" value="delete" class="co-act-btn co-act-delete">
    <svg viewBox="0 0 24 24"><polyline points="3 6 5 6 21 6"/><path d="M19 6l-1 14a2 2 0 0 1-2 2H8a2 2 0 0 1-2-2L5 6"/><path d="M10 11v6M14 11v6"/><path d="M9 6V4h6v2"/></svg>
    Delete
  </button>
</form>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
        <?php endif; ?>
      </div>
    </div>
  </main>
</div>

<script>
const sidebar = document.getElementById('coSidebar');
const overlay = document.getElementById('coOverlay');
document.getElementById('menuToggle').addEventListener('click', () => {
  sidebar.classList.toggle('open');
  overlay.classList.toggle('open');
});
overlay.addEventListener('click', () => {
  sidebar.classList.remove('open');
  overlay.classList.remove('open');
});

function searchTable() {
  const q = document.getElementById('searchInput').value.toLowerCase();
  document.querySelectorAll('#productsTable tbody tr').forEach(row => {
    row.style.display = row.children[1].innerText.toLowerCase().includes(q) ? '' : 'none';
  });
}
</script>
</body>
</html>