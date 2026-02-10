<?php
include "db.php";

// Require login to access dashboard
requireLogin();

// ============================================
// FETCH DASHBOARD STATISTICS
// ============================================

// 1. Total Users
$totalUsersStmt = $conn->query("SELECT COUNT(*) FROM users");
$totalUsers = $totalUsersStmt->fetchColumn();

// 2. Active Users (status = 'active')
try {
    $activeUsersStmt = $conn->query("SELECT COUNT(*) FROM users WHERE status = 'active'");
    $activeUsers = $activeUsersStmt->fetchColumn();
} catch (PDOException $e) {
    // If status column doesn't exist, all users are considered active
    $activeUsers = $totalUsers;
}

// 3. New Users (registered in last 7 days)
try {
    $newUsersStmt = $conn->query("
        SELECT COUNT(*) 
        FROM users 
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 7 DAY)
    ");
    $newUsers = $newUsersStmt->fetchColumn();
} catch (PDOException $e) {
    // If created_at doesn't exist, show 0
    $newUsers = 0;
}

// ============================================
// USER GROWTH DATA (Last 30 Days)
// ============================================
try {
    $growthStmt = $conn->query("
        SELECT 
            DATE(created_at) as date,
            COUNT(*) as count
        FROM users
        WHERE created_at >= DATE_SUB(NOW(), INTERVAL 30 DAY)
        GROUP BY DATE(created_at)
        ORDER BY date ASC
    ");
    $growthData = $growthStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $growthData = [];
}

// ============================================
// LOGIN ACTIVITY DATA (Last 7 Days)
// ============================================
try {
    $loginStmt = $conn->query("
        SELECT 
            DATE(last_login) as date,
            COUNT(DISTINCT id) as count
        FROM users
        WHERE last_login >= DATE_SUB(NOW(), INTERVAL 7 DAY)
        GROUP BY DATE(last_login)
        ORDER BY date ASC
    ");
    $loginData = $loginStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $loginData = [];
}

// ============================================
// RECENT USERS (Latest 10)
// ============================================
try {
    $recentUsersStmt = $conn->query("
        SELECT 
            id,
            name,
            email,
            role,
            created_at,
            status
        FROM users
        ORDER BY created_at DESC
        LIMIT 10
    ");
    $recentUsers = $recentUsersStmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $recentUsers = [];
}
?>
<!DOCTYPE html>
<html lang="en" data-theme="dark">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard | Analytics</title>
    
    <!-- Bootstrap CSS -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    
    <!-- Chart.js -->
    <script src="https://cdn.jsdelivr.net/npm/chart.js@4.4.0/dist/chart.umd.min.js"></script>
    
    <style>
        /* Theme Variables */
        :root {
            --bg: #050505;
            --text: #eee;
            --card-bg: #0b0b0b;
            --card-border: #1f1f1f;
            --hover-bg: #111;
            --btn-border: #222;
            --btn-bg: #0b0b0b;
        }

        [data-theme="light"] {
            --bg: #f8fafc;
            --text: #0f172a;
            --card-bg: #ffffff;
            --card-border: #e2e8f0;
            --hover-bg: #f1f5f9;
            --btn-border: #cbd5e1;
            --btn-bg: #ffffff;
        }

        * {
            box-sizing: border-box;
        }

        body {
            background: var(--bg);
            color: var(--text);
            font-family: Inter, system-ui, Arial, sans-serif;
            margin: 0;
            padding: 0;
            transition: background 0.3s, color 0.3s;
        }

        /* Top Navigation Bar */
        .top-nav {
            background: var(--card-bg);
            border-bottom: 1px solid var(--card-border);
            padding: 15px 0;
            position: sticky;
            top: 0;
            z-index: 1000;
        }

        .nav-content {
            max-width: 1400px;
            margin: 0 auto;
            padding: 0 20px;
            display: flex;
            justify-content: space-between;
            align-items: center;
            flex-wrap: wrap;
            gap: 15px;
        }

        .nav-brand {
            font-size: 20px;
            font-weight: 700;
            color: var(--text);
            margin: 0;
        }

        .nav-actions {
            display: flex;
            gap: 12px;
            align-items: center;
            flex-wrap: wrap;
        }

        .btn {
            padding: 10px 18px;
            border-radius: 10px;
            font-weight: 600;
            border: 1px solid var(--btn-border);
            cursor: pointer;
            text-decoration: none;
            display: inline-block;
            text-align: center;
            font-size: 14px;
            background: var(--btn-bg);
            color: var(--text);
            transition: all 0.2s ease;
            white-space: nowrap;
        }

        .btn:hover {
            background: var(--hover-bg);
            transform: translateY(-1px);
            color: var(--text);
        }

        .btn-primary { 
            background: linear-gradient(135deg, #6366f1, #8b5cf6); 
            color: #fff; 
            border: none;
        }

        .btn-primary:hover {
            color: #fff;
            box-shadow: 0 4px 12px rgba(99, 102, 241, 0.3);
        }

        .theme-toggle {
            background: var(--btn-bg);
            border: 1px solid var(--btn-border);
            border-radius: 10px;
            padding: 10px 14px;
            cursor: pointer;
            font-size: 18px;
            transition: all 0.2s ease;
        }

        .theme-toggle:hover {
            background: var(--hover-bg);
            transform: translateY(-1px);
        }

        /* Main Container */
        .main-container {
            max-width: 1400px;
            margin: 0 auto;
            padding: 30px 20px;
        }

        .page-header {
            margin-bottom: 30px;
        }

        .page-header h1 {
            font-size: 32px;
            font-weight: 700;
            margin: 0 0 8px 0;
            color: var(--text);
        }

        .page-header p {
            font-size: 15px;
            color: #6b7280;
            margin: 0;
        }

        /* Statistics Cards */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .stat-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px;
            transition: all 0.3s ease;
        }

        .stat-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0, 0, 0, 0.15);
        }

        .stat-header {
            display: flex;
            justify-content: space-between;
            align-items: flex-start;
            margin-bottom: 12px;
        }

        .stat-icon {
            width: 48px;
            height: 48px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 24px;
        }

        .stat-icon.blue { background: rgba(59, 130, 246, 0.1); }
        .stat-icon.green { background: rgba(34, 197, 94, 0.1); }
        .stat-icon.purple { background: rgba(168, 85, 247, 0.1); }

        .stat-value {
            font-size: 36px;
            font-weight: 700;
            color: var(--text);
            margin: 0 0 4px 0;
        }

        .stat-label {
            font-size: 14px;
            color: #6b7280;
            text-transform: uppercase;
            font-weight: 600;
            letter-spacing: 0.5px;
        }

        /* Charts Section */
        .charts-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(500px, 1fr));
            gap: 20px;
            margin-bottom: 30px;
        }

        .chart-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px;
        }

        .chart-header {
            margin-bottom: 20px;
        }

        .chart-header h3 {
            font-size: 18px;
            font-weight: 600;
            margin: 0 0 4px 0;
            color: var(--text);
        }

        .chart-header p {
            font-size: 13px;
            color: #6b7280;
            margin: 0;
        }

        .chart-container {
            position: relative;
            height: 300px;
        }

        /* Recent Users Table */
        .table-card {
            background: var(--card-bg);
            border: 1px solid var(--card-border);
            border-radius: 16px;
            padding: 24px;
        }

        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 20px;
        }

        .table-header h3 {
            font-size: 18px;
            font-weight: 600;
            margin: 0;
            color: var(--text);
        }

        .table-responsive {
            overflow-x: auto;
        }

        .users-table {
            width: 100%;
            border-collapse: separate;
            border-spacing: 0;
        }

        .users-table thead th {
            background: var(--hover-bg);
            color: #6b7280;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
            letter-spacing: 0.5px;
            padding: 12px 16px;
            text-align: left;
            border: none;
        }

        .users-table thead th:first-child {
            border-radius: 8px 0 0 0;
        }

        .users-table thead th:last-child {
            border-radius: 0 8px 0 0;
        }

        .users-table tbody td {
            padding: 16px;
            border-bottom: 1px solid var(--card-border);
            color: var(--text);
            font-size: 14px;
        }

        .users-table tbody tr:last-child td {
            border-bottom: none;
        }

        .users-table tbody tr:hover {
            background: var(--hover-bg);
        }

        .status-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .status-badge.active {
            background: rgba(34, 197, 94, 0.1);
            color: #22c55e;
        }

        .status-badge.inactive {
            background: rgba(107, 114, 128, 0.1);
            color: #6b7280;
        }

        .role-badge {
            display: inline-block;
            padding: 4px 10px;
            border-radius: 6px;
            font-size: 11px;
            font-weight: 600;
            text-transform: uppercase;
        }

        .role-badge.admin {
            background: rgba(239, 68, 68, 0.1);
            color: #ef4444;
        }

        .role-badge.editor {
            background: rgba(245, 158, 11, 0.1);
            color: #f59e0b;
        }

        .role-badge.viewer {
            background: rgba(107, 114, 128, 0.1);
            color: #6b7280;
        }

        /* Responsive Design */
        @media (max-width: 768px) {
            .charts-grid {
                grid-template-columns: 1fr;
            }

            .stats-grid {
                grid-template-columns: 1fr;
            }

            .chart-container {
                height: 250px;
            }

            .nav-content {
                flex-direction: column;
                align-items: stretch;
            }

            .nav-actions {
                justify-content: space-between;
            }

            .page-header h1 {
                font-size: 24px;
            }
        }
    </style>
</head>
<body>

<!-- Top Navigation -->
<nav class="top-nav">
    <div class="nav-content">
        <h2 class="nav-brand">📊 Admin Dashboard</h2>
        <div class="nav-actions">
            <a href="index.php" class="btn">👥 Manage Users</a>
            <a href="logout.php" class="btn" style="color: #ef4444;">Logout</a>
            <button class="theme-toggle" id="themeToggle" title="Toggle theme">☀️</button>
        </div>
    </div>
</nav>

<!-- Main Container -->
<div class="main-container">
    
    <!-- Page Header -->
    <div class="page-header">
        <h1>Welcome, <?= htmlspecialchars($_SESSION['user_name']) ?>! 👋</h1>
        <p>Here's what's happening with your users today</p>
    </div>

    <!-- Statistics Cards -->
    <div class="stats-grid">
        <!-- Total Users Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-label">Total Users</div>
                    <div class="stat-value"><?= number_format($totalUsers) ?></div>
                </div>
                <div class="stat-icon blue">👥</div>
            </div>
        </div>

        <!-- Active Users Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-label">Active Users</div>
                    <div class="stat-value"><?= number_format($activeUsers) ?></div>
                </div>
                <div class="stat-icon green">✓</div>
            </div>
        </div>

        <!-- New Users Card -->
        <div class="stat-card">
            <div class="stat-header">
                <div>
                    <div class="stat-label">New Users (7 Days)</div>
                    <div class="stat-value"><?= number_format($newUsers) ?></div>
                </div>
                <div class="stat-icon purple">⚡</div>
            </div>
        </div>
    </div>

    <!-- Charts Section -->
    <div class="charts-grid">
        <!-- User Growth Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>User Growth (Last 30 Days)</h3>
                <p>Daily user registrations over the past month</p>
            </div>
            <div class="chart-container">
                <canvas id="growthChart"></canvas>
            </div>
        </div>

        <!-- Login Activity Chart -->
        <div class="chart-card">
            <div class="chart-header">
                <h3>Login Activity (Last 7 Days)</h3>
                <p>Number of users logging in each day</p>
            </div>
            <div class="chart-container">
                <canvas id="loginChart"></canvas>
            </div>
        </div>
    </div>

    <!-- Recent Users Table -->
    <div class="table-card">
        <div class="table-header">
            <h3>Recently Registered Users</h3>
            <a href="index.php" class="btn btn-primary">View All Users</a>
        </div>
        
        <div class="table-responsive">
            <table class="users-table">
                <thead>
                    <tr>
                        <th>NAME</th>
                        <th>EMAIL</th>
                        <th>ROLE</th>
                        <th>STATUS</th>
                        <th>REGISTERED</th>
                    </tr>
                </thead>
                <tbody>
                    <?php if (empty($recentUsers)): ?>
                        <tr>
                            <td colspan="5" style="text-align: center; padding: 40px; color: #6b7280;">
                                No users found
                            </td>
                        </tr>
                    <?php else: ?>
                        <?php foreach ($recentUsers as $user): ?>
                            <tr>
                                <td>
                                    <strong><?= htmlspecialchars($user['name']) ?></strong>
                                </td>
                                <td><?= htmlspecialchars($user['email']) ?></td>
                                <td>
                                    <span class="role-badge <?= htmlspecialchars($user['role']) ?>">
                                        <?= htmlspecialchars($user['role']) ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge <?= htmlspecialchars($user['status'] ?? 'active') ?>">
                                        <?= htmlspecialchars($user['status'] ?? 'active') ?>
                                    </span>
                                </td>
                                <td>
                                    <?php
                                    if (isset($user['created_at'])) {
                                        $date = new DateTime($user['created_at']);
                                        echo $date->format('M d, Y');
                                    } else {
                                        echo 'N/A';
                                    }
                                    ?>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    <?php endif; ?>
                </tbody>
            </table>
        </div>
    </div>

