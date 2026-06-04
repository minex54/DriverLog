<?php
require_once 'config.php';

echo "<h2>User Roles Verification</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
    .role-admin { background: #e3f2fd; color: #1976d2; }
    .role-reception { background: #e8f5e8; color: #2e7d32; }
    .role-user { background: #fff3e0; color: #f57c00; }
</style>";

try {
    $db = new Database();
    
    // Check table structure
    echo "<h3>Current Users Table Structure:</h3>";
    $db->query("SHOW COLUMNS FROM users LIKE 'role'");
    $roleColumn = $db->single();
    
    if ($roleColumn) {
        echo "<p class='info'><strong>Role Column Type:</strong> " . $roleColumn['Type'] . "</p>";
        
        // Check if reception is in the ENUM
        if (strpos($roleColumn['Type'], 'reception') !== false) {
            echo "<p class='success'>✅ Reception role is available in the database!</p>";
        } else {
            echo "<p class='error'>❌ Reception role is NOT in the database ENUM. Please run the update script.</p>";
        }
    }
    
    // Show all users and their roles
    echo "<h3>Current Users:</h3>";
    $db->query("SELECT id, username, full_name, role, status, created_at FROM users ORDER BY role, username");
    $users = $db->resultset();
    
    if (!empty($users)) {
        echo "<table>";
        echo "<tr><th>ID</th><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th><th>Created</th></tr>";
        foreach ($users as $user) {
            $roleClass = 'role-' . $user['role'];
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
            echo "<td class='$roleClass'>" . ucfirst($user['role']) . "</td>";
            echo "<td>" . ucfirst($user['status']) . "</td>";
            echo "<td>" . date('Y-m-d H:i', strtotime($user['created_at'])) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
        
        // Count by roles
        $roleCounts = [];
        foreach ($users as $user) {
            $roleCounts[$user['role']] = ($roleCounts[$user['role']] ?? 0) + 1;
        }
        
        echo "<h3>Role Summary:</h3>";
        foreach ($roleCounts as $role => $count) {
            $roleClass = 'role-' . $role;
            echo "<p class='$roleClass'><strong>" . ucfirst($role) . ":</strong> $count user(s)</p>";
        }
        
    } else {
        echo "<p class='error'>No users found in the database.</p>";
    }
    
    // Instructions
    echo "<hr>";
    echo "<h3>Next Steps:</h3>";
    if (strpos($roleColumn['Type'] ?? '', 'reception') === false) {
        echo "<p class='error'><strong>Action Required:</strong></p>";
        echo "<ol>";
        echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
        echo "<li>Select your 'driver_tracking' database</li>";
        echo "<li>Go to Import tab and upload 'update_reception_role.sql'</li>";
        echo "<li>Click 'Go' to execute the update</li>";
        echo "<li>Refresh this page to verify</li>";
        echo "</ol>";
    } else {
        echo "<p class='success'><strong>✅ Everything looks good!</strong></p>";
        echo "<ul>";
        echo "<li>Reception role is available</li>";
        echo "<li>Administrators can change user roles in the admin panel</li>";
        echo "<li>Visit <a href='manage-users.php'>User Management</a> to test role changes</li>";
        echo "</ul>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}

echo "<hr>";
echo "<p><small>Check completed at " . date('Y-m-d H:i:s') . "</small></p>";
?>
