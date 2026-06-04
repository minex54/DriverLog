<?php
require_once 'config.php';
require_once 'auth.php';

// Check authentication and admin role
$auth = new Auth();
$user = $auth->isAuthenticated();

if (!$user || !$auth->isAdmin($user)) {
    header('Location: index.php');
    exit;
}

$db = new Database();

// Get statistics
$db->query("SELECT COUNT(*) as total FROM users WHERE status = 'active'");
$totalUsers = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM drivers WHERE status = 'available'");
$availableDrivers = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM drivers WHERE status = 'out'");
$outDrivers = $db->single()['total'];

$db->query("SELECT COUNT(*) as total FROM trips WHERE DATE(time_out) = CURDATE()");
$todayTrips = $db->single()['total'];

// Get recent activity
$db->query("SELECT 
    al.action,
    al.description,
    al.created_at,
    u.full_name,
    u.username
FROM activity_log al
LEFT JOIN users u ON al.user_id = u.id
ORDER BY al.created_at DESC
LIMIT 10");
$recentActivity = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Admin Dashboard - Alliance Insurance Fleet Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .admin-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .admin-card {
            background: var(--gradient-card);
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            position: relative;
            overflow: hidden;
            transition: all 0.3s;
        }
        
        .admin-card:hover {
            transform: translateY(-4px);
            box-shadow: var(--shadow-xl);
        }
        
        .admin-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .admin-card-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
        }
        
        .admin-card-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .admin-card-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
        }
        
        .admin-card-icon.users { background: var(--gradient-primary); }
        .admin-card-icon.drivers { background: var(--gradient-available); }
        .admin-card-icon.trips { background: linear-gradient(135deg, #f59e0b 0%, #d97706 100%); }
        .admin-card-icon.activity { background: linear-gradient(135deg, #8b5cf6 0%, #7c3aed 100%); }
        
        .stat-number {
            font-size: 2.5rem;
            font-weight: 700;
            color: var(--primary-color);
            margin-bottom: 0.5rem;
        }
        
        .stat-label {
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .quick-actions {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .action-btn {
            padding: 1rem;
            background: var(--gradient-card);
            border: 1px solid var(--border-light);
            border-radius: 0.75rem;
            text-decoration: none;
            color: var(--text-primary);
            transition: all 0.3s;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            font-weight: 500;
        }
        
        .action-btn:hover {
            transform: translateY(-2px);
            box-shadow: var(--shadow-lg);
            color: var(--primary-color);
        }
        
        .action-btn i {
            font-size: 1.25rem;
            color: var(--primary-color);
        }
        
        .activity-list {
            max-height: 400px;
            overflow-y: auto;
        }
        
        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem 0;
            border-bottom: 1px solid var(--border-light);
        }
        
        .activity-item:last-child {
            border-bottom: none;
        }
        
        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 0.875rem;
        }
        
        .activity-content {
            flex: 1;
        }
        
        .activity-title {
            font-weight: 600;
            color: var(--text-primary);
            margin-bottom: 0.25rem;
        }
        
        .activity-meta {
            font-size: 0.75rem;
            color: var(--text-secondary);
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <div class="header-brand">
                    <div class="logo-container">
                        <svg class="header-logo" viewBox="0 0 160 70" xmlns="http://www.w3.org/2000/svg">
                            <rect x="0" y="0" width="160" height="70" fill="rgba(255,255,255,0.1)" rx="8"/>
                            <text x="15" y="30" font-family="Arial, sans-serif" font-size="22" font-weight="bold" fill="white" stroke="rgba(0,0,0,0.3)" stroke-width="0.5">Alliance</text>
                            <text x="15" y="50" font-family="Arial, sans-serif" font-size="14" font-weight="600" fill="white">insurance</text>
                        </svg>
                    </div>
                    <div class="header-title">
                        <h1><i class="fas fa-cog"></i> Admin Dashboard</h1>
                        <div class="header-subtitle">System Administration & Management</div>
                    </div>
                </div>
                <div class="header-actions">
                    <button class="btn btn-primary" onclick="window.location.href='index.php'">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </button>
                    <div class="user-info">
                        <span class="user-name">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['full_name']); ?>
                            <span class="admin-badge">Admin</span>
                        </span>
                        <button class="btn btn-danger" onclick="logout()">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </div>
                </div>
            </div>
        </header>

        <main class="main-content">
            <!-- Statistics Cards -->
            <div class="admin-grid">
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">System Users</div>
                        <div class="admin-card-icon users">
                            <i class="fas fa-users"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo $totalUsers; ?></div>
                    <div class="stat-label">Active users in system</div>
                </div>
                
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">Available Drivers</div>
                        <div class="admin-card-icon drivers">
                            <i class="fas fa-user-check"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo $availableDrivers; ?></div>
                    <div class="stat-label">Ready for assignment</div>
                </div>
                
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">Drivers Out</div>
                        <div class="admin-card-icon trips">
                            <i class="fas fa-car"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo $outDrivers; ?></div>
                    <div class="stat-label">Currently on trips</div>
                </div>
                
                <div class="admin-card">
                    <div class="admin-card-header">
                        <div class="admin-card-title">Today's Trips</div>
                        <div class="admin-card-icon activity">
                            <i class="fas fa-route"></i>
                        </div>
                    </div>
                    <div class="stat-number"><?php echo $todayTrips; ?></div>
                    <div class="stat-label">Trips completed today</div>
                </div>
            </div>
            
            <!-- Quick Actions -->
            <section>
                <h2>Quick Actions</h2>
                <div class="quick-actions">
                    <a href="manage-users.php" class="action-btn">
                        <i class="fas fa-users-cog"></i>
                        <span>Manage Users</span>
                    </a>
                    <a href="manage-drivers.php" class="action-btn">
                        <i class="fas fa-id-card"></i>
                        <span>Manage Drivers</span>
                    </a>
                    <a href="system-logs.php" class="action-btn">
                        <i class="fas fa-clipboard-list"></i>
                        <span>System Logs</span>
                    </a>
                    <a href="reports.php" class="action-btn">
                        <i class="fas fa-chart-bar"></i>
                        <span>Advanced Reports</span>
                    </a>
                </div>
            </section>
            
            <!-- Recent Activity -->
            <section>
                <h2>Recent System Activity</h2>
                <div class="admin-card">
                    <div class="activity-list">
                        <?php foreach ($recentActivity as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-history"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">
                                        <?php echo htmlspecialchars($activity['description'] ?: $activity['action']); ?>
                                    </div>
                                    <div class="activity-meta">
                                        <?php if ($activity['full_name']): ?>
                                            by <?php echo htmlspecialchars($activity['full_name']); ?> •
                                        <?php endif; ?>
                                        <?php echo timeAgo($activity['created_at']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                        
                        <?php if (empty($recentActivity)): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-info-circle"></i>
                                </div>
                                <div class="activity-content">
                                    <div class="activity-title">No recent activity</div>
                                    <div class="activity-meta">System activity will appear here</div>
                                </div>
                            </div>
                        <?php endif; ?>
                    </div>
                </div>
            </section>
        </main>
        
        <footer class="footer">
            <div class="footer-content">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <svg viewBox="0 0 140 50" xmlns="http://www.w3.org/2000/svg">
                            <rect x="0" y="0" width="140" height="50" fill="rgba(255,255,255,0.1)" rx="6"/>
                            <text x="10" y="22" font-family="Arial, sans-serif" font-size="18" font-weight="bold" fill="white">Alliance</text>
                            <text x="10" y="38" font-family="Arial, sans-serif" font-size="12" font-weight="600" fill="white">insurance</text>
                        </svg>
                    </div>
                    <div class="footer-text">
                        <p>&copy; <?php echo date('Y'); ?> Alliance Insurance. All rights reserved.</p>
                        <p class="footer-subtitle">Admin Dashboard v<?php echo APP_VERSION; ?></p>
                    </div>
                </div>
                <div class="footer-info">
                    <p><i class="fas fa-shield-alt"></i> Secure Administration</p>
                    <p><i class="fas fa-lock"></i> Protected Access</p>
                </div>
            </div>
        </footer>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
