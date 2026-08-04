<?php
// Path: company/add_product.php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 2) {
    header("Location: ../auth/login.php");
    exit;
}

$success = '';
$errors  = [];

$user_id = $_SESSION['user_id'];

/* =========================================
   GET COMPANY COUNTRY (ONCE ONLY)
========================================= */


$company_country = $conn->query("
    SELECT UPPER(u.country_code) AS country
    FROM users u
    JOIN companies c ON c.user_id = u.id
    WHERE c.user_id = $user_id
")->fetch_assoc()['country'] ?? '';

$isLebanonCompany = ($company_country === 'LB');
/* =========================================
   CATEGORIES
========================================= */
$categories = $conn->query("SELECT * FROM categories ORDER BY name");


/* =========================================
   ADD PRODUCT
========================================= */
if (isset($_POST['add_product'])) {

    // ================= BASIC INFO =================
    $category_id = intval($_POST['category_id']);
    $name        = trim($_POST['name']);
    $description = trim($_POST['description']);
    $price       = floatval($_POST['price']);
    $quantity    = intval($_POST['quantity']);

   $is_dangerous = 0;

if (!$isLebanonCompany) {
    $is_dangerous = isset($_POST['is_dangerous']) ? intval($_POST['is_dangerous']) : 0;
}
    $danger_type  = trim($_POST['danger_type'] ?? '');

    // ================= SHIPPING DEFAULTS =================
    $shipping_type = $isLebanonCompany ? 'none' : ($_POST['shipping_type'] ?? 'air');
    $weight_kg = 0;
    $cbm = 0;

    // ================= SHIPPING INPUT =================
 if (!$isLebanonCompany) {

    $shipping_type = $_POST['shipping_type'] ?? 'air';

    if ($shipping_type === 'air') {
        $weight_kg = (float)($_POST['weight_kg'] ?? 0);

        if ($weight_kg <= 0) {
            $errors[] = "Weight is required for Air shipping.";
        }

    } else {
        $cbm = (float)($_POST['cbm'] ?? 0);

        if ($cbm <= 0) {
            $errors[] = "CBM is required for Sea shipping.";
        }
    }
}

    // ================= VALIDATION =================
    if (empty($name)) $errors[] = "Product name is required.";
    if ($price <= 0)  $errors[] = "Price must be greater than 0.";
    if ($quantity < 0) $errors[] = "Quantity cannot be negative.";

    /* =========================================
       SHIPPING RULE CHECK (ONLY IF NOT LEBANON)
    ========================================= */
    if (!$isLebanonCompany && $shipping_type === 'air') {

        $rule = $conn->prepare("
            SELECT id
            FROM shipping_rules
            WHERE country_code = ?
              AND is_dangerous = ?
              AND ? BETWEEN min_weight AND max_weight
            LIMIT 1
        ");

        $rule->bind_param("sid", $company_country, $is_dangerous, $weight_kg);
        $rule->execute();

        if ($rule->get_result()->num_rows === 0) {
            $errors[] = "No shipping rule found for this product (weight range / danger mismatch).";
        }
    }

    /* =========================================
       INSERT PRODUCT
    ========================================= */
    if (empty($errors)) {

        $company_row = $conn->query("
            SELECT id FROM companies 
            WHERE user_id = $user_id
        ")->fetch_assoc();

        if (!$company_row) {
            $errors[] = "Company not found.";
        } else {

            $company_id = $company_row['id'];
            $status = 'pending';

            $stmt = $conn->prepare("
                INSERT INTO products
                (company_id, category_id, name, description, price,
                 shipping_type, weight_kg, cbm,
                 is_dangerous, danger_type, quantity, status)
                VALUES (?,?,?,?,?,?,?,?,?,?,?,?)
            ");

            $stmt->bind_param(
                "iissdsddisis",
                $company_id,
                $category_id,
                $name,
                $description,
                $price,
                $shipping_type,
                $weight_kg,
                $cbm,
                $is_dangerous,
                $danger_type,
                $quantity,
                $status
            );

            $stmt->execute();
            $product_id = $conn->insert_id;

            /* =========================================
               IMAGES
            ========================================= */
            if (!empty($_FILES['images']['name'][0])) {

                $files = $_FILES['images'];

                for ($i = 0; $i < count($files['name']); $i++) {

                    $fname = time().'_'.preg_replace("/\s+/", "_", basename($files['name'][$i]));
                    $dest  = "../assets/images/".$fname;

                    if (!is_dir('../assets/images')) {
                        mkdir('../assets/images', 0777, true);
                    }

                    if (move_uploaded_file($files['tmp_name'][$i], $dest)) {

                        $is_main = ($i === 0) ? 1 : 0;

                        $stmt2 = $conn->prepare("
                            INSERT INTO product_images
                            (product_id, image_path, is_main, status)
                            VALUES (?,?,?,'approved')
                        ");

                        $stmt2->bind_param("isi", $product_id, $fname, $is_main);
                        $stmt2->execute();
                    }
                }
            }

            /* =========================================
               VIDEOS
            ========================================= */
            if (!empty($_FILES['videos']['name'][0])) {

                $videos = $_FILES['videos'];

                for ($i = 0; $i < count($videos['name']); $i++) {

                    $vname = time().'_'.preg_replace("/\s+/", "_", basename($videos['name'][$i]));
                    $vdest = "../assets/videos/".$vname;

                    if (!is_dir('../assets/videos')) {
                        mkdir('../assets/videos', 0777, true);
                    }

                    if (move_uploaded_file($videos['tmp_name'][$i], $vdest)) {

                        $stmt3 = $conn->prepare("
                            INSERT INTO product_videos
                            (product_id, video_path, status)
                            VALUES (?,?,'approved')
                        ");

                        $stmt3->bind_param("is", $product_id, $vname);
                        $stmt3->execute();
                    }
                }
            }

            $success = "Product submitted successfully and is now pending review.";
        }
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Add Product — Sigma SmartTech</title>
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
        <div class="co-topbar-title">Add Product</div>
        <div class="co-breadcrumb"><span>Products</span> / New</div>
      </div>
    </div>
    <div class="co-topbar-right">
      <a href="my_products.php" class="co-topbar-btn" title="Back to Products">
        <svg viewBox="0 0 24 24"><line x1="19" y1="12" x2="5" y2="12"/><polyline points="12 19 5 12 12 5"/></svg>
      </a>
    </div>
  </header>

  <main class="co-content">
    <div class="co-page-header">
      <div>
        <div class="co-page-title">New Product</div>
        <div class="co-page-sub">Fill in the details below. Your product will be reviewed before going live.</div>
      </div>
    </div>

    <div class="co-form-wrap">
      <div class="co-form-card">
        <div class="co-form-card-head">
          <h1>Product Details</h1>
          <p>All fields marked * are required. Product will be set to pending until admin approves.</p>
        </div>
        <div class="co-form-card-body">

          <?php if (!empty($errors)): ?>
            <div class="co-alert-error">
              <ul><?php foreach($errors as $e) echo "<li>".htmlspecialchars($e)."</li>"; ?></ul>
            </div>
          <?php endif; ?>

          <?php if ($success): ?>
            <div class="co-alert-success">
              <svg viewBox="0 0 24 24" style="width:16px;height:16px;stroke:currentColor;fill:none;stroke-width:2;stroke-linecap:round;stroke-linejoin:round;flex-shrink:0;">
                <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"/><polyline points="22 4 12 14.01 9 11.01"/>
              </svg>
              <?= htmlspecialchars($success) ?>
            </div>
          <?php endif; ?>

          <form method="POST" enctype="multipart/form-data">

            <div class="co-form-section">Basic Information</div>
            <div class="co-form-grid">
              <div class="co-form-col full">
                <label>Product Name *</label>
                <input type="text" name="name" placeholder="Enter product name" required>
              </div>
              <div class="co-form-col">
                <label>Category</label>
                <select name="category_id">
                  <option value="0">— Select category —</option>
                  <?php while ($cat = $categories->fetch_assoc()): ?>
                    <option value="<?= $cat['id'] ?>"><?= htmlspecialchars($cat['name']) ?></option>
                  <?php endwhile; ?>
                  <option value="1">Others</option>
                </select>
              </div>
              <div class="co-form-col">
                <label>Price (USD) *</label>
                <input type="number" step="0.01" name="price" placeholder="0.00" required>
              </div>
              <div class="co-form-col">
                <label>Quantity Available *</label>
                <input type="number" name="quantity" placeholder="0" required>
              </div>
             
              <div class="co-form-col full">
                <label>Description</label>
                <textarea name="description" placeholder="Describe your product..."></textarea>
              </div>
            </div>

<?php if (!$isLebanonCompany): ?>

<div class="co-form-section">Shipping</div>

<div class="co-form-grid">

  <div class="co-form-col full">
    <label>Shipping Method</label>
    <select name="shipping_type" id="shipping_mode" onchange="toggleShipping()">
      <option value="air">Air Freight (Weight-based)</option>
      <option value="sea">Sea Freight (CBM-based)</option>
    </select>
  </div>

  <div class="co-form-col" id="weight_box">
    <label>Weight (kg)</label>
    <input type="number" step="0.01" name="weight_kg">
  </div>

  <div class="co-form-col" id="cbm_box" style="display:none;">
    <label>CBM</label>
    <input type="number" step="0.01" name="cbm">
  </div>

</div>
 
            <div class="co-form-section">Dangerous Goods</div>
            <div class="co-form-grid">
              <div class="co-form-col">
                <label>Is Dangerous?</label>
                <select name="is_dangerous">
                  <option value="0">No</option>
                  <option value="1">Yes</option>
                </select>
              </div>
              <div class="co-form-col">
                <label>Danger Type (if applicable)</label>
                <input type="text" name="danger_type" placeholder="e.g. Flammable, Corrosive...">
              </div>
            </div>
<?php endif; ?>



            <div class="co-form-section">Media</div>
            <div class="co-file-drop" onclick="document.getElementById('imgs').click()">
              <div class="co-file-drop-icon">
                <svg viewBox="0 0 24 24"><rect x="3" y="3" width="18" height="18" rx="2"/><circle cx="8.5" cy="8.5" r="1.5"/><polyline points="21 15 16 10 5 21"/></svg>
              </div>
              <div class="co-file-drop-title">Upload Product Images</div>
              <div class="co-file-drop-hint">JPG, PNG, WebP — First image becomes the main image</div>
            </div>
            <input type="file" id="imgs" name="images[]" multiple accept="image/*" style="display:none" onchange="showNames(this,'img-names')">
            <div class="co-file-names" id="img-names"></div>

            <div style="margin-top:14px;">
              <div class="co-file-drop" onclick="document.getElementById('vids').click()">
                <div class="co-file-drop-icon">
                  <svg viewBox="0 0 24 24"><polygon points="23 7 16 12 23 17 23 7"/><rect x="1" y="5" width="15" height="14" rx="2"/></svg>
                </div>
                <div class="co-file-drop-title">Upload Product Videos <span style="color:var(--co-text-3);font-weight:400;">(Optional)</span></div>
                <div class="co-file-drop-hint">MP4, WebM</div>
              </div>
              <input type="file" id="vids" name="videos[]" multiple accept="video/*" style="display:none" onchange="showNames(this,'vid-names')">
              <div class="co-file-names" id="vid-names"></div>
            </div>

            <div class="co-form-actions">
              <a href="my_products.php" class="co-btn co-btn-ghost">Cancel</a>
              <button type="submit" name="add_product" class="co-btn-submit">
                Submit Product
                <svg viewBox="0 0 24 24"><line x1="5" y1="12" x2="19" y2="12"/><polyline points="12 5 19 12 12 19"/></svg>
              </button>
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
document.getElementById('menuToggle').addEventListener('click', () => {
  sidebar.classList.toggle('open');
  overlay.classList.toggle('open');
});
overlay.addEventListener('click', () => {
  sidebar.classList.remove('open');
  overlay.classList.remove('open');
});

function showNames(input, targetId) {
  const el = document.getElementById(targetId);
  el.innerHTML = '';
  for (let i = 0; i < input.files.length; i++) {
    el.innerHTML += input.files[i].name + (i < input.files.length-1 ? ', ' : '');
  }
}

function toggleShipping() {
  const mode = document.getElementById('shipping_mode');
  if (!mode) return;

  const value = mode.value;

  document.getElementById('weight_box').style.display = value === 'air' ? '' : 'none';
  document.getElementById('cbm_box').style.display = value === 'sea' ? '' : 'none';
}
</script>
</body>
</html>