<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php"); exit;
}

// HANDLE ACTION
if (isset($_POST['action'])) {
    $edit_id = intval($_POST['edit_id']);
    $action  = $_POST['action'];
    $note    = $conn->real_escape_string($_POST['note'] ?? '');

    $edit = $conn->query("SELECT * FROM product_edits WHERE id=$edit_id")->fetch_assoc();

    if ($edit) {
        if ($action == 'approved') {
            $stmt = $conn->prepare("
                UPDATE products
                SET name=?, price=?, description=?, quantity=?,
                    shipping_type=?, cbm=?, weight_kg=?, is_dangerous=?
                WHERE id=?
            ");
            $stmt->bind_param(
                "sdsisddii",
                $edit['name'], $edit['price'], $edit['description'],
                $edit['quantity'], $edit['shipping_type'], $edit['cbm'],
                $edit['weight_kg'], $edit['is_dangerous'], $edit['product_id']
            );
            $stmt->execute();

            if (!empty($edit['image_path'])) {
                $conn->query("
                    UPDATE product_images
                    SET image_path='{$edit['image_path']}'
                    WHERE product_id={$edit['product_id']} AND is_main=1
                ");
            }
            $conn->query("UPDATE product_edits SET status='approved', note='$note' WHERE id=$edit_id");
        }

        if ($action == 'rejected') {
            $conn->query("UPDATE product_edits SET status='rejected', note='$note' WHERE id=$edit_id");
        }
    }
    header("Location: product_edits.php"); exit;
}

// FETCH DATA
$result = $conn->query("
SELECT pe.*,
       p.name          AS old_name,
       p.price         AS old_price,
       p.description   AS old_description,
       p.quantity      AS old_quantity,
       p.shipping_type AS old_shipping_type,
       p.cbm           AS old_cbm,
       p.weight_kg     AS old_weight,
       p.is_dangerous  AS old_is_dangerous,
       c.name          AS company_name,
       pi.image_path   AS old_image
    FROM product_edits pe
    JOIN products p      ON pe.product_id = p.id
    JOIN companies c     ON p.company_id  = c.id
    LEFT JOIN product_images pi ON p.id = pi.product_id AND pi.is_main=1
    WHERE pe.status='pending'
    ORDER BY pe.created_at DESC
");

$pending_count = $result->num_rows;
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Product Edits — Sigma SmartTech Admin</title>

  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-product-edits.css">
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
        <span style="color:var(--admin-text-1)">Product Edits</span>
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
        <h1 class="admin-page-title">Product Edits</h1>
        <p class="admin-page-subtitle">
          Review and approve pending edit requests from companies
          <?php if ($pending_count > 0): ?>
            · <strong style="color:var(--admin-accent)"><?= $pending_count ?> pending</strong>
          <?php endif; ?>
        </p>
      </div>
    </div>

    <!-- Cards list -->
    <?php if ($pending_count === 0): ?>
      <div class="edits-empty">
        <div class="edits-empty-icon">✅</div>
        <h3>All caught up!</h3>
        <p>No pending product edits at the moment.</p>
      </div>
    <?php else: ?>
    <div class="edit-cards-list">

      <?php while ($row = $result->fetch_assoc()):
        $cid           = 'c' . $row['id'];
        $edit_time     = $row['created_at'];
        $nameChanged   = $row['old_name']        !== $row['name'];
        $priceChanged  = $row['old_price']       != $row['price'];
        $descChanged   = $row['old_description'] !== $row['description'];
        $qtyChanged    = $row['old_quantity']    != $row['quantity'];
        $cbmChanged    = $row['old_cbm']         != $row['cbm'];
        $weightChanged = $row['old_weight']      != $row['weight_kg'];

        $images_old = $conn->query("SELECT image_path FROM product_images WHERE product_id={$row['product_id']} AND created_at < '$edit_time'");
        $images_new = $conn->query("SELECT image_path FROM product_images WHERE product_id={$row['product_id']} AND created_at >= '$edit_time'");
        $videos_old = $conn->query("SELECT video_path FROM product_videos WHERE product_id={$row['product_id']} AND created_at < '$edit_time'");
        $videos_new = $conn->query("SELECT video_path FROM product_videos WHERE product_id={$row['product_id']} AND created_at >= '$edit_time'");
      ?>
      <div class="edit-card">

        <!-- Card Header (clickable) -->
        <div class="edit-card-head" onclick="toggleEdit('<?= $cid ?>', this)">
          <div class="edit-card-head-left">
            <?php if ($row['old_image']): ?>
              <img src="../assets/images/<?= htmlspecialchars($row['old_image']) ?>" class="edit-product-thumb" alt="">
            <?php else: ?>
              <div class="edit-product-thumb-placeholder">📦</div>
            <?php endif; ?>
            <div>
              <div class="edit-product-name"><?= htmlspecialchars($row['name']) ?></div>
              <div class="edit-product-meta">
                <?= htmlspecialchars($row['company_name']) ?> &nbsp;·&nbsp;
                <?= date('M d, Y', strtotime($edit_time)) ?>
              </div>
            </div>
          </div>
          <button class="edit-toggle-btn" type="button">
            Show Changes <i class="fas fa-chevron-down"></i>
          </button>
        </div>

        <!-- Collapsible Body -->
        <div id="<?= $cid ?>" class="edit-card-body">

          <div class="diff-section">
            <p class="diff-section-title">Field Changes</p>
            <table class="diff-table">

              <!-- Name -->
              <tr>
                <td class="diff-field">Name</td>
                <td>
                  <?php if ($nameChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> <?= htmlspecialchars($row['old_name']) ?></span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> <?= htmlspecialchars($row['name']) ?></span>
                    </div>
                  <?php else: ?>
                    <span class="diff-unchanged"><?= htmlspecialchars($row['name']) ?> (unchanged)</span>
                  <?php endif; ?>
                </td>
              </tr>

              <!-- Price -->
              <tr>
                <td class="diff-field">Price</td>
                <td>
                  <?php if ($priceChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> $<?= $row['old_price'] ?></span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> $<?= $row['price'] ?></span>
                    </div>
                  <?php else: ?>
                    <span class="diff-unchanged">$<?= $row['price'] ?> (unchanged)</span>
                  <?php endif; ?>
                </td>
              </tr>

              <!-- Description -->
              <tr>
                <td class="diff-field">Description</td>
                <td>
                  <?php if ($descChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> <?= htmlspecialchars(substr($row['old_description'], 0, 120)) ?>…</span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> <?= htmlspecialchars(substr($row['description'],     0, 120)) ?>…</span>
                    </div>
                  <?php else: ?>
                    <span class="diff-unchanged">(unchanged)</span>
                  <?php endif; ?>
                </td>
              </tr>

              <!-- Quantity -->
              <tr>
                <td class="diff-field">Quantity</td>
                <td>
                  <?php if ($qtyChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> <?= $row['old_quantity'] ?></span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> <?= $row['quantity'] ?></span>
                    </div>
                  <?php else: ?>
                    <span class="diff-unchanged"><?= $row['quantity'] ?> (unchanged)</span>
                  <?php endif; ?>
                </td>
              </tr>

              <!-- Shipping -->
              <tr>
                <td class="diff-field">Shipping</td>
               <td>
<?php if ($row['old_shipping_type'] !== $row['shipping_type']): ?>
    <div class="diff-values">
        <span class="diff-old">
            <i class="fas fa-minus" style="font-size:9px"></i>
            <?= strtoupper($row['old_shipping_type']) ?>
        </span>
        <span class="diff-new">
            <i class="fas fa-plus" style="font-size:9px"></i>
            <?= strtoupper($row['shipping_type']) ?>
        </span>
    </div>
<?php else: ?>
    <span class="diff-unchanged">
        <?= strtoupper($row['shipping_type']) ?>
    </span>
<?php endif; ?>
</td>
              </tr>

              <?php if ($row['old_shipping_type'] === 'sea' || $row['shipping_type'] === 'sea'): ?>
              <tr>
                <td class="diff-field">CBM</td>
                <td>
                  <?php if ($cbmChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> <?= $row['old_cbm'] ?></span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> <?= $row['cbm'] ?></span>
                    </div>
                  <?php else: ?><?php if ($cbmChanged): ?>
    <div class="diff-values">
        <span class="diff-old">
            <i class="fas fa-minus" style="font-size:9px"></i>
            <?= $row['old_cbm'] ?>
        </span>
        <span class="diff-new">
            <i class="fas fa-plus" style="font-size:9px"></i>
            <?= $row['cbm'] ?>
        </span>
    </div>
<?php else: ?>
    <span class="diff-unchanged"><?= $row['cbm'] ?></span>
<?php endif; ?>
                    
                  <?php endif; ?>
                </td>
              </tr>
              <?php endif; ?>

              <?php if ($row['old_shipping_type'] === 'air' || $row['shipping_type'] === 'air'): ?>
              <tr>
                <td class="diff-field">Weight (KG)</td>
                <td>
                  <?php if ($weightChanged): ?>
                    <div class="diff-values">
                      <span class="diff-old"><i class="fas fa-minus" style="font-size:9px"></i> <?= $row['old_weight'] ?></span>
                      <span class="diff-new"><i class="fas fa-plus"  style="font-size:9px"></i> <?= $row['weight_kg'] ?></span>
                    </div>
                  <?php else: ?>
                    <?php if ($weightChanged): ?>
    <div class="diff-values">
        <span class="diff-old">
            <i class="fas fa-minus" style="font-size:9px"></i>
            <?= $row['old_weight'] ?>
        </span>
        <span class="diff-new">
            <i class="fas fa-plus" style="font-size:9px"></i>
            <?= $row['weight_kg'] ?>
        </span>
    </div>
<?php else: ?>
    <span class="diff-unchanged"><?= $row['weight_kg'] ?></span>
<?php endif; ?>
                  <?php endif; ?>
                </td>
              </tr>
              <?php endif; ?>



<tr>
    <td class="diff-field">Dangerous Goods</td>
    <td>
        <?php if ($row['is_dangerous'] != $row['old_is_dangerous']): ?>
            <div class="diff-values">
                <span class="diff-old">
                    <i class="fas fa-minus" style="font-size:9px"></i>
                    <?= $row['old_is_dangerous'] ? 'YES' : 'NO' ?>
                </span>
                <span class="diff-new">
                    <i class="fas fa-plus" style="font-size:9px"></i>
                    <?= $row['is_dangerous'] ? 'YES' : 'NO' ?>
                </span>
            </div>
        <?php else: ?>
            <span class="diff-unchanged">
                <?= $row['is_dangerous'] ? 'YES' : 'NO' ?>
            </span>
        <?php endif; ?>
    </td>
</tr>



              <!-- Media -->
              <tr>
                <td class="diff-field">Images</td>
                <td>
                  <div class="media-compare">
                    <?php while ($img = $images_old->fetch_assoc()): ?>
                      <div class="media-item">
                        <span class="media-badge old">OLD</span>
                        <img src="../assets/images/<?= htmlspecialchars($img['image_path']) ?>"
                             onclick="openMedia(this.src, 'img')" alt="">
                      </div>
                    <?php endwhile; ?>
                    <?php while ($img = $images_new->fetch_assoc()): ?>
                      <div class="media-item">
                        <span class="media-badge new">NEW</span>
                        <img src="../assets/images/<?= htmlspecialchars($img['image_path']) ?>"
                             onclick="openMedia(this.src, 'img')" alt="">
                      </div>
                    <?php endwhile; ?>
                  </div>
                </td>
              </tr>

              <tr>
                <td class="diff-field">Videos</td>
                <td>
                  <div class="media-compare">
                    <?php while ($vid = $videos_old->fetch_assoc()): ?>
                      <div class="media-item">
                        <span class="media-badge old">OLD</span>
                        <video onclick="openMedia('../assets/videos/<?= htmlspecialchars($vid['video_path']) ?>', 'video')">
                          <source src="../assets/videos/<?= htmlspecialchars($vid['video_path']) ?>">
                        </video>
                      </div>
                    <?php endwhile; ?>
                    <?php while ($vid = $videos_new->fetch_assoc()): ?>
                      <div class="media-item">
                        <span class="media-badge new">NEW</span>
                        <video onclick="openMedia('../assets/videos/<?= htmlspecialchars($vid['video_path']) ?>', 'video')">
                          <source src="../assets/videos/<?= htmlspecialchars($vid['video_path']) ?>">
                        </video>
                      </div>
                    <?php endwhile; ?>
                  </div>
                </td>
              </tr>

            </table>
          </div><!-- /diff-section -->

          <!-- Action Section -->
          <div class="edit-action-section">
            <p class="edit-action-title">Decision</p>
            <form class="edit-action-form" method="POST">
              <input type="hidden" name="edit_id" value="<?= $row['id'] ?>">
              <div class="edit-note-wrap">
                <label class="edit-note-label">Admin Note (optional)</label>
                <input type="text" name="note" class="edit-note-input" placeholder="Add a comment for the company…">
              </div>
              <div class="edit-action-btns">
                <button type="submit" name="action" value="approved" class="btn-approve-edit">
                  <i class="fas fa-check"></i> Approve
                </button>
                <button type="submit" name="action" value="rejected" class="btn-reject-edit">
                  <i class="fas fa-times"></i> Reject
                </button>
              </div>
            </form>
          </div>

        </div><!-- /edit-card-body -->
      </div><!-- /edit-card -->
      <?php endwhile; ?>

    </div><!-- /edit-cards-list -->
    <?php endif; ?>

  </main>
</div>

<!-- Media Modal -->
<div class="media-modal" id="mediaModal">
  <button class="media-modal-close" onclick="closeMedia()">&times;</button>
  <img id="modalImg" style="display:none;" alt="">
  <video id="modalVideo" controls style="display:none;"></video>
</div>

<script>
function toggleEdit(id, headEl) {
  const body = document.getElementById(id);
  const btn  = headEl.querySelector('.edit-toggle-btn');
  body.classList.toggle('show');
  btn.classList.toggle('open');
  btn.innerHTML = body.classList.contains('show')
    ? 'Hide Changes <i class="fas fa-chevron-up"></i>'
    : 'Show Changes <i class="fas fa-chevron-down"></i>';
}

function openMedia(src, type) {
  const modal = document.getElementById('mediaModal');
  const img   = document.getElementById('modalImg');
  const vid   = document.getElementById('modalVideo');
  modal.classList.add('open');
  if (type === 'img') {
    img.style.display = 'block'; vid.style.display = 'none';
    img.src = src;
  } else {
    vid.style.display = 'block'; img.style.display = 'none';
    vid.src = src;
  }
}

function closeMedia() {
  const modal = document.getElementById('mediaModal');
  const vid   = document.getElementById('modalVideo');
  modal.classList.remove('open');
  vid.pause(); vid.src = '';
}

window.addEventListener('click', function(e) {
  if (e.target.id === 'mediaModal') closeMedia();
});
</script>

</body>
</html>