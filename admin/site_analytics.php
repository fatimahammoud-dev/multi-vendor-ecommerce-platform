<?php
include('../config/db.php');
session_start();

if (!isset($_SESSION['user_id']) || $_SESSION['role_id'] != 1) {
    header("Location: ../auth/login.php");
    exit;
}

// Total Visits
$stmt = $conn->query("SELECT COUNT(*) c FROM site_views");
$totalVisits = $stmt->fetch_assoc()['c'];

// Visits Today
$stmt = $conn->query("SELECT COUNT(*) c FROM site_views WHERE DATE(visited_at)=CURDATE()");
$visitsToday = $stmt->fetch_assoc()['c'];

// Visits This Month
$stmt = $conn->query("SELECT COUNT(*) c FROM site_views WHERE MONTH(visited_at)=MONTH(CURDATE()) AND YEAR(visited_at)=YEAR(CURDATE())");
$visitsThisMonth = $stmt->fetch_assoc()['c'];

// Unique Visitors (using IP address as a proxy)
$uniqueVisitors = $conn->query("
    SELECT COUNT(DISTINCT page) c FROM site_views
")->fetch_assoc()['c'];
// Average Visits / Day (last 30 days)
$stmt = $conn->query("SELECT COUNT(*) c FROM site_views WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)");
$visitsLast30Days = $stmt->fetch_assoc()['c'];
$avgVisitsPerDay = $visitsLast30Days > 0 ? round($visitsLast30Days / 30, 2) : 0;


// Last 30 Days Chart Data
$stmt = $conn->query("
    SELECT DATE(visited_at) d, COUNT(*) c
    FROM site_views 
    WHERE visited_at >= DATE_SUB(CURDATE(), INTERVAL 30 DAY)
    GROUP BY DATE(visited_at)
    ORDER BY d ASC
");

$chartData = [];
while ($row = $stmt->fetch_assoc()) {
    $chartData[] = $row;
}

// Countries Ranking
$stmt = $conn->query("SELECT country, COUNT(*) total_visits, (COUNT(*) * 100.0 / (SELECT COUNT(*) FROM site_views)) AS percentage FROM site_views GROUP BY country ORDER BY total_visits DESC LIMIT 10");
$countriesRanking = [];
while ($row = $stmt->fetch_assoc()) {
    $countriesRanking[] = $row;
}

// Latest Activity
$stmt = $conn->query("
    SELECT page, country, visited_at 
    FROM site_views 
    ORDER BY visited_at DESC 
    LIMIT 20
");
$latestActivity = [];
while ($row = $stmt->fetch_assoc()) {
    $latestActivity[] = $row;
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <?php include('../includes/header.php'); ?>
    <title>Admin - Site Analytics</title>
    <link rel="stylesheet" href="../assets/css/redesign/global/rd-reset.css">
    <link rel="stylesheet" href="../assets/css/redesign/global/rd-variables.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-sidebar.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-layout.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-admin-analytics.css">
    <link rel="stylesheet" href="../assets/css/redesign/admin/rd-site-analytics.css">
    <script src="https://cdn.jsdelivr.net/npm/chart.js"></script>
</head>
<body class="admin-rd">
    <?php include('../includes/admin_sidebar.php'); ?>
    <div class="admin-main">
        <header class="admin-topbar">
            <div class="topbar-breadcrumb">
                <span>Admin</span><span class="sep">/</span>
                <span>Site Analytics</span>
            </div>
        </header>
        <main class="admin-content">
            <div class="admin-page-header">
                <div>
                    <h1 class="admin-page-title">Site Analytics</h1>
                    <p class="admin-page-subtitle">Monitor website traffic, visitor trends, and engagement metrics</p>
                </div>
            </div>
 <div class="users-stats-grid">
                <div class="rv-stat-card">
                    <div class="rv-stat-icon orange">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M1 12s4-8 11-8 11 8 11 8-4 8-11 8-11-8-11-8z"></path><circle cx="12" cy="12" r="3"></circle></svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?php echo number_format($totalVisits); ?></div>
                        <div class="rv-stat-lbl">Total Visits</div>
                    </div>
                </div>
                <div class="rv-stat-card">
                    <div class="rv-stat-icon gold">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect><line x1="16" y1="2" x2="16" y2="6"></line><line x1="8" y1="2" x2="8" y2="6"></line><line x1="3" y1="10" x2="21" y2="10"></line></svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?php echo number_format($visitsToday); ?></div>
                        <div class="rv-stat-lbl">Visits Today</div>
                    </div>
                </div>
                <div class="rv-stat-card">
                    <div class="rv-stat-icon purple">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M21.21 15.89A10 10 0 1 1 8 2.83"></path><path d="M22 12A10 10 0 0 0 12 2v10z"></path></svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?php echo number_format($visitsThisMonth); ?></div>
                        <div class="rv-stat-lbl">This Month</div>
                    </div>
                </div>
                <div class="rv-stat-card">
                    <div class="rv-stat-icon red">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path><circle cx="9" cy="7" r="4"></circle><path d="M23 21v-2a4 4 0 0 0-3-3.87"></path><path d="M16 3.13a4 4 0 0 1 0 7.75"></path></svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?php echo number_format($uniqueVisitors); ?></div>
                        <div class="rv-stat-lbl">Unique Visitors</div>
                    </div>
                </div>
                <div class="rv-stat-card">
                    <div class="rv-stat-icon" style="background: #e0f7fa; color: #00838f;">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round"><line x1="18" y1="20" x2="18" y2="10"></line><line x1="12" y1="20" x2="12" y2="4"></line><line x1="6" y1="20" x2="6" y2="14"></line></svg>
                    </div>
                    <div>
                        <div class="rv-stat-val"><?php echo $avgVisitsPerDay; ?></div>
                        <div class="rv-stat-lbl">Avg Visits / Day</div>
                    </div>
                </div>
            </div>
            <div class="chart-container">
                <div class="chart-header">
                    <div>
                        <h2 class="admin-card-title" style="margin-bottom: 4px;">Site Traffic Trend</h2>
                        <p style="font-size: 13px; color: #888;">Website visits over the last 30 days</p>
                    </div>
                </div>
                <div style="height: 300px; width: 100%;">
                    <canvas id="viewsChart"></canvas>
                </div>
            </div>
            <div class="users-stats-grid" style="grid-template-columns: 1fr 1fr;">
                <div class="admin-card">
                    <div class="admin-card-head">
                        <h2 class="admin-card-title">Countries Ranking</h2>
                    </div>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th style="width: 60px;">Rank</th>
                                    <th>Country</th>
                                    <th style="width: 100px; text-align: right;">Visits</th>
                                    <th style="width: 100px; text-align: right;">Percentage</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($countriesRanking as $index => $country): ?>
                                <tr>
                                    <td>
                                        <span class="admin-rank-badge <?php echo $index < 3 ? 'admin-rank-top' : ''; ?>">
                                            <?php echo $index + 1; ?>
                                        </span>
                                    </td>
                                    <td><?php echo htmlspecialchars($country['country']); ?></td>
                                    <td style="text-align: right; font-weight: 600;">
                                        <?php echo number_format($country['total_visits']); ?>
                                    </td>
                                    <td style="text-align: right; font-weight: 600;">
                                        <?php echo round($country['percentage'], 2); ?>%
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($countriesRanking)): ?>
                                <tr>
                                    <td colspan="4" style="text-align: center; padding: 40px; color: #999;">No data available</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="admin-card">
                    <div class="admin-card-head">
                        <h2 class="admin-card-title">Latest Site Activity</h2>
                    </div>
                    <div class="admin-table-wrap">
                        <table class="admin-table">
                            <thead>
                                <tr>
                                    <th>Page</th>
                                    <th style="width: 100px;">Country</th>
                                    <th style="width: 160px;">Time</th>
                                </tr>
                            </thead>
                            <tbody>
                                <?php foreach ($latestActivity as $activity): ?>
                                <tr>
                                    <td><?php echo htmlspecialchars($activity['page_url']); ?></td>
                                    <td>
                                        <?php if ($activity['country']): ?>
                                            <span class="admin-badge badge-info"><?php echo htmlspecialchars($activity['country']); ?></span>
                                        <?php else: ?>
                                            <span class="admin-badge" style="background: #f0f0f0; color: #666;">Unknown</span>
                                        <?php endif; ?>
                                    </td>
                                    <td style="font-size: 13px; color: #666;">
                                        <?php echo date('M d, Y g:i A', strtotime($activity['visited_at'])); ?>
                                    </td>
                                </tr>
                                <?php endforeach; ?>
                                <?php if (empty($latestActivity)): ?>
                                <tr>
                                    <td colspan="3" style="text-align: center; padding: 40px; color: #999;">No recent activity</td>
                                </tr>
                                <?php endif; ?>
                            </tbody>
                        </table>
                    </div>
                </div>
            </div>
        </main>
    </div>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        const ctx = document.getElementById('viewsChart').getContext('2d');
        const rawData = <?php echo json_encode($chartData); ?>;
        const chartLabels = [];
        const chartDataPoints = [];
        const today = new Date();
        for (let i = 29; i >= 0; i--) {
            const d = new Date(today);
            d.setDate(d.getDate() - i);
            const dateStr = d.toISOString().split('T')[0];
            const labelStr = d.toLocaleDateString('en-US', { month: 'short', day: 'numeric' });
            chartLabels.push(labelStr);
            const found = rawData.find(item => item.d === dateStr);
            chartDataPoints.push(found ? parseInt(found.c) : 0);
        }
        const gradient = ctx.createLinearGradient(0, 0, 0, 300);
        gradient.addColorStop(0, 'rgba(79, 158, 255, 0.4)');
        gradient.addColorStop(1, 'rgba(79, 158, 255, 0)');
        new Chart(ctx, {
            type: 'line',
            data: {
                labels: chartLabels,
                datasets: [{
                    label: 'Visits',
                    data: chartDataPoints,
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
                            callback: function(value) {
                                return value >= 1000 ? (value/1000).toFixed(1) + 'k' : value;
                            }
                        }
                    }
                }
            }
        });
    });
    </script>
</body>
</html>
