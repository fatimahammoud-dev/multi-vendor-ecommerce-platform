<?php
// Path: company/edit_product.php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

$user_id    = $_SESSION['user_id'];
$product_id = intval($_GET['id'] ?? 0);

// 1. Fetch Product details (Current approved version)
$stmt = $conn->prepare("
    SELECT p.*
    FROM products p
    JOIN companies c ON p.company_id = c.id
    WHERE p.id = ? AND c.user_id = ?
");
$stmt->bind_param("ii", $product_id, $user_id);
$stmt->execute();
$product = $stmt->get_result()->fetch_assoc();

if (!$product) { echo "Product not found."; exit; }

// 2. Fetch Company details separately to ensure country_code is correct
$company_stmt = $conn->prepare("
    SELECT name, country_code 
    FROM companies 
    WHERE id = ?
");
$company_stmt->bind_param("i", $product['company_id']);
$company_stmt->execute();
$company = $company_stmt->get_result()->fetch_assoc();

$is_lebanese = (strtoupper(trim($company['country_code'] ?? '')) === 'LB');

// 3. Check for Pending Edits
$pending_stmt = $conn->prepare("SELECT * FROM product_edits WHERE product_id = ? AND status = 'pending' ORDER BY id DESC LIMIT 1");
$pending_stmt->bind_param("i", $product_id);
$pending_stmt->execute();
$pending_edit = $pending_stmt->get_result()->fetch_assoc();
$has_pending = ($pending_edit !== null);

// Use pending data for display if it exists, so the user sees their changes
$display_data = $has_pending ? $pending_edit : $product;

// 4. Handle POST Request
if (isset($_POST['update_product']) && !$has_pending) {

    $name          = $_POST['name'];
    $price         = $_POST['price'];
    $description   = $_POST['description'];
    $quantity      = $_POST['quantity'];
    $shipping_type = $_POST['shipping_type'] ?? $product['shipping_type'];

    // --- Backend Protection: Shipping Logic ---
    $cbm = null;
    $weight_kg = null;
    $is_dangerous = 0;

    if ($is_lebanese) {
        // Critical Rule: Ignore all shipping inputs for LB
        $shipping_type = 'none';
    } else {
if ($shipping_type === 'sea') {
    $cbm = isset($_POST['cbm']) && $_POST['cbm'] !== '' ? (float)$_POST['cbm'] : null;
    $weight_kg = null;
    $is_dangerous = 0;
} elseif ($shipping_type === 'air') {
    $weight_kg = isset($_POST['weight_kg']) && $_POST['weight_kg'] !== '' ? (float)$_POST['weight_kg'] : null;
    $cbm = null;
    $is_dangerous = isset($_POST['is_dangerous']) ? 1 : 0;
}
    }

    // --- Image Management: Handling New Uploads & Reordering ---
    $image_order = isset($_POST['image_order']) ? explode(',', $_POST['image_order']) : [];
    $new_image_paths = [];
    if (!empty($_FILES['new_images']['name'][0])) {
        foreach ($_FILES['new_images']['tmp_name'] as $i => $tmp) {
            $original_name = $_FILES['new_images']['name'][$i];
            $file_name = time().'_'.$i.'_'.preg_replace("/[^a-zA-Z0-9.]/", "_", $original_name);
            if (move_uploaded_file($tmp, "../assets/images/$file_name")) {
                $conn->query("INSERT INTO product_images (product_id, image_path, is_main) VALUES ($product_id, '$file_name', 0)");
                $new_id = $conn->insert_id;
                $new_image_paths[$original_name] = ['id' => $new_id, 'path' => $file_name];
            }
        }
    }

    $final_order_ids = [];
    foreach ($image_order as $item) {
        if (is_numeric($item)) {
            $final_order_ids[] = intval($item);
        } elseif (isset($new_image_paths[$item])) {
            $final_order_ids[] = $new_image_paths[$item]['id'];
        }
    }

    $conn->query("UPDATE product_images SET is_main = 0 WHERE product_id = $product_id");
    $main_image_path = '';
    if (!empty($final_order_ids)) {
        $first_id = $final_order_ids[0];
        $conn->query("UPDATE product_images SET is_main = 1 WHERE id = $first_id");
        $res = $conn->query("SELECT image_path FROM product_images WHERE id = $first_id");
        if ($row = $res->fetch_assoc()) { $main_image_path = $row['image_path']; }
    } else {
        $res = $conn->query("SELECT image_path FROM product_images WHERE product_id = $product_id ORDER BY is_main DESC LIMIT 1");
        $main_image_path = ($row = $res->fetch_assoc()) ? $row['image_path'] : '';
    }

    if (!empty($_FILES['new_videos']['name'][0])) {
        foreach ($_FILES['new_videos']['tmp_name'] as $i => $tmp) {
            $file_name = time().'_'.$_FILES['new_videos']['name'][$i];
            if (move_uploaded_file($tmp, "../assets/videos/$file_name")) {
                $conn->query("INSERT INTO product_videos (product_id,video_path) VALUES ($product_id,'$file_name')");
            }
        }
    }

    $stmt = $conn->prepare("INSERT INTO product_edits (product_id, name, price, description, quantity, image_path, shipping_type, cbm, weight_kg, is_dangerous) VALUES (?,?,?,?,?,?,?,?,?,?)");
    $stmt->bind_param("isdsissddi", $product_id, $name, $price, $description, $quantity, $main_image_path, $shipping_type, $cbm, $weight_kg, $is_dangerous);
    $stmt->execute();

    header("Location: edit_product.php?id=$product_id&success=1");
    exit;
}

if (isset($_POST['delete_id'])) {
    $del_id = intval($_POST['delete_id']);
    $type = $_POST['type'];
    if ($type === 'image') {
        $conn->query("DELETE FROM product_images WHERE id = $del_id AND product_id = $product_id");
    } else {
        $conn->query("DELETE FROM product_videos WHERE id = $del_id AND product_id = $product_id");
    }
    exit;
}

$active_page = 'my_products';
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Edit Product â Sigma SmartTech</title>
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/company/rd-company-pages.css">
  <script src="https://cdn.jsdelivr.net/npm/sortablejs@1.15.0/Sortable.min.js"></script>
  <style>
    .co-media-item { cursor: grab; position: relative; border: 2px solid transparent; transition: all 0.2s; }
    .co-media-item:active { cursor: grabbing; }
    .co-media-item.is-main { border-color: #3b82f6; }
    .co-media-item.is-main::after { 
        content: 'Main'; position: absolute; top: 4px; left: 4px; background: #3b82f6; 
        color: white; font-size: 10px; padding: 2px 6px; border-radius: 4px; font-weight: bold;
    }
    .sortable-ghost { opacity: 0.4; background: #e2e8f0; }
    .comparison-badge { font-size: 11px; padding: 2px 6px; border-radius: 4px; background: #fef3c7; color: #92400e; margin-left: 8px; font-weight: 500; }
    .old-value-hint { display: block; font-size: 11px; color: #6b7280; margin-top: 4px; }
    .pending-banner { background: #fffbeb; border: 1px solid #fef3c7; padding: 12px; border-radius: 8px; margin-bottom: 20px; display: flex; align-items: flex-start; gap: 12px; }
    .pending-banner-icon { color: #d97706; flex-shrink: 0; }
    .pending-banner-text h4 { margin: 0 0 4px 0; color: #92400e; font-size: 14px; }
    .pending-banner-text p { margin: 0; color: #b45309; font-size: 13px; }
  </style>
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
        <div class="co-topbar-title">Edit Product</div>
        <div class="co-breadcrumb"><span>Products</span> / Edit</div>
      </div>
    </div>
    <div class="co-topbar-right">
      <a href="my_products.php" class="co-topbar-btn" title="Back">
        <svg viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      </a>
    </div>
  </header>

  <main class="co-content">
    <div class="co-page-header">
      <div>
        <div class="co-page-title">Update Product</div>
        <div class="co-page-sub">Edit details below and submit for admin approval.</div>
      </div>
    </div>

    <?php if (isset($_GET['success'])): ?>
      <div class="co-alert-success" style="max-width:820px;margin-bottom:20px;">
        <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0;">
          <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
        </svg>
        Edit request submitted successfully . 
      </div>
    <?php endif; ?>

    <?php if ($has_pending): ?>
      <div class="pending-banner" style="max-width:820px;">
        <div class="pending-banner-icon">
          <svg viewBox="0 0 24 24" width="20" height="20" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><circle cx="12" cy="12" r="10"></circle><line x1="12" y1="8" x2="12" y2="12"></line><line x1="12" y1="16" x2="12.01" y2="16"></line></svg>
        </div>
        <div class="pending-banner-text">
          <h4>Pending Approval</h4>
          <p>You have a pending edit request. Below are the <b>new values</b> you submitted. You cannot edit again until the admin reviews this request <b>during 24 hours</b>.</p>
        </div>
      </div>
    <?php endif; ?>

    <div class="co-form-wrap">
      <div class="co-form-card">
        <div class="co-form-card-head">
          <h1>Product Details</h1>
          <p>Changes will be reviewed by admin before going live.</p>
        </div>
        <div class="co-form-card-body">
          <form method="POST" enctype="multipart/form-data" id="editProductForm">
            <input type="hidden" name="image_order" id="imageOrderInput">

            <div class="co-form-section">Basic Information</div>
            <div class="co-form-grid">
              <div class="co-form-col full">
                <label>Product Name <?php if($has_pending && $pending_edit['name'] !== $product['name']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                <input type="text" name="name" value="<?= htmlspecialchars($display_data['name']) ?>" required <?= $has_pending ? 'disabled' : '' ?>>
                <?php if($has_pending && $pending_edit['name'] !== $product['name']): ?>
                  <span class="old-value-hint">Old: <?= htmlspecialchars($product['name']) ?></span>
                <?php endif; ?>
              </div>
              <div class="co-form-col">
                <label>Price (USD) <?php if($has_pending && (float)$pending_edit['price'] !== (float)$product['price']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                <input type="number" step="0.01" name="price" value="<?= $display_data['price'] ?>" required <?= $has_pending ? 'disabled' : '' ?>>
                <?php if($has_pending && (float)$pending_edit['price'] !== (float)$product['price']): ?>
                  <span class="old-value-hint">Old: $<?= number_format($product['price'], 2) ?></span>
                <?php endif; ?>
              </div>
              <div class="co-form-col">
                <label>Quantity <?php if($has_pending && (int)$pending_edit['quantity'] !== (int)$product['quantity']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                <input type="number" name="quantity" value="<?= $display_data['quantity'] ?>" required <?= $has_pending ? 'disabled' : '' ?>>
                <?php if($has_pending && (int)$pending_edit['quantity'] !== (int)$product['quantity']): ?>
                  <span class="old-value-hint">Old: <?= $product['quantity'] ?></span>
                <?php endif; ?>
              </div>
              <div class="co-form-col full">
                <label>Description <?php if($has_pending && $pending_edit['description'] !== $product['description']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                <textarea name="description" required <?= $has_pending ? 'disabled' : '' ?>><?= htmlspecialchars($display_data['description']) ?></textarea>
              </div>
            </div>

            <!-- Shipping Section -->
            <?php if (!$is_lebanese): ?>
              <div class="co-form-section">Shipping Settings</div>
              <div class="co-form-grid">
                <div class="co-form-col full">
                  <label>Shipping Type <?php if($has_pending && $pending_edit['shipping_type'] !== $product['shipping_type']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                  <select name="shipping_type" id="shipping_type" onchange="toggleEditShipping()" <?= $has_pending ? 'disabled' : '' ?>>
                    <option value="air" <?= $display_data['shipping_type']==='air'?'selected':'' ?>>Air Freight</option>
                    <option value="sea" <?= $display_data['shipping_type']==='sea'?'selected':'' ?>>Sea Freight</option>
                  </select>
                  <?php if($has_pending && $pending_edit['shipping_type'] !== $product['shipping_type']): ?>
                    <span class="old-value-hint">Old: <?= ucfirst($product['shipping_type']) ?> Freight</span>
                  <?php endif; ?>
                </div>

                <!-- AIR -->
                <div class="co-form-col" id="weight_box" style="<?= $display_data['shipping_type']==='air'?'':'display:none;' ?>">
                  <label>Weight (KG) <?php if($has_pending && (float)$pending_edit['weight_kg'] !== (float)$product['weight_kg']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                  <input type="number" step="0.1" name="weight_kg" id="weight_kg" value="<?= (float)$display_data['weight_kg'] ?>" <?= $has_pending ? 'disabled' : '' ?>>
                  <?php if($has_pending && (float)$pending_edit['weight_kg'] !== (float)$product['weight_kg']): ?>
                    <span class="old-value-hint">Old: <?= (float)$product['weight_kg'] ?> KG</span>
                  <?php endif; ?>
                </div>

                <!-- SEA -->
                <div class="co-form-col" id="cbm_box" style="<?= $display_data['shipping_type']==='sea'?'':'display:none;' ?>">
                  <label>CBM <?php if($has_pending && (float)$pending_edit['cbm'] !== (float)$product['cbm']) echo '<span class="comparison-badge">Changed</span>'; ?></label>
                  <input type="number" step="0.01" name="cbm" id="cbm" value="<?= (float)$display_data['cbm'] ?>" <?= $has_pending ? 'disabled' : '' ?>>
                  <?php if($has_pending && (float)$pending_edit['cbm'] !== (float)$product['cbm']): ?>
                    <span class="old-value-hint">Old: <?= (float)$product['cbm'] ?></span>
                  <?php endif; ?>
                </div>

                <!-- DANGEROUS (ONLY AIR) -->
                <div class="co-form-col" id="danger_box" style="<?= $display_data['shipping_type']==='air'?'':'display:none;' ?>">
                  <label style="display:flex;align-items:center;gap:8px;">
                    <input type="checkbox" name="is_dangerous" value="1" <?= $display_data['is_dangerous'] ? 'checked' : '' ?> <?= $has_pending ? 'disabled' : '' ?>>
                    Dangerous Goods (Air Only)
                    <?php if($has_pending && $pending_edit['is_dangerous'] != $product['is_dangerous']) echo '<span class="comparison-badge">Changed</span>'; ?>
                  </label>
                </div>
              </div>
            <?php endif; ?>

            <div class="co-form-section">Product Media</div>
            <?php if (!$has_pending): ?>
              <p style="font-size: 12px; color: var(--co-text-3); margin-bottom: 8px;">Drag and drop to reorder. The first image will be the <b>Main Image</b>.</p>
            <?php endif; ?>

            <div id="mediaGrid" style="display:flex;flex-wrap:wrap;gap:10px;margin-bottom:16px;">
              <?php
              $images = $conn->query("SELECT id, image_path, is_main FROM product_images WHERE product_id=$product_id ORDER BY is_main DESC, id ASC");
              while ($img = $images->fetch_assoc()): ?>
                <div class="co-media-item <?= $img['is_main'] ? 'is-main' : '' ?>" id="img-<?= $img['id'] ?>" data-id="<?= $img['id'] ?>">
                  <img src="../assets/images/<?= $img['image_path'] ?>" alt="">
                  <?php if (!$has_pending): ?>
                    <button type="button" class="co-media-remove" onclick="deleteMedia(<?= $img['id'] ?>,'image')">Ã</button>
                  <?php endif; ?>
                </div>
              <?php endwhile; ?>

              <?php
              $videos = $conn->query("SELECT id, video_path FROM product_videos WHERE product_id=$product_id");
              while ($vid = $videos->fetch_assoc()): ?>
                <div class="co-media-item no-sort" id="vid-<?= $vid['id'] ?>">
                  <video src="../assets/videos/<?= $vid['video_path'] ?>"></video>
                  <div class="co-media-label"><?= htmlspecialchars(basename($vid['video_path'])) ?></div>
                  <?php if (!$has_pending): ?>
                    <button type="button" class="co-media-remove" onclick="deleteMedia(<?= $vid['id'] ?>,'video')">Ã</button>
                  <?php endif; ?>
                </div>
              <?php endwhile; ?>
            </div>
        
            <?php if (!$has_pending): ?>
              <div class="co-file-drop" onclick="document.getElementById('newImgs').click()">
                <div class="co-file-drop-icon">
                  <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
                </div>
                <div class="co-file-drop-title">Upload New Images</div>
                <div class="co-file-drop-hint">JPG, PNG, WebP</div>
              </div>
              <input type="file" id="newImgs" name="new_images[]" multiple accept="image/*" style="display:none" onchange="previewFiles(this,'image')">
              <div class="co-file-names" id="img-info"></div>

              <div style="margin-top:14px;">
                <div class="co-file-drop" onclick="document.getElementById('newVids').click()">
                  <div class="co-file-drop-icon">
                    <svg viewBox="0 0 24 24"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                  </div>
                  <div class="co-file-drop-title">Upload New Videos <span style="color:var(--co-text-3);font-weight:400;">(Optional)</span></div>
                  <div class="co-file-drop-hint">MP4, WebM</div>
                </div>
                <input type="file" id="newVids" name="new_videos[]" multiple accept="video/*" style="display:none" onchange="previewFiles(this,'video')">
                <div class="co-file-names" id="vid-info"></div>
              </div>
            <?php endif; ?>

            <div class="co-form-actions">
              <a href="my_products.php" class="co-btn co-btn-ghost">Back to Products</a>
              <?php if (!$has_pending): ?>
                <button type="submit" name="update_product" class="co-btn-submit">
                  Save Changes
                  <svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
                </button>
              <?php endif; ?>
            </div>

          </form>
        </div>
      </div>
    </div>
  </main>
</div>

<script>
const sidebar = document.getElementById('coSidebar');
const overlay = document.getElementById('coOverlay');
if(document.getElementById('menuToggle')) {
    document.getElementById('menuToggle').addEventListener('click', () => {
      sidebar.classList.toggle('open');
      overlay.classList.toggle('open');
    });
}
if(overlay) {
    overlay.addEventListener('click', () => {
      sidebar.classList.remove('open');
      overlay.classList.remove('open');
    });
}

const grid = document.getElementById('mediaGrid');
<?php if (!$has_pending): ?>
const sortable = new Sortable(grid, {
    animation: 150,
    ghostClass: 'sortable-ghost',
    filter: '.no-sort',
    onEnd: function() { updateImageOrder(); }
});
<?php endif; ?>

function updateImageOrder() {
    const items = grid.querySelectorAll('.co-media-item[data-id], .co-media-item[data-new-name]');
    const order = [];
    items.forEach((item, index) => {
        if (index === 0) { item.classList.add('is-main'); } 
        else { item.classList.remove('is-main'); }
        if (item.dataset.id) { order.push(item.dataset.id); } 
        else if (item.dataset.newName) { order.push(item.dataset.newName); }
    });
    const orderInput = document.getElementById('imageOrderInput');
    if (orderInput) orderInput.value = order.join(',');
}

function previewFiles(input, type) {
  const infoId = type === 'image' ? 'img-info' : 'vid-info';
  document.getElementById(infoId).innerText = [...input.files].map(f => f.name).join(', ');
  [...input.files].forEach(file => {
    const div = document.createElement('div');
    div.className = 'co-media-item';
    if (type === 'image') {
      div.setAttribute('data-new-name', file.name);
      const reader = new FileReader();
      reader.onload = e => { 
        div.innerHTML = `<img src="${e.target.result}"><button type="button" class="co-media-remove" onclick="this.parentElement.remove(); updateImageOrder();">Ã</button>`; 
        grid.appendChild(div);
        updateImageOrder();
      };
      reader.readAsDataURL(file);
    } else {
      div.classList.add('no-sort');
      const url = URL.createObjectURL(file);
      div.innerHTML = `<video src="${url}" muted></video><div class="co-media-label">${file.name}</div><button type="button" class="co-media-remove" onclick="this.parentElement.remove();">Ã</button>`;
      grid.appendChild(div);
    }
  });
}

function deleteMedia(id, type) {
  if(!confirm('Are you sure you want to delete this?')) return;
  const formData = new FormData();
  formData.append('delete_id', id);
  formData.append('type', type);
  fetch(window.location.href, { method: "POST", body: formData }).then(() => {
    const el = document.getElementById((type === 'image' ? 'img-' : 'vid-') + id);
    if (el) { el.remove(); if (type === 'image') updateImageOrder(); }
  });
}

<?php if (!$has_pending): ?>
updateImageOrder();
document.getElementById('editProductForm').addEventListener('submit', function() { updateImageOrder(); });
<?php endif; ?>

function toggleEditShipping() {
    const type = document.getElementById('shipping_type').value;

    const weightBox = document.getElementById('weight_box');
    const cbmBox = document.getElementById('cbm_box');
    const dangerBox = document.getElementById('danger_box');

    const weight = document.getElementById('weight_kg');
    const cbm = document.getElementById('cbm');
    const danger = document.querySelector('input[name="is_dangerous"]');

    if (type === 'air') {
        if(weightBox) weightBox.style.display = '';
        if(cbmBox) cbmBox.style.display = 'none';
        if(dangerBox) dangerBox.style.display = '';
        // Only clear if not in pending view
        <?php if (!$has_pending): ?>
        if(cbm) cbm.value = 0;
        <?php endif; ?>
    } 
    else {
        if(weightBox) weightBox.style.display = 'none';
        if(cbmBox) cbmBox.style.display = '';
        if(dangerBox) dangerBox.style.display = 'none';
        // Only clear if not in pending view
        <?php if (!$has_pending): ?>
        if(weight) weight.value = 0;
        if (danger) danger.checked = false;
        <?php endif; ?>
    }
}
</script>
</body>
</html>