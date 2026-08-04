<?php

include('../config/db.php');

session_start();

include('../includes/countries.php');

$countriesMap = getCountries(); // ✅ centralized countries list

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {

    header("Location: ../auth/login.php");

    exit;

}

/* ════════════════════════

   BACKEND - SHIPPING RULES

════════════════════════ */

if (isset($_POST['action'])) {

    $act = $_POST['action'];

    /* ================= ADD ================= */

    if ($act === 'add') {

        $country_code = $_POST['country'];

        $min  = floatval($_POST['min_weight']);

        $max  = floatval($_POST['max_weight']);

        $dang = isset($_POST['is_dangerous']) ? 1 : 0;

        $ext  = floatval($_POST['extra_price']);

        $uid  = $_SESSION['user_id'];

        $check = $conn->prepare("

            SELECT id FROM shipping_rules

            WHERE country_code=? AND min_weight=? AND max_weight=? AND is_dangerous=?

        ");

        $check->bind_param("sddi", $country_code, $min, $max, $dang);

        $check->execute();

        $check->store_result();

        if ($check->num_rows > 0) {

            echo "<script>alert('Rule already exists'); window.location='shipping_rules.php';</script>";

            exit;

        }

        $check->close();

        $stmt = $conn->prepare("

            INSERT INTO shipping_rules

            (country_code, min_weight, max_weight, is_dangerous, extra_price, created_by)

            VALUES (?,?,?,?,?,?)

        ");

        $stmt->bind_param("sddidi", $country_code, $min, $max, $dang, $ext, $uid);

        $stmt->execute();

    }

    /* ================= EDIT ================= */

    elseif ($act === 'edit') {
        $id = intval($_POST['id']);
        $min  = floatval($_POST['min_weight']);
        $max  = floatval($_POST['max_weight']);
        $dang = isset($_POST['is_dangerous']) ? 1 : 0;
        $ext  = floatval($_POST['extra_price']);
        
        $stmt = $conn->prepare("
            UPDATE shipping_rules
            SET min_weight=?, max_weight=?, is_dangerous=?, extra_price=?
            WHERE id=?
        ");
        $stmt->bind_param("dddii", $min, $max, $dang, $ext, $id);
        $stmt->execute();
    }

    /* ================= DELETE ================= */

    elseif ($act === 'delete') {

        $id = intval($_POST['id']);

        $stmt = $conn->prepare("DELETE FROM shipping_rules WHERE id=?");

        $stmt->bind_param("i", $id);

        $stmt->execute();

    }

    /* ================= CBM UPDATE ================= */

    elseif ($act === 'update') {

        $price = floatval($_POST['cbm_price']);

        $stmt = $conn->prepare("UPDATE settings SET sea_price_per_cbm=? WHERE id=1");

        $stmt->bind_param("d", $price);

        $stmt->execute();

    }
$tab = 'air';

if ($act === 'update') {
    $tab = 'sea';
}

header("Location: shipping_rules.php?tab=" . $tab);
exit;
    exit;

}

/* ════════════════════════

   BACKEND - DELIVERY FEES

════════════════════════ */

if (isset($_POST['delivery_action'])) {

    $act = $_POST['delivery_action'];

    if ($act === 'add') {

        $country_code = $_POST['country'];

        $fee = floatval($_POST['fee']);

        $check = $conn->prepare("

            SELECT id FROM delivery_fees

            WHERE country=? AND type='customer'

        ");

        $check->bind_param("s", $country_code);

        $check->execute();

        $check->store_result();

        if ($check->num_rows > 0) {

            echo "<script>alert('Delivery fee for this country already exists'); window.location='shipping_rules.php';</script>";

            exit;

        }

        $check->close();

        $stmt = $conn->prepare("

            INSERT INTO delivery_fees (country, fee, type)

            VALUES (?, ?, 'customer')

        ");

        $stmt->bind_param("sd", $country_code, $fee);

        $stmt->execute();

    }

    elseif ($act === 'edit') {
        $id = intval($_POST['id']);
        $fee = floatval($_POST['fee']);
        
        $stmt = $conn->prepare("
            UPDATE delivery_fees
            SET fee=?
            WHERE id=?
        ");
        $stmt->bind_param("di", $fee, $id);
        $stmt->execute();
    }

    elseif ($act === 'delete') {

        $id = intval($_POST['id']);

        $stmt = $conn->prepare("

            DELETE FROM delivery_fees WHERE id=?

        ");

        $stmt->bind_param("i", $id);

        $stmt->execute();

    }
header("Location: shipping_rules.php?tab=delivery");
exit;
    exit;

}

/* ════════════════════════

   DATA FETCH

════════════════════════ */

$rules = $conn->query("

    SELECT sr.*, u.username AS admin_name

    FROM shipping_rules sr

    JOIN users u ON sr.created_by = u.id

");

$delivery_customer = $conn->query("

    SELECT * FROM delivery_fees WHERE type='customer'

");

$cbm_result = $conn->query("SELECT sea_price_per_cbm FROM settings WHERE id=1");

$current_cbm = $cbm_result ? (float)$cbm_result->fetch_assoc()['sea_price_per_cbm'] : 0;

?>
<!DOCTYPE html>
<html lang="en">
<head>
  <?php include('../includes/header.php'); ?>
  <title>Shipping Rules — Admin</title>
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
  <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
  <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-shipping.css">
<!-- Select2 -->

<!-- Select2 has been commented out to prevent potential UI issues and ensure native dropdown behavior as per requirements. -->
<!-- <link href="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/css/select2.min.css" rel="stylesheet" /> -->

<script src="https://code.jquery.com/jquery-3.6.0.min.js"></script>

<!-- Select2 has been commented out to prevent potential UI issues and ensure native dropdown behavior as per requirements. -->
<!-- <script src="https://cdn.jsdelivr.net/npm/select2@4.1.0-rc.0/dist/js/select2.min.js"></script> -->
</head>


<body class="admin-rd">

<?php include('../includes/admin_sidebar.php'); ?>
<script>
// Commented out Select2 initialization to prevent potential UI issues and ensure native dropdown behavior
// src="assets/js/selects.js"
</script>
<div class="admin-main">

  <header class="admin-topbar">
    <div class="admin-topbar-left">
      <div class="topbar-breadcrumb">
        <span>Admin</span><span class="sep">/</span>
        <span style="color:var(--admin-text-1)">Shipping Rules</span>
      </div>
    </div>
    <div class="admin-topbar-right">
      <a href="dashboard.php" class="admin-btn admin-btn-ghost admin-btn-sm">← Dashboard</a>
    </div>
  </header>

  <main class="admin-content">

    <div class="admin-page-header">
      <div>
        <h1 class="admin-page-title">Shipping Rules</h1>
        <p class="admin-page-subtitle">Manage air shipping, sea (CBM) pricing, and customer delivery fees</p>
      </div>
    </div>

    <!-- Tabs -->
    <div class="ship-tabs">
      <button class="ship-tab active" onclick="showTab('air', this)">✈️ Air Shipping</button>
      <button class="ship-tab" onclick="showTab('sea', this)">🚢 Sea (CBM)</button>
      <button class="ship-tab" onclick="showTab('delivery', this)">📦 Delivery Fees</button>
    </div>

    <!-- ═══ AIR SHIPPING ═══ -->
    <div id="tab-air" class="ship-section active">

      <!-- Add form -->
      <div class="ship-form-card">
        <div class="ship-form-head">
          <div class="ship-form-head-icon">✈️</div>
          <h2>Add New Air Rule</h2>
        </div>
        <div class="ship-form-body">
          <form method="POST">
            <input type="hidden" name="action" value="add">
            <div class="ship-field-grid">
              <div class="ship-field">
                <label>Country</label>
<select name="country" class="country-select" required>
    <option value=""></option>
    <?php foreach ($countriesMap as $code => $name): ?>
        <option value="<?= $code ?>"><?= $name ?></option>
    <?php endforeach; ?>
</select>


              </div>
              <div class="ship-field">
                <label>Min Weight (kg)</label>
                <input type="number" step="0.01" name="min_weight" placeholder="0" required>
              </div>
              <div class="ship-field">
                <label>Max Weight (kg)</label>
                <input type="number" step="0.01" name="max_weight" placeholder="10" required>
              </div>
              <div class="ship-field">
                <label>Extra Price ($)</label>
                <input type="number" step="0.01" name="extra_price" placeholder="0.00" required>
              </div>
              <div class="ship-field">
                <div class="ship-check-wrap">
                  <input type="checkbox" name="is_dangerous" id="dang_new">
                  <label for="dang_new">Dangerous goods</label>
                </div>
              </div>
              <div class="ship-field">
                <button type="submit" class="ship-add-btn">+ Add Rule</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="admin-card">
        <div class="admin-card-head">
          <h2 class="admin-card-title">Air Shipping Rules</h2>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Country</th>
                <th>Min (kg)</th>
                <th>Max (kg)</th>
                <th>Dangerous</th>
                <th>Extra Price</th>
                <th>Created By</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php while ($row = $rules->fetch_assoc()): ?>
              <tr>
                <form method="POST">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="action" value="edit"> <!-- Added action for edit -->
                  
<td>
                    <span class="ship-country-name">
                        <?= isset($countriesMap[$row["country_code"]]) ? $countriesMap[$row["country_code"]] : $row["country_code"] ?>
                    </span>
                    <input type="hidden" name="country" value="<?= $row["country_code"] ?>">
                  </td>
                  <td><input type="number" name="min_weight"  step="0.01" value="<?= $row['min_weight'] ?>" class="ship-inline-input"></td>
                  <td><input type="number" name="max_weight"  step="0.01" value="<?= $row['max_weight'] ?>" class="ship-inline-input"></td>
                  <td style="text-align:center"><input type="checkbox" name="is_dangerous" class="ship-inline-checkbox" <?= $row['is_dangerous'] ? 'checked' : '' ?>></td>
                  <td><input type="number" name="extra_price" step="0.01" value="<?= $row['extra_price'] ?>" class="ship-inline-input"></td>
                  <td><span class="ship-admin-name"><?= htmlspecialchars($row['admin_name']) ?></span></td>
                  <td>
                    <div class="ship-row-btn-wrap">
                      <button type="submit" class="ship-save-btn">Save</button>
                      <button type="button" class="ship-del-btn" onclick="confirmDelete(<?= $row['id'] ?>, 'air')">Delete</button>
                    </div>
                  </td>
                </form>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

    <!-- Hidden form for air shipping rule delete operations -->
    <form id="deleteAirRuleForm" method="POST" style="display:none;">
        <input type="hidden" name="action" value="delete">
        <input type="hidden" name="id" id="deleteAirRuleId">
    </form>

    <!-- Hidden form for delivery fee delete operations -->
    <form id="deleteDeliveryFeeForm" method="POST" style="display:none;">
        <input type="hidden" name="delivery_action" value="delete">
        <input type="hidden" name="id" id="deleteDeliveryFeeId">
    </form>

    <script>
        function confirmDelete(id, type) {
            if (confirm('Are you sure you want to delete this ' + type + ' rule?')) {
                if (type === 'air') {
                    document.getElementById('deleteAirRuleId').value = id;
                    document.getElementById('deleteAirRuleForm').submit();
                } else if (type === 'delivery') {
                    document.getElementById('deleteDeliveryFeeId').value = id;
                    document.getElementById('deleteDeliveryFeeForm').submit();
                }
            }
        }
    </script>

    <!-- ═══ SEA / CBM ═══ -->
    <div id="tab-sea" class="ship-section">

      <div class="ship-form-card">
        <div class="ship-form-head">
          <div class="ship-form-head-icon">🚢</div>
          <h2>Update CBM Price</h2>
        </div>
        <div class="ship-form-body">
          <form method="POST">
            <input type="hidden" name="action" value="update">
            <div class="ship-field-grid">
              <div class="ship-field">
                <label>Price per CBM ($)</label>
                <input type="number" step="0.01" name="cbm_price" value="<?= $current_cbm ?>" required>
              </div>
              <div class="ship-field">
                <button type="submit" class="ship-add-btn">Save Changes</button>
              </div>
            </div>
          </form>

          <div class="cbm-info-grid">
            <div class="cbm-info-item">
              <div class="cbm-info-label">Current Rate</div>
              <div class="cbm-info-value">$<?= number_format($current_cbm, 2) ?> / CBM</div>
            </div>
            <div class="cbm-info-item">
              <div class="cbm-info-label">Example — 2 CBM</div>
              <div class="cbm-info-value">$<?= number_format(2 * $current_cbm, 2) ?></div>
            </div>
            <div class="cbm-info-item">
              <div class="cbm-info-label">Example — 5 CBM</div>
              <div class="cbm-info-value">$<?= number_format(5 * $current_cbm, 2) ?></div>
            </div>
          </div>
        </div>
      </div>
    </div>

    <!-- ═══ DELIVERY FEES ═══ -->
    <div id="tab-delivery" class="ship-section">

      <!-- Add -->
      <div class="ship-form-card">
        <div class="ship-form-head">
          <div class="ship-form-head-icon">📦</div>
          <h2>Add Customer Delivery Fee</h2>
        </div>
        <div class="ship-form-body">
          <form method="POST">
            <input type="hidden" name="delivery_action" value="add">
            <div class="ship-field-grid">
              <div class="ship-field">
                <label>Country</label>
                <select name="country" required>

        <?php foreach ($countriesMap as $code => $name): ?>

          <option value="<?= $code ?>"><?= $name ?></option>

        <?php endforeach; ?>

      </select>
              </div>
              <div class="ship-field">
                <label>Fee ($)</label>
                <input type="number" step="0.01" name="fee" placeholder="0.00" required>
              </div>
              <div class="ship-field">
                <button type="submit" class="ship-add-btn">+ Add Fee</button>
              </div>
            </div>
          </form>
        </div>
      </div>

      <!-- Table -->
      <div class="admin-card">
        <div class="admin-card-head">
          <h2 class="admin-card-title">Customer Delivery Fees</h2>
        </div>
        <div class="admin-table-wrap">
          <table class="admin-table">
            <thead>
              <tr>
                <th>Country</th>
                <th>Fee ($)</th>
                <th>Actions</th>
              </tr>
            </thead>
            <tbody>
            <?php while ($row = $delivery_customer->fetch_assoc()): ?>
              <tr>
                <form method="POST">
                  <input type="hidden" name="id" value="<?= $row['id'] ?>">
                  <input type="hidden" name="delivery_action" value="edit"> <!-- Added action for edit -->
<td>
                    <span class="ship-country-name">
                        <?= isset($countriesMap[$row["country"]]) ? $countriesMap[$row["country"]] : $row["country"] ?>
                    </span>
                    <input type="hidden" name="country" value="<?= $row["country"] ?>">
                  </td>
           <td><input type="number" name="fee"     step="0.01" value="<?= $row['fee'] ?>" class="ship-inline-input"></td>
                  <td>
                    <div class="ship-row-btn-wrap">
                      <button type="submit" class="ship-save-btn">Save</button>
                      <button type="button" class="ship-del-btn" onclick="confirmDelete(<?= $row['id'] ?>, 'delivery')">Delete</button>
                    </div>
                  </td>
                </form>
              </tr>
            <?php endwhile; ?>
            </tbody>
          </table>
        </div>
      </div>
    </div>

  </main>
</div>

<script>
function showTab(name, btn) {
  document.querySelectorAll('.ship-section').forEach(s => s.classList.remove('active'));
  document.querySelectorAll('.ship-tab').forEach(t => t.classList.remove('active'));
  document.getElementById('tab-' + name).classList.add('active');
  btn.classList.add('active');
}
document.addEventListener('DOMContentLoaded', function () {

    const params = new URLSearchParams(window.location.search);
    const tab = params.get('tab');

    if (!tab) return;

    const btn = document.querySelector(
        `.ship-tab[onclick*="${tab}"]`
    );

    if (btn) {
        showTab(tab, btn);
    }
});
</script>
</body>
</html>