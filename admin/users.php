<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php");
    exit;
}

/* ======================
   SEARCH & FILTER LOGIC
====================== */
$search = $_GET['search'] ?? '';
$whereSQL = "WHERE u.role_id IN (2,3)";
$params = [];
$types = "";

if (!empty($search)) {
    $whereSQL .= " AND (u.username LIKE ? OR u.email LIKE ? OR u.phone LIKE ?)";
    $like = "%$search%";
    $params = [$like, $like, $like];
    $types = "sss";
}

// Main Users Query
$sql = "
SELECT u.*, 
       (SELECT COUNT(*) FROM orders o WHERE o.user_id = u.id) AS total_orders
FROM users u
$whereSQL
ORDER BY u.created_at DESC
";

if (!empty($search)) {
    $stmt = $conn->prepare($sql);
    $stmt->bind_param($types, ...$params);
    $stmt->execute();
    $users = $stmt->get_result();
} else {
    $users = $conn->query($sql);
}

/* ======================
   STATS CALCULATION
====================== */
$totalUsers = $conn->query("SELECT COUNT(*) c FROM users WHERE role_id IN (2,3)")->fetch_assoc()['c'] ?? 0;

$newToday = $conn->query("
    SELECT COUNT(*) c FROM users 
    WHERE role_id IN (2,3) AND DATE(created_at) = CURDATE()
")->fetch_assoc()['c'] ?? 0;

$newMonth = $conn->query("
    SELECT COUNT(*) c FROM users 
    WHERE role_id IN (2,3)
    AND MONTH(created_at) = MONTH(CURDATE())
    AND YEAR(created_at) = YEAR(CURDATE())
")->fetch_assoc()['c'] ?? 0;

$customersCount = $conn->query("SELECT COUNT(*) c FROM users WHERE role_id = 3")->fetch_assoc()['c'] ?? 0;
$companiesCount = $conn->query("SELECT COUNT(*) c FROM users WHERE role_id = 2")->fetch_assoc()['c'] ?? 0;

/* ======================
   CHART DATA (Last 30 Days)
====================== */
$chartLabels = [];
$chartData = [];

// Initialize last 30 days with 0 to ensure smooth chart
for ($i = 29; $i >= 0; $i--) {
    $date = date('Y-m-d', strtotime("-$i days"));
    $chartLabels[$date] = date('M d', strtotime($date));
    $chartData[$date] = 0;
}

$chartQuery = $conn->query("
    SELECT DATE(created_at) as d, COUNT(*) as c
    FROM users
    WHERE role_id IN (2,3)
    AND created_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(created_at)
    ORDER BY d ASC
");

while ($row = $chartQuery->fetch_assoc()) {
    if (isset($chartData[$row['d']])) {
        $chartData[$row['d']] = (int)$row['c'];
    }
}

$finalLabels = array_values($chartLabels);
$finalData = array_values($chartData);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <?php include('../includes/header.php'); ?>
    <title>Admin - Users Management</title>
    
    <!-- Design System CSS -->
    <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
    <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-reviews.css">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
    
    <style>
        /* Custom tweaks for the users page components */
        .users-stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 20px;
            margin-bottom: 24px;
        }
        
        .search-container {
            background: var(--card-bg, #fff);
            padding: 20px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .search-flex {
            display: flex;
            gap: 12px;
            align-items: center;
        }
        
        .search-input-group {
            flex: 1;
            position: relative;
        }
        
        .search-input-group input {
            width: 100%;
            padding: 12px 16px;
            border: 1px solid #e0e0e0;
            border-radius: 8px;
            font-size: 14px;
            transition: border-color 0.2s;
        }
        
        .search-input-group input:focus {
            outline: none;
            border-color: var(--primary-color, #4f9eff);
        }
        
        .chart-container {
            background: var(--card-bg, #fff);
            padding: 24px;
            border-radius: 12px;
            margin-bottom: 24px;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .chart-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }
        @media (max-width: 640px) {
    .search-flex {
        flex-direction: column;
        align-items: stretch;
    }

    .search-input-group {
        width: 100%;
    }

    .search-flex button {
        width: 100%;
        justify-content: center;
    }
}
    </style>
</head>

<body class="admin-rd">

    <?php include('../includes/admin_sidebar.php'); ?>

    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-breadcrumb">
                <span>Admin</span><span class="sep">/</span>
                <span>Users</span>
            </div>
        </header>

        <main class="admin-content">
            <div class="admin-page-header">
                <div>
                    <h1 class="admin-page-title">Users Management</h1>
                    <p class="admin-page-subtitle">Overview of customers and company accounts</p>
                </div>
            </div>

            <!-- 1. STATS SECTION -->
            <div class="users-stats-grid">
                <!-- Total Users -->
                <div class="rv-stat-card">
                    <div class="rv-stat-icon orange">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="9" cy="7" r="4"></circle>
                            <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                            <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?= number_format($totalUsers) ?></div>
                        <div class="rv-stat-lbl">Total Users</div>
                    </div>
                </div>

                <!-- New Today -->
                <div class="rv-stat-card">
                    <div class="rv-stat-icon gold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                            <circle cx="8.5" cy="7" r="4"></circle>
                            <line x1="20" y1="8" x2="20" y2="14"></line>
                            <line x1="23" y1="11" x2="17" y2="11"></line>
                        </svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?= number_format($newToday) ?></div>
                        <div class="rv-stat-lbl">Joined Today</div>
                    </div>
                </div>

                <!-- This Month -->
                <div class="rv-stat-card">
                    <div class="rv-stat-icon purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                            <line x1="16" y1="2" x2="16" y2="6"></line>
                            <line x1="8" y1="2" x2="8" y2="6"></line>
                            <line x1="3" y1="10" x2="21" y2="10"></line>
                        </svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?= number_format($newMonth) ?></div>
                        <div class="rv-stat-lbl">This Month</div>
                    </div>
                </div>

                <!-- Distribution -->
                <div class="rv-stat-card">
                    <div class="rv-stat-icon red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                            <path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path>
                            <path d="M22 12A10 10 0 0 0 12 2v10z"></path>
                        </svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?= $customersCount ?> <small style="font-size: 12px; opacity: 0.6;">/ <?= $companiesCount ?></small></div>
                        <div class="rv-stat-lbl">Cust. / Comp.</div>
                    </div>
                </div>
            </div>

            <!-- 2. SEARCH SECTION -->
            <div class="search-container">
                <form method="GET" class="search-flex">
                    <div class="search-input-group">
                        <input type="text" name="search" 
                               value="<?= htmlspecialchars($search) ?>" 
                               placeholder="Search by username, email, or phone...">
                    </div>
                    <button type="submit" class="admin-btn admin-btn-primary">
                        Search Users
                    </button>
                    <?php if(!empty($search)): ?>
                        <a href="users.php" class="admin-btn" style="background: #f0f0f0; color: #666;">Clear</a>
                    <?php endif; ?>
                </form>
            </div>

            <!-- 3. CHART SECTION -->
            <div class="chart-container">
                <div class="chart-header">
                    <div>
                        <h2 class="admin-card-title" style="margin-bottom: 4px;">Registration Growth</h2>
                        <p style="font-size: 13px; color: #888;">User signups over the last 30 days</p>
                    </div>
                </div>
                <div style="height: 300px; width: 100%;">
                    <canvas id="usersChart"></canvas>
                </div>
            </div>

            <!-- 4. TABLE SECTION -->
            <div class="admin-card">
                <div class="admin-card-head">
                    <h2 class="admin-card-title">User List</h2>
                </div>
                <div class="admin-table-wrap">
                    <table class="admin-table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>User Info</th>
                                <th>Contact</th>
                                <th>Country</th>
                                <th>Orders</th>
                                <th>Status</th>
                                <th>Registered</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php if ($users->num_rows > 0): ?>
                                <?php while($u = $users->fetch_assoc()): ?>
                                    <tr>
                                        <td>#<?= $u['id'] ?></td>
                                        <td>
                                            <div style="font-weight: 600; color: var(--text-dark);"><?= htmlspecialchars($u['username'] ?: 'N/A') ?></div>
                                            <div style="font-size: 12px; color: #888;"><?= htmlspecialchars($u['email']) ?></div>
                                        </td>
                                        <td><?= htmlspecialchars($u['phone'] ?: '—') ?></td>
                                        <td>
                                            <span class="admin-badge badge-info">
                                                <?= htmlspecialchars($u['country_code'] ?? '—') ?>
                                            </span>
                                        </td>
                                        <td style="text-align: center; font-weight: 500;">
                                            <?= $u['total_orders'] ?>
                                        </td>
                                        <td>
                                            <?php if(($u['status'] ?? 1) == 1): ?>
                                                <span class="admin-badge badge-approved">Active</span>
                                            <?php else: ?>
                                                <span class="admin-badge badge-rejected">Inactive</span>
                                            <?php endif; ?>
                                        </td>
                                        <td style="font-size: 13px; color: #666;">
                                            <?= date('M d, Y', strtotime($u['created_at'])) ?>
                                        </td>
                                    </tr>
                                <?php endwhile; ?>
                            <?php else: ?>
                                <tr>
                                    <td colspan="7" style="text-align: center; padding: 40px; color: #999;">
                                        No users found matching your search.
                                    </td>
                                </tr>
                            <?php endif; ?>
                        </tbody>
                    </table>
                </div>
            </div>
        </main>
    </div>

    <!-- Chart JS Configuration -->
    <script>
        document.addEventListener('DOMContentLoaded', function() {
            const ctx = document.getElementById('usersChart').getContext('2d');
            
            // Create gradient for the area chart
            const gradient = ctx.createLinearGradient(0, 0, 0, 300);
            gradient.addColorStop(0, 'rgba(79, 158, 255, 0.4)');
            gradient.addColorStop(1, 'rgba(79, 158, 255, 0)');

            new Chart(ctx, {
                type: 'line',
                data: {
                    labels: <?= json_encode($finalLabels) ?>,
                    datasets: [{
                        label: 'New Registrations',
                        data: <?= json_encode($finalData) ?>,
                        borderColor: '#4f9eff',
                        backgroundColor: gradient,
                        borderWidth: 3,
                        fill: true,
                        tension: 0.4,
                        pointRadius: 4,
                        pointBackgroundColor: '#fff',
                        pointBorderColor: '#4f9eff',
                        pointHoverRadius: 6
                    }]
                },
                options: {
                    responsive: true,
                    maintainAspectRatio: false,
                    plugins: {
                        legend: { display: false },
                        tooltip: {
                            backgroundColor: '#1e293b',
                            titleColor: '#fff',
                            bodyColor: '#fff',
                            padding: 12,
                            cornerRadius: 8,
                            displayColors: false
                        }
                    },
                    scales: {
                        x: {
                            grid: { display: false },
                            ticks: { font: { size: 11 }, color: '#94a3b8' }
                        },
                        y: {
                            beginAtZero: true,
                            grid: { color: 'rgba(0,0,0,0.03)' },
                            ticks: { 
                                font: { size: 11 }, 
                                color: '#94a3b8',
                                stepSize: 1,
                                callback: function(value) { if (value % 1 === 0) return value; }
                            }
                        }
                    }
                }
            });
        });
    </script>
</body>
</html>
