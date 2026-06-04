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
$message = '';
$messageType = '';

// Handle form submissions
if ($_POST) {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    switch ($action) {
        case 'add_driver':
            try {
                $db->query("INSERT INTO drivers (name, phone, license_number) VALUES (:name, :phone, :license)");
                $db->bind(':name', $_POST['name']);
                $db->bind(':phone', $_POST['phone']);
                $db->bind(':license', $_POST['license_number']);
                $db->execute();
                
                $message = 'Driver added successfully!';
                $messageType = 'success';
                $auth->logActivity($user['id'], 'add_driver', 'Added driver: ' . $_POST['name']);
            } catch (Exception $e) {
                $message = 'Error adding driver: ' . $e->getMessage();
                $messageType = 'error';
            }
            break;
            
        case 'update_driver':
            try {
                $db->query("UPDATE drivers SET name = :name, phone = :phone, license_number = :license WHERE id = :id");
                $db->bind(':name', $_POST['name']);
                $db->bind(':phone', $_POST['phone']);
                $db->bind(':license', $_POST['license_number']);
                $db->bind(':id', $_POST['driver_id']);
                $db->execute();
                
                $message = 'Driver updated successfully!';
                $messageType = 'success';
                $auth->logActivity($user['id'], 'update_driver', 'Updated driver: ' . $_POST['name']);
            } catch (Exception $e) {
                $message = 'Error updating driver: ' . $e->getMessage();
                $messageType = 'error';
            }
            break;
            
        case 'delete_driver':
            try {
                // Get driver name for logging
                $db->query("SELECT name FROM drivers WHERE id = :id");
                $db->bind(':id', $_POST['driver_id']);
                $driverName = $db->single()['name'] ?? 'Unknown';
                
                $db->query("DELETE FROM drivers WHERE id = :id");
                $db->bind(':id', $_POST['driver_id']);
                $db->execute();
                
                $message = 'Driver deleted successfully!';
                $messageType = 'success';
                $auth->logActivity($user['id'], 'delete_driver', 'Deleted driver: ' . $driverName);
            } catch (Exception $e) {
                $message = 'Error deleting driver: ' . $e->getMessage();
                $messageType = 'error';
            }
            break;
    }
}

