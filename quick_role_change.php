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

$message = '';
$messageType = '';

// Handle role change
if ($_POST && isset($_POST['action']) && $_POST['action'] === 'change_role') {
    $userId = $_POST['user_id'];
    $newRole = $_POST['new_role'];
    
    $result = $auth->updateUser($userId, ['role' => $newRole]);
    
    if ($result['success']) {
        $message = 'User role updated successfully!';
        $messageType = 'success';
        $auth->logActivity($user['id'], 'change_role', "Changed user ID $userId role to $newRole");
    } else {
        $message = $result['message'];
        $messageType = 'error';
    }
}

// Get all users
$db = new Database();
$db->query("SELECT id, username, full_name, role, status FROM users WHERE id != :current_user ORDER BY username");
$db->bind(':current_user', $user['id']);
$users = $db->resultset();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Quick Role Change - Alliance Insurance</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .role-change-card {
            background: var(--gradient-card);
            border-radius: 1rem;
            padding: 1.5rem;
            margin-bottom: 1rem;
            box-shadow: var(--shadow);
            border: 1px solid var(--border-light);
        }
        
        .user-info {
            display: flex;
            align-items: center;
            justify-content: space-between;
            margin-bottom: 1rem;
        }
        
        .user-details h4 {
            margin: 0;
            color: var(--text-primary);
        }
        
        .user-details p {
            margin: 0;
            color: var(--text-secondary);
            font-size: 0.875rem;
        }
        
        .role-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
        }
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 1rem;
            font-size: 0.75rem;
            font-weight: 600;
        }
        
        .role-admin { background: rgba(30, 58, 138, 0.1); color: var(--primary-color); }
        .role-reception { background: rgba(16, 185, 129, 0.1); color: #059669; }
        .role-user { background: rgba(124, 45, 18, 0.1); color: var(--secondary-color); }
        
        .alert {
            padding: 1rem;
            border-radius: 0.75rem;
            margin-bottom: 2rem;
        }
        
        .alert-success {
            background: rgba(16, 185, 129, 0.1);
            border: 1px solid rgba(16, 185, 129, 0.2);
            color: #059669;
        }
        
        .alert-error {
            background: rgba(239, 68, 68, 0.1);
            border: 1px solid rgba(239, 68, 68, 0.2);
            color: #dc2626;
        }
    </style>
</head>
<body>
    <div class="container">
        <header class="header">
            <div class="header-content">
                <div class="header-brand">
                    <h1><i class="fas fa-user-cog"></i> Quick Role Change</h1>
                    <div class="header-subtitle">Change user roles quickly</div>
                </div>
                <div class="header-actions">
                    <button class="btn btn-secondary" onclick="window.location.href='admin.php'">
                        <i class="fas fa-arrow-left"></i> Back to Admin
                    </button>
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
            
            <?php foreach ($users as $userData): ?>
                <div class="role-change-card">
                    <div class="user-info">
                        <div class="user-details">
                            <h4><?php echo htmlspecialchars($userData['full_name']); ?></h4>
                            <p>@<?php echo htmlspecialchars($userData['username']); ?> • ID: <?php echo $userData['id']; ?></p>
                        </div>
                        <div class="role-selector">
                            <span class="role-badge role-<?php echo $userData['role']; ?>">
                                <?php echo ucfirst($userData['role']); ?>
                            </span>
                            <form method="POST" style="display: inline;">
                                <input type="hidden" name="action" value="change_role">
                                <input type="hidden" name="user_id" value="<?php echo $userData['id']; ?>">
                                <select name="new_role" onchange="this.form.submit()" style="padding: 0.5rem; border-radius: 0.5rem; border: 1px solid var(--border-color);">
                                    <option value="">Change Role...</option>
                                    <?php if ($userData['role'] !== 'admin'): ?>
                                        <option value="admin">Admin</option>
                                    <?php endif; ?>
                                    <?php if ($userData['role'] !== 'reception'): ?>
                                        <option value="reception">Reception</option>
                                    <?php endif; ?>
                                    <?php if ($userData['role'] !== 'user'): ?>
                                        <option value="user">User</option>
                                    <?php endif; ?>
                                </select>
                            </form>
                        </div>
                    </div>
                </div>
            <?php endforeach; ?>
            
            <?php if (empty($users)): ?>
                <div class="role-change-card">
                    <div style="text-align: center; padding: 2rem; color: var(--text-secondary);">
                        <i class="fas fa-users" style="font-size: 3rem; margin-bottom: 1rem; opacity: 0.3;"></i>
                        <div>No other users found</div>
                        <div style="font-size: 0.875rem;">Create users in the User Management section</div>
                    </div>
                </div>
            <?php endif; ?>
        </main>
    </div>
</body>
</html>
