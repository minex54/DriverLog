<?php
// Prevent caching to ensure users must log in again after logout
header("Cache-Control: no-store, no-cache, must-revalidate, max-age=0");
header("Cache-Control: post-check=0, pre-check=0", false);
header("Pragma: no-cache");

require_once 'config.php';
require_once 'auth.php';

// Check authentication
$auth = new Auth();
$user = $auth->isAuthenticated();

if (!$user) {
    header('Location: login.php');
    exit;
}

$db = new Database();

// Get current driver status
$db->query("SELECT 
    d.id,
    d.name,
    d.status,
    t.destination,
    t.time_out,
    t.id as trip_id,
    t.notes,
    t.created_by
FROM drivers d
LEFT JOIN trips t ON d.id = t.driver_id AND t.time_in IS NULL
ORDER BY d.name");

$drivers = $db->resultset();

$isHoliday = isWeekendOrHoliday();
foreach ($drivers as &$driver) {
    if ($driver['status'] == 'available' && $isHoliday) {
        $driver['status'] = 'unavailable';
    }
}

// Get recent completed trips for activity feed
$db->query("SELECT 
    d.name,
    t.destination,
    t.time_out,
    t.time_in,
    t.notes
FROM trips t
JOIN drivers d ON t.driver_id = d.id
WHERE t.time_in IS NOT NULL
ORDER BY t.time_in DESC
LIMIT 10");

$recent_trips = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo APP_NAME; ?> - Dashboard</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <script>
        window.currentUserId = <?php echo $user['id']; ?>;
        window.isAdmin = <?php echo $auth->isAdmin($user) ? 'true' : 'false'; ?>;
    </script>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <div class="header-brand">
                    <div class="logo-container">
                        <svg class="header-logo" viewBox="0 0 160 80" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="logoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#ffffff;stop-opacity:0.15" />
                                    <stop offset="100%" style="stop-color:#ffffff;stop-opacity:0.05" />
                                </linearGradient>
                            </defs>
                            <rect x="5" y="5" width="150" height="70" fill="url(#logoGradient)" rx="12" stroke="rgba(255,255,255,0.2)" stroke-width="1"/>
                            
                            <!-- Alliance text -->
                            <text x="80" y="35" font-family="Arial, sans-serif" font-size="26" font-weight="bold" fill="white" 
                                  text-anchor="middle" dominant-baseline="middle">Alliance</text>
                            
                            <!-- Insurance text -->
                            <text x="80" y="55" font-family="Arial, sans-serif" font-size="16" font-weight="600" fill="white" 
                                  text-anchor="middle" dominant-baseline="middle">Insurance</text>
                        </svg>
                    </div>
                    <div class="header-title">
                        <h1><i class="fas fa-car"></i> Driver Tracking System</h1>
                        <div class="header-subtitle">Fleet Management & Monitoring</div>
                    </div>
                </div>
                <div class="header-actions">
                    <?php if ($auth->canAddTrips($user)): ?>
                        <button class="btn btn-primary" onclick="showAddTripModal()">
                            <i class="fas fa-plus"></i> Add Trip
                        </button>
                    <?php endif; ?>
                    <button class="btn btn-secondary" onclick="showReportsModal()">
                        <i class="fas fa-chart-bar"></i> Reports
                    </button>
                    <?php if ($auth->isAdmin($user)): ?>
                        <button class="btn btn-secondary" onclick="window.location.href='admin.php'">
                            <i class="fas fa-cog"></i> Admin
                        </button>
                    <?php endif; ?>
                    <div class="user-info">
                        <span class="user-name">
                            <i class="fas fa-user"></i> <?php echo htmlspecialchars($user['full_name']); ?>
                            <?php if ($user['role'] === 'admin'): ?>
                                <span class="admin-badge">Admin</span>
                            <?php endif; ?>
                        </span>
                        <button class="btn btn-secondary" onclick="showChangePasswordModal()" style="margin-left: 0.5rem;">
                            <i class="fas fa-key"></i> Change Password
                        </button>
                        <button class="btn btn-danger" onclick="logout()" style="margin-left: 0.5rem;">
                            <i class="fas fa-sign-out-alt"></i> Logout
                        </button>
                    </div>
                    <div class="last-updated">
                        <span id="lastUpdated"><i class="fas fa-sync-alt"></i> Last updated: <?php echo date('H:i:s'); ?></span>
                    </div>
                </div>
            </div>
        </header>

        <main class="main-content">
            <div class="dashboard-grid">
                <!-- Driver Status Cards -->
                <section class="drivers-section">
                    <h2>Driver Status</h2>
                    <div class="drivers-grid" id="driversGrid">
                        <?php foreach ($drivers as $driver): ?>
                            <div class="driver-card <?php echo $driver['status']; ?>" data-driver-id="<?php echo $driver['id']; ?>">
                                <div class="driver-header">
                                    <h3><?php echo htmlspecialchars($driver['name']); ?></h3>
                                    <span class="status-badge <?php echo $driver['status']; ?>">
                                        <?php echo ucfirst($driver['status']); ?>
                                    </span>
                                </div>
                                
                                <?php if ($driver['status'] == 'out' && $driver['destination']): ?>
                                    <div class="trip-details">
                                        <p class="destination">
                                            <i class="fas fa-map-marker-alt"></i>
                                            <?php echo htmlspecialchars($driver['destination']); ?>
                                        </p>
                                        <p class="time-out">
                                            <i class="fas fa-clock"></i>
                                            Out since: <?php echo formatTime($driver['time_out']); ?>
                                            <span class="time-ago">(<?php echo timeAgo($driver['time_out']); ?>)</span>
                                        </p>
                                        <?php if ($driver['notes']): ?>
                                            <p class="notes">
                                                <i class="fas fa-sticky-note"></i>
                                                <?php echo htmlspecialchars($driver['notes']); ?>
                                            </p>
                                        <?php endif; ?>
                                    </div>
                                    <?php if ($driver['created_by'] == $user['id'] || $auth->isAdmin($user)): ?>
                                    <button class="btn btn-success return-btn" onclick="returnDriver(<?php echo $driver['trip_id']; ?>, <?php echo $driver['id']; ?>)">
                                        <i class="fas fa-home"></i> Return Now
                                    </button>
                                    <?php endif; ?>
                                <?php elseif ($driver['status'] == 'unavailable'): ?>
                                    <div class="available-status" style="color: #6b7280;">
                                        <i class="fas fa-calendar-times"></i>
                                        <p>Unavailable (Weekend/Holiday)</p>
                                    </div>
                                <?php else: ?>
                                    <div class="available-status">
                                        <i class="fas fa-check-circle"></i>
                                        <p>Ready for assignment</p>
                                    </div>
                                <?php endif; ?>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>

                <!-- Recent Activity -->
                <section class="activity-section">
                    <div style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1.5rem;">
                        <h2>Recent Activity</h2>
                        <button class="btn btn-primary" onclick="refreshDashboard()" style="padding: 0.5rem 1rem; font-size: 0.75rem;">
                            <i class="fas fa-sync-alt"></i> Refresh
                        </button>
                    </div>
                    <div class="activity-feed">
                        <?php foreach ($recent_trips as $trip): ?>
                            <div class="activity-item">
                                <div class="activity-icon">
                                    <i class="fas fa-check-circle"></i>
                                </div>
                                <div class="activity-content">
                                    <p class="activity-title">
                                        <strong><?php echo htmlspecialchars($trip['name']); ?></strong> returned from
                                        <strong><?php echo htmlspecialchars($trip['destination']); ?></strong>
                                    </p>
                                    <p class="activity-time">
                                        <?php echo formatTime($trip['time_out']); ?> - <?php echo formatTime($trip['time_in']); ?>
                                        <span class="activity-date"><?php echo formatDate($trip['time_in']); ?></span>
                                    </p>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </section>
            </div>
        </main>
        
        <footer class="footer">
            <div class="footer-content">
                <div class="footer-brand">
                    <div class="footer-logo">
                        <svg class="footer-logo" viewBox="0 0 160 80" xmlns="http://www.w3.org/2000/svg">
                            <defs>
                                <linearGradient id="footerLogoGradient" x1="0%" y1="0%" x2="100%" y2="100%">
                                    <stop offset="0%" style="stop-color:#ffffff;stop-opacity:0.1" />
                                    <stop offset="100%" style="stop-color:#ffffff;stop-opacity:0.02" />
                                </linearGradient>
                            </defs>
                            <rect x="5" y="5" width="150" height="70" fill="url(#footerLogoGradient)" rx="12" stroke="rgba(255,255,255,0.1)" stroke-width="1"/>
                            
                            <!-- Alliance text -->
                            <text x="80" y="35" font-family="Arial, sans-serif" font-size="26" font-weight="bold" fill="white" 
                                  text-anchor="middle" dominant-baseline="middle">Alliance</text>
                            
                            <!-- Insurance text -->
                            <text x="80" y="55" font-family="Arial, sans-serif" font-size="16" font-weight="600" fill="white" 
                                  text-anchor="middle" dominant-baseline="middle">Insurance</text>
                        </svg>
                    </div>
                    <div class="footer-text">
                        <p>&copy; <?php echo date('Y'); ?> Alliance Insurance. All rights reserved.</p>
                        <p class="footer-subtitle">Driver Tracking System v<?php echo APP_VERSION; ?></p>
                    </div>
                </div>
                <div class="footer-info">
                    <p><i class="fas fa-shield-alt"></i> Secure Fleet Management</p>
                    <p><i class="fas fa-clock"></i> Real-time Monitoring</p>
                </div>
            </div>
        </footer>
    </div>

    <!-- Add Trip Modal -->
    <div id="addTripModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Add New Trip</h3>
                <span class="close" onclick="closeModal('addTripModal')">&times;</span>
            </div>
            <form id="addTripForm">
                <div class="form-group">
                    <label for="driverId">Driver:</label>
                    <select id="driverId" name="driver_id" required>
                        <option value="">Select Driver</option>
                        <?php foreach ($drivers as $driver): ?>
                            <?php if ($driver['status'] == 'available'): ?>
                                <option value="<?php echo $driver['id']; ?>"><?php echo htmlspecialchars($driver['name']); ?></option>
                            <?php endif; ?>
                        <?php endforeach; ?>
                    </select>
                </div>
                <div class="form-group">
                    <label for="destination">Destination:</label>
                    <input type="text" id="destination" name="destination" required placeholder="Enter destination">
                </div>
                <div class="form-group">
                    <label for="timeOut">Time Out:</label>
                    <input type="datetime-local" id="timeOut" name="time_out" required>
                </div>
                <div class="form-group">
                    <label for="notes">Notes (Optional):</label>
                    <textarea id="notes" name="notes" placeholder="Additional notes"></textarea>
                </div>
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('addTripModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Add Trip</button>
                </div>
            </form>
        </div>
    </div>

    <!-- Reports Modal -->
    <div id="reportsModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Generate Reports</h3>
                <span class="close" onclick="closeModal('reportsModal')">&times;</span>
            </div>
            <div class="reports-options">
                <div class="report-option">
                    <h4>Daily Report</h4>
                    <p>Export today's driver activities</p>
                    <button class="btn btn-primary" onclick="generateReport('daily', 'excel')">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                    <button class="btn btn-secondary" onclick="generateReport('daily', 'pdf')">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
                <div class="report-option">
                    <h4>Weekly Report</h4>
                    <p>Export this week's driver activities</p>
                    <button class="btn btn-primary" onclick="generateReport('weekly', 'excel')">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                    <button class="btn btn-secondary" onclick="generateReport('weekly', 'pdf')">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
                <div class="report-option">
                    <h4>Custom Range</h4>
                    <div class="date-range">
                        <input type="date" id="startDate" class="form-control">
                        <span>to</span>
                        <input type="date" id="endDate" class="form-control">
                    </div>
                    <button class="btn btn-primary" onclick="generateCustomReport('excel')">
                        <i class="fas fa-file-excel"></i> Excel
                    </button>
                    <button class="btn btn-secondary" onclick="generateCustomReport('pdf')">
                        <i class="fas fa-file-pdf"></i> PDF
                    </button>
                </div>
            </div>
        </div>
    </div>

    <!-- Change Password Modal -->
    <div id="changePasswordModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Change Password</h3>
                <span class="close" onclick="closeModal('changePasswordModal')">&times;</span>
            </div>
            <form id="changePasswordForm">
                <div class="form-group">
                    <label for="currentPassword">Current Password</label>
                    <input type="password" id="currentPassword" name="current_password" required>
                </div>
                
                <div class="form-group">
                    <label for="newPassword">New Password</label>
                    <input type="password" id="newPassword" name="new_password" required minlength="6">
                </div>
                
                <div class="form-group">
                    <label for="confirmPassword">Confirm New Password</label>
                    <input type="password" id="confirmPassword" name="confirm_password" required minlength="6">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('changePasswordModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Change Password</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
</body>
</html>