</div>

<!-- Bootstrap JS (Optional, for tooltips, etc.) -->
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/js/bootstrap.bundle.min.js"></script>

<script>
// ============================================
// THEME TOGGLE
// ============================================
const themeToggle = document.getElementById('themeToggle');
const html = document.documentElement;

function setTheme(theme) {
    html.setAttribute('data-theme', theme);
    localStorage.setItem('theme', theme);
    themeToggle.textContent = theme === 'dark' ? '☀️' : '🌙';
}

function loadTheme() {
    const saved = localStorage.getItem('theme');
    if (saved) {
        setTheme(saved);
    } else {
        const prefersDark = window.matchMedia('(prefers-color-scheme: dark)').matches;
        setTheme(prefersDark ? 'dark' : 'light');
    }
}

themeToggle.addEventListener('click', () => {
    const current = html.getAttribute('data-theme');
    setTheme(current === 'dark' ? 'light' : 'dark');
});

loadTheme();

// ============================================
// USER GROWTH CHART
// ============================================
const growthData = <?= json_encode($growthData) ?>;

// Prepare data for Chart.js
const growthLabels = [];
const growthCounts = [];

// Fill last 30 days (even if no data)
for (let i = 29; i >= 0; i--) {
    const date = new Date();
    date.setDate(date.getDate() - i);
    const dateStr = date.toISOString().split('T')[0];
    growthLabels.push(date.toLocaleDateString('en-US', { month: 'short', day: 'numeric' }));
    
    // Find count for this date
    const found = growthData.find(d => d.date === dateStr);
    growthCounts.push(found ? parseInt(found.count) : 0);
}