// Get all drivers with trip statistics
$db->query("SELECT 
    d.*,
    COUNT(t.id) as total_trips,
    COUNT(CASE WHEN t.time_in IS NULL THEN 1 END) as active_trips,
    MAX(t.time_out) as last_trip
FROM drivers d
LEFT JOIN trips t ON d.id = t.driver_id
GROUP BY d.id
ORDER BY d.name");

$drivers = $db->resultset();

$isHoliday = isWeekendOrHoliday();
foreach ($drivers as &$driver) {
    if ($driver['status'] == 'available' && $isHoliday) {
        $driver['status'] = 'unavailable';
    }
}
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Drivers - Alliance Insurance Fleet Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .drivers-table {
            background: var(--gradient-card);
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            position: relative;
            overflow: hidden;
        }
        
        .drivers-table::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .table-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
        }
        
        .stats {
            display: flex;
            gap: 2rem;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .stat-item {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        table {
            width: 100%;
            border-collapse: collapse;
        }
        
        th, td {
            padding: 1rem;
            text-align: left;
            border-bottom: 1px solid var(--border-light);
        }
        
        th {
            background: var(--bg-color);
            font-weight: 600;
            color: var(--text-primary);
        }
        
        .driver-info {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .driver-avatar {
            width: 40px;
            height: 40px;
            border-radius: 50%;
            background: var(--gradient-primary);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
        }
        
        .driver-details h4 {
            margin: 0;
            color: var(--text-primary);
        }
        
        .driver-details p {
            margin: 0;
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .trip-stats {
            display: flex;
            flex-direction: column;
            gap: 0.25rem;
        }
        
        .trip-stat {
            font-size: 0.875rem;
            color: var(--text-secondary);
        }
        
        .trip-stat strong {
            color: var(--text-primary);
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-small {
            padding: 0.5rem 0.75rem;
            font-size: 0.75rem;
        }
        
        .driver-form {
            background: var(--gradient-card);
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .driver-form::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 4px;
            background: var(--gradient-primary);
        }
        
        .form-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 2rem;
            font-weight: 500;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: var(--success-color);
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: var(--danger-color);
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
                        <h1><i class="fas fa-id-card"></i> Manage Drivers</h1>
                        <div class="header-subtitle">Driver Registration & Management</div>
                    </div>
                </div>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="window.location.href='admin.php'">
                        <i class="fas fa-arrow-left"></i> Back to Admin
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
            <?php if ($message): ?>
                <div class="alert alert-<?php echo $messageType; ?>">
                    <i class="fas fa-<?php echo $messageType === 'success' ? 'check-circle' : 'exclamation-circle'; ?>"></i>
                    <?php echo htmlspecialchars($message); ?>
                </div>
            <?php endif; ?>
            
            <!-- Add Driver Form -->
            <section class="driver-form">
                <h2>Add New Driver</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="add_driver">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="name">Driver Name</label>
                            <input type="text" id="name" name="name" required placeholder="Enter driver's full name">
                        </div>
                        <div class="form-group">
                            <label for="phone">Phone Number</label>
                            <input type="tel" id="phone" name="phone" placeholder="e.g., +27123456789">
                        </div>
                        <div class="form-group">
                            <label for="license_number">License Number</label>
                            <input type="text" id="license_number" name="license_number" placeholder="e.g., DL001">
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Add Driver
                    </button>
                </form>
            </section>
            
            <!-- Drivers Table -->
            <section class="drivers-table">
                <div class="table-header">
                    <h2>Registered Drivers</h2>
                    <div class="stats">
                        <div class="stat-item">
                            <i class="fas fa-users"></i>
                            <span>Total: <?php echo count($drivers); ?> drivers</span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-user-check"></i>
                            <span>Available: <?php echo count(array_filter($drivers, fn($d) => $d['status'] === 'available')); ?></span>
                        </div>
                        <div class="stat-item">
                            <i class="fas fa-car"></i>
                            <span>Out: <?php echo count(array_filter($drivers, fn($d) => $d['status'] === 'out')); ?></span>
                        </div>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>Driver</th>
                            <th>Contact</th>
                            <th>License</th>
                            <th>Status</th>
                            <th>Trip Statistics</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($drivers as $driver): ?>
                            <tr>
                                <td>
                                    <div class="driver-info">
                                        <div class="driver-avatar">
                                            <?php echo strtoupper(substr($driver['name'], 0, 2)); ?>
                                        </div>
                                        <div class="driver-details">
                                            <h4><?php echo htmlspecialchars($driver['name']); ?></h4>
                                            <p>ID: #<?php echo $driver['id']; ?></p>
                                        </div>
                                    </div>
                                </td>
                                <td>
                                    <?php if ($driver['phone']): ?>
                                        <div><?php echo htmlspecialchars($driver['phone']); ?></div>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary);">No phone</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <?php if ($driver['license_number']): ?>
                                        <code><?php echo htmlspecialchars($driver['license_number']); ?></code>
                                    <?php else: ?>
                                        <span style="color: var(--text-secondary);">No license</span>
                                    <?php endif; ?>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $driver['status']; ?>">
                                        <?php echo ucfirst($driver['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <div class="trip-stats">
                                        <div class="trip-stat">
                                            <strong><?php echo $driver['total_trips']; ?></strong> total trips
                                        </div>
                                        <div class="trip-stat">
                                            <strong><?php echo $driver['active_trips']; ?></strong> active
                                        </div>
                                        <?php if ($driver['last_trip']): ?>
                                            <div class="trip-stat">
                                                Last: <?php echo formatDate($driver['last_trip']); ?>
                                            </div>
                                        <?php endif; ?>
                                    </div>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-primary btn-small" onclick="editDriver(<?php echo htmlspecialchars(json_encode($driver)); ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <button class="btn btn-danger btn-small" onclick="deleteDriver(<?php echo $driver['id']; ?>, '<?php echo htmlspecialchars($driver['name']); ?>')">
                                            <i class="fas fa-trash"></i> Delete
                                        </button>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                        
                        <?php if (empty($drivers)): ?>
                            <tr>
                                <td colspan="6" style="text-align: center; padding: 3rem; color: var(--text-secondary);">
                                    <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                                    <div>No drivers registered yet</div>
                                    <div style="font-size: 0.875rem;">Add your first driver using the form above</div>
                                </td>
                            </tr>
                        <?php endif; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- Edit Driver Modal -->
    <div id="editDriverModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit Driver</h3>
                <span class="close" onclick="closeModal('editDriverModal')">&times;</span>
            </div>
            <form id="editDriverForm" method="POST">
                <input type="hidden" name="action" value="update_driver">
                <input type="hidden" name="driver_id" id="editDriverId">
                
                <div class="form-group">
                    <label for="editName">Driver Name</label>
                    <input type="text" id="editName" name="name" required>
                </div>
                
                <div class="form-group">
                    <label for="editPhone">Phone Number</label>
                    <input type="tel" id="editPhone" name="phone">
                </div>
                
                <div class="form-group">
                    <label for="editLicense">License Number</label>
                    <input type="text" id="editLicense" name="license_number">
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editDriverModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update Driver</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        function editDriver(driver) {
            document.getElementById('editDriverId').value = driver.id;
            document.getElementById('editName').value = driver.name;
            document.getElementById('editPhone').value = driver.phone || '';
            document.getElementById('editLicense').value = driver.license_number || '';
            
            document.getElementById('editDriverModal').style.display = 'block';
        }
        
        function deleteDriver(driverId, driverName) {
            if (confirm(`Are you sure you want to delete driver "${driverName}"? This will also delete all associated trip records. This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_driver">
                    <input type="hidden" name="driver_id" value="${driverId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
