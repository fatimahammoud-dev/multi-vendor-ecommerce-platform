<?php

include('../config/db.php');
session_start();
if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php");
    exit;
}

/* ══ Backend ══ */
if (isset($_POST['action'])) {

    $act        = $_POST['action'];
    $company_id = intval($_POST['company_id']);

    // approve
    if ($act === 'approve') {

        $stmt = $conn->prepare("
            UPDATE companies 
            SET status = 1 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();
    }

    // reject
    elseif ($act === 'reject') {

        $stmt = $conn->prepare("
            UPDATE companies 
            SET status = 0 
            WHERE id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();
    }

    // delete
    elseif ($act === 'delete') {

        // check orders
        $check = $conn->prepare("
            SELECT order_items.id
            FROM order_items
            INNER JOIN products 
            ON order_items.product_id = products.id
            WHERE products.company_id = ?
            LIMIT 1
        ");

        $check->bind_param("i", $company_id);
        $check->execute();
        $resultCheck = $check->get_result();

        if ($resultCheck->num_rows > 0) {

            $_SESSION['error_message'] =
            "Cannot delete this company because its products exist in customer orders.";

            header("Location: companies.php");
            exit;
        }

        // cart_items delete (SAFE version)
        $stmt = $conn->prepare("
            DELETE ci 
            FROM cart_items ci
            JOIN products p ON ci.product_id = p.id
            WHERE p.company_id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();

        // images delete
        $stmt = $conn->prepare("
            DELETE pi 
            FROM product_images pi
            JOIN products p ON pi.product_id = p.id
            WHERE p.company_id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();

        // videos delete
        $stmt = $conn->prepare("
            DELETE pv 
            FROM product_videos pv
            JOIN products p ON pv.product_id = p.id
            WHERE p.company_id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();

        // products delete
        $stmt = $conn->prepare("
            DELETE FROM products WHERE company_id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();

        // company delete
        $stmt = $conn->prepare("
            DELETE FROM companies WHERE id = ?
        ");
        $stmt->bind_param("i", $company_id);
        $stmt->execute();

        $_SESSION['success_message'] =
        "Company deleted successfully!";

        header("Location: companies.php");
        exit;
    }
}
    
$result = $conn->query("
  SELECT c.id, c.name, c.phone, c.document_path, c.status, c.created_at,
         u.email
  FROM companies c
  JOIN users u ON c.user_id = u.id
  ORDER BY c.created_at DESC
");
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Companies — Admin</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-companies.css">
</head>
<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>

<div class="admin-main">

  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span><span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Companies</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <a href="dashboard.php" class="admin-btn admin-btn-ghost admin-btn-sm">← Dashboard</a>
    </div>
  </header>

  <main class="admin-content">

    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Companies</h1>
        <p class="admin-page-subtitle">Manage registered sellers and their approval status</p>
      </div>
    </div>
    
    <?php if (isset($_SESSION['error_message'])): ?>
  <div class="admin-alert admin-alert-error">
    <?= $_SESSION['error_message'] ?>
  </div>
  <?php unset($_SESSION['error_message']); ?>
<?php endif; ?>


    <div class="admin-card">
      <div class="admin-card-head">
        <h2 class="admin-card-title">All Registered Companies</h2>
      </div>
      <div class="admin-table-wrap">
        <table class="admin-table">
          <thead>
            <tr>
              <th>Company</th>
              <th>Email</th>
              <th>Phone</th>
              <th>Document</th>
              <th>Status</th>
              <th>Registered</th>
              <th>Actions</th>
            </tr>
          </thead>
          <tbody>
          <?php while ($row = $result->fetch_assoc()): ?>
            <tr>
              <td><span class="co-name"><?= htmlspecialchars($row['name']) ?></span></td>
              <td><span class="co-email" title="<?= htmlspecialchars($row['email']) ?>"><?= htmlspecialchars($row['email']) ?></span></td>
              <td style="font-size:13px;color:var(--admin-text-2)"><?= htmlspecialchars($row['phone'] ?? '—') ?></td>
              <td>
                <?php if (!empty($row['document_path'])): ?>
                  <a href="../uploads/docs/<?= htmlspecialchars($row['document_path']) ?>"
                     target="_blank" class="co-doc-link">📄 View</a>
                <?php else: ?>
                  <span style="color:var(--admin-text-3);font-size:13px">—</span>
                <?php endif; ?>
              </td>
              <td>
                <?php
                  if ($row['status'] == 2)     { $cls = 'badge-pending';  $label = 'Pending'; }
                  elseif ($row['status'] == 1) { $cls = 'badge-approved'; $label = 'Approved'; }
                  else                          { $cls = 'badge-rejected'; $label = 'Rejected'; }
                ?>
                
                <span class="admin-badge <?= $cls ?>"><?= $label ?></span>
              </td>
              <td><span class="co-date"><?= date('M d, Y', strtotime($row['created_at'])) ?></span></td>
              <td>
                <div class="co-action-row">
                  <form method="POST" style="display:contents">
                    <input type="hidden" name="company_id" value="<?= $row['id'] ?>">
                    <button type="submit" name="action" value="approve" class="co-approve-btn">Approve</button>
                  </form>
                  <form method="POST" style="display:contents">
                    <input type="hidden" name="company_id" value="<?= $row['id'] ?>">
                    <button type="submit" name="action" value="reject" class="co-reject-btn">Reject</button>
                  </form>
                  <form method="POST" style="display:contents"
                        onsubmit="return confirm('Delete this company and all its products?')">
                    <input type="hidden" name="company_id" value="<?= $row['id'] ?>">
                    <button type="submit" name="action" value="delete" class="co-delete-btn">Delete</button>
                  </form>
                </div>
              </td>
            </tr>
          <?php endwhile; ?>
          </tbody>
        </table>
      </div>
    </div>

  </main>
</div>

</body>
</html>