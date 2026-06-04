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

// Handle form submissions
if ($_POST) {
    $action = isset($_POST['action']) ? $_POST['action'] : '';
    
    switch ($action) {
        case 'create_user':
            $result = $auth->createUser(
                $_POST['username'],
                $_POST['email'],
                $_POST['password'],
                $_POST['full_name'],
                $_POST['role']
            );
            
            if ($result['success']) {
                $message = 'User created successfully!';
                $messageType = 'success';
                $auth->logActivity($user['id'], 'create_user', 'Created user: ' . $_POST['username']);
            } else {
                $message = $result['message'];
                $messageType = 'error';
            }
            break;
            
        case 'update_user':
            $userId = $_POST['user_id'];
            $updateData = [
                'username' => $_POST['username'],
                'email' => $_POST['email'],
                'full_name' => $_POST['full_name'],
                'role' => $_POST['role'],
                'status' => $_POST['status']
            ];
            
            if (!empty($_POST['password'])) {
                $updateData['password'] = $_POST['password'];
            }
            
            $result = $auth->updateUser($userId, $updateData);
            
            if ($result['success']) {
                $message = 'User updated successfully!';
                $messageType = 'success';
                $auth->logActivity($user['id'], 'update_user', 'Updated user: ' . $_POST['username']);
            } else {
                $message = $result['message'];
                $messageType = 'error';
            }
            break;
            
        case 'delete_user':
            $userId = $_POST['user_id'];
            $targetUser = $auth->getUserById($userId);
            
            if ($targetUser && $targetUser['id'] != $user['id']) {
                $result = $auth->deleteUser($userId);
                
                if ($result['success']) {
                    $message = 'User deleted successfully!';
                    $messageType = 'success';
                    $auth->logActivity($user['id'], 'delete_user', 'Deleted user: ' . $targetUser['username']);
                } else {
                    $message = $result['message'];
                    $messageType = 'error';
                }
            } else {
                $message = 'Cannot delete your own account or user not found';
                $messageType = 'error';
            }
            break;
    }
}

// Get all users
$users = $auth->getAllUsers();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Manage Users - Alliance Insurance Fleet Management</title>
    <link rel="stylesheet" href="assets/css/style.css">
    <link href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.0.0/css/all.min.css" rel="stylesheet">
    <style>
        .users-table {
            background: var(--gradient-card);
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            overflow: hidden;
        }
        
        .users-table::before {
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
        
        .status-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .status-active {
            background: rgba(16, 185, 129, 0.1);
            color: var(--success-color);
        }
        
        .status-inactive {
            background: rgba(239, 68, 68, 0.1);
            color: var(--danger-color);
        }
        
        .role-badge {
            padding: 0.25rem 0.75rem;
            border-radius: 9999px;
            font-size: 0.75rem;
            font-weight: 600;
            text-transform: uppercase;
        }
        
        .role-admin {
            background: rgba(30, 58, 138, 0.1);
            color: var(--primary-color);
        }
        
        .role-user {
            background: rgba(124, 45, 18, 0.1);
            color: var(--secondary-color);
        }
        
        .role-reception {
            background: rgba(16, 185, 129, 0.1);
            color: #059669;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn-small {
            padding: 0.5rem 0.75rem;
            font-size: 0.75rem;
        }
        
        .user-form {
            background: var(--gradient-card);
            border-radius: 1.25rem;
            padding: 2rem;
            box-shadow: var(--shadow-lg);
            border: 1px solid var(--border-light);
            margin-bottom: 2rem;
            position: relative;
            overflow: hidden;
        }
        
        .user-form::before {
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
                        <h1><i class="fas fa-users-cog"></i> Manage Users</h1>
                        <div class="header-subtitle">User Account Administration</div>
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
            
            <!-- Add User Form -->
            <section class="user-form">
                <h2>Add New User</h2>
                <form method="POST">
                    <input type="hidden" name="action" value="create_user">
                    <div class="form-grid">
                        <div class="form-group">
                            <label for="username">Username</label>
                            <input type="text" id="username" name="username" required>
                        </div>
                        <div class="form-group">
                            <label for="email">Email</label>
                            <input type="email" id="email" name="email" required>
                        </div>
                        <div class="form-group">
                            <label for="full_name">Full Name</label>
                            <input type="text" id="full_name" name="full_name" required>
                        </div>
                        <div class="form-group">
                            <label for="password">Password</label>
                            <input type="password" id="password" name="password" required>
                        </div>
                        <div class="form-group">
                            <label for="role">Role</label>
                            <select id="role" name="role" required>
                                <option value="user">User</option>
                                <option value="reception">Reception</option>
                                <option value="admin">Admin</option>
                            </select>
                        </div>
                    </div>
                    <button type="submit" class="btn btn-primary">
                        <i class="fas fa-plus"></i> Create User
                    </button>
                </form>
            </section>
            
            <!-- Users Table -->
            <section class="users-table">
                <div class="table-header">
                    <h2>System Users</h2>
                    <div class="stats">
                        <span class="stat-item">Total: <?php echo count($users); ?> users</span>
                    </div>
                </div>
                
                <table>
                    <thead>
                        <tr>
                            <th>User</th>
                            <th>Email</th>
                            <th>Role</th>
                            <th>Status</th>
                            <th>Last Login</th>
                            <th>Actions</th>
                        </tr>
                    </thead>
                    <tbody>
                        <?php foreach ($users as $u): ?>
                            <tr>
                                <td>
                                    <div>
                                        <strong><?php echo htmlspecialchars($u['full_name']); ?></strong>
                                        <br>
                                        <small style="color: var(--text-secondary);">@<?php echo htmlspecialchars($u['username']); ?></small>
                                    </div>
                                </td>
                                <td><?php echo htmlspecialchars($u['email']); ?></td>
                                <td>
                                    <span class="role-badge role-<?php echo $u['role']; ?>">
                                        <?php echo ucfirst($u['role']); ?>
                                    </span>
                                </td>
                                <td>
                                    <span class="status-badge status-<?php echo $u['status']; ?>">
                                        <?php echo ucfirst($u['status']); ?>
                                    </span>
                                </td>
                                <td>
                                    <?php echo $u['last_login'] ? timeAgo($u['last_login']) : 'Never'; ?>
                                </td>
                                <td>
                                    <div class="action-buttons">
                                        <button class="btn btn-primary btn-small" onclick="editUser(<?php echo $u['id']; ?>)">
                                            <i class="fas fa-edit"></i> Edit
                                        </button>
                                        <?php if ($u['id'] != $user['id']): ?>
                                            <button class="btn btn-danger btn-small" onclick="deleteUser(<?php echo $u['id']; ?>, '<?php echo htmlspecialchars($u['username']); ?>')">
                                                <i class="fas fa-trash"></i> Delete
                                            </button>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                        <?php endforeach; ?>
                    </tbody>
                </table>
            </section>
        </main>
    </div>

    <!-- Edit User Modal -->
    <div id="editUserModal" class="modal">
        <div class="modal-content">
            <div class="modal-header">
                <h3>Edit User</h3>
                <span class="close" onclick="closeModal('editUserModal')">&times;</span>
            </div>
            <form id="editUserForm" method="POST">
                <input type="hidden" name="action" value="update_user">
                <input type="hidden" name="user_id" id="editUserId">
                
                <div class="form-group">
                    <label for="editUsername">Username</label>
                    <input type="text" id="editUsername" name="username" required>
                </div>
                
                <div class="form-group">
                    <label for="editEmail">Email</label>
                    <input type="email" id="editEmail" name="email" required>
                </div>
                
                <div class="form-group">
                    <label for="editFullName">Full Name</label>
                    <input type="text" id="editFullName" name="full_name" required>
                </div>
                
                <div class="form-group">
                    <label for="editPassword">Password (leave blank to keep current)</label>
                    <input type="password" id="editPassword" name="password">
                </div>
                
                <div class="form-group">
                    <label for="editRole">Role</label>
                    <select id="editRole" name="role" required>
                        <option value="user">User</option>
                        <option value="reception">Reception</option>
                        <option value="admin">Admin</option>
                    </select>
                </div>
                
                <div class="form-group">
                    <label for="editStatus">Status</label>
                    <select id="editStatus" name="status" required>
                        <option value="active">Active</option>
                        <option value="inactive">Inactive</option>
                    </select>
                </div>
                
                <div class="form-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal('editUserModal')">Cancel</button>
                    <button type="submit" class="btn btn-primary">Update User</button>
                </div>
            </form>
        </div>
    </div>

    <script src="assets/js/script.js"></script>
    <script>
        const users = <?php echo json_encode($users); ?>;
        
        function editUser(userId) {
            const user = users.find(u => u.id == userId);
            if (!user) return;
            
            document.getElementById('editUserId').value = user.id;
            document.getElementById('editUsername').value = user.username;
            document.getElementById('editEmail').value = user.email;
            document.getElementById('editFullName').value = user.full_name;
            document.getElementById('editRole').value = user.role;
            document.getElementById('editStatus').value = user.status;
            document.getElementById('editPassword').value = '';
            
            document.getElementById('editUserModal').style.display = 'block';
        }
        
        function deleteUser(userId, username) {
            if (confirm(`Are you sure you want to delete user "${username}"? This action cannot be undone.`)) {
                const form = document.createElement('form');
                form.method = 'POST';
                form.innerHTML = `
                    <input type="hidden" name="action" value="delete_user">
                    <input type="hidden" name="user_id" value="${userId}">
                `;
                document.body.appendChild(form);
                form.submit();
            }
        }
    </script>
</body>
</html>