const growthCtx = document.getElementById('growthChart').getContext('2d');
const growthChart = new Chart(growthCtx, {
    type: 'line',
    data: {
        labels: growthLabels,
        datasets: [{
            label: 'New Users',
            data: growthCounts,
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99, 102, 241, 0.1)',
            borderWidth: 2,
            tension: 0.4,
            fill: true,
            pointRadius: 3,
            pointHoverRadius: 5,
            pointBackgroundColor: '#6366f1',
            pointBorderColor: '#fff',
            pointBorderWidth: 2
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255, 255, 255, 0.1)',
                borderWidth: 1,
                displayColors: false,
                callbacks: {
                    label: function(context) {
                        return 'Users: ' + context.parsed.y;
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#6b7280',
                    maxRotation: 45,
                    minRotation: 0
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(107, 114, 128, 0.1)'
                },
                ticks: {
                    color: '#6b7280',
                    stepSize: 1
                }
            }
        }
    }
});

// ============================================
// LOGIN ACTIVITY CHART
// ============================================
const loginData = <?= json_encode($loginData) ?>;

// Prepare data for Chart.js
const loginLabels = [];
const loginCounts = [];

// Fill last 7 days
for (let i = 6; i >= 0; i--) {
    const date = new Date();
    date.setDate(date.getDate() - i);
    const dateStr = date.toISOString().split('T')[0];
    loginLabels.push(date.toLocaleDateString('en-US', { weekday: 'short', month: 'short', day: 'numeric' }));
    
    // Find count for this date
    const found = loginData.find(d => d.date === dateStr);
    loginCounts.push(found ? parseInt(found.count) : 0);
}

const loginCtx = document.getElementById('loginChart').getContext('2d');
const loginChart = new Chart(loginCtx, {
    type: 'bar',
    data: {
        labels: loginLabels,
        datasets: [{
            label: 'Logins',
            data: loginCounts,
            backgroundColor: 'rgba(34, 197, 94, 0.8)',
            borderColor: '#22c55e',
            borderWidth: 2,
            borderRadius: 8
        }]
    },
    options: {
        responsive: true,
        maintainAspectRatio: false,
        plugins: {
            legend: {
                display: false
            },
            tooltip: {
                backgroundColor: 'rgba(0, 0, 0, 0.8)',
                padding: 12,
                titleColor: '#fff',
                bodyColor: '#fff',
                borderColor: 'rgba(255, 255, 255, 0.1)',
                borderWidth: 1,
                displayColors: false,
                callbacks: {
                    label: function(context) {
                        return 'Logins: ' + context.parsed.y;
                    }
                }
            }
        },
        scales: {
            x: {
                grid: {
                    display: false
                },
                ticks: {
                    color: '#6b7280'
                }
            },
            y: {
                beginAtZero: true,
                grid: {
                    color: 'rgba(107, 114, 128, 0.1)'
                },
                ticks: {
                    color: '#6b7280',
                    stepSize: 1
                }
            }
        }
    }
});

// Update chart colors based on theme
function updateChartColors() {
    const isDark = html.getAttribute('data-theme') === 'dark';
    const gridColor = isDark ? 'rgba(107, 114, 128, 0.1)' : 'rgba(203, 213, 225, 0.4)';
    const textColor = isDark ? '#6b7280' : '#64748b';

    // Update growth chart
    growthChart.options.scales.x.ticks.color = textColor;
    growthChart.options.scales.y.ticks.color = textColor;
    growthChart.options.scales.y.grid.color = gridColor;
    growthChart.update();

    // Update login chart
    loginChart.options.scales.x.ticks.color = textColor;
    loginChart.options.scales.y.ticks.color = textColor;
    loginChart.options.scales.y.grid.color = gridColor;
    loginChart.update();
}

// Listen for theme changes
const observer = new MutationObserver(updateChartColors);
observer.observe(html, { attributes: true, attributeFilter: ['data-theme'] });

// Initial color update
updateChartColors();
</script>

</body>
</html>