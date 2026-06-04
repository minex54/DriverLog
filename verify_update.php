<?php
require_once 'config.php';

echo "<h2>Database Update Verification</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    table { border-collapse: collapse; width: 100%; margin: 10px 0; }
    th, td { border: 1px solid #ddd; padding: 8px; text-align: left; }
    th { background-color: #f2f2f2; }
</style>";

try {
    $db = new Database();
    
    // Check if authentication tables exist
    $tables_to_check = ['users', 'user_sessions', 'activity_log'];
    $existing_tables = [];
    $missing_tables = [];
    
    foreach ($tables_to_check as $table) {
        try {
            $db->query("SELECT 1 FROM $table LIMIT 1");
            $db->execute();
            $existing_tables[] = $table;
            echo "<p class='success'>✅ Table '$table' exists</p>";
        } catch (Exception $e) {
            $missing_tables[] = $table;
            echo "<p class='error'>❌ Table '$table' missing</p>";
        }
    }
    
    if (empty($missing_tables)) {
        echo "<h3 class='success'>🎉 All authentication tables are present!</h3>";
        
        // Check for default users
        echo "<h3>Default Users Status:</h3>";
        $db->query("SELECT username, full_name, role, status FROM users ORDER BY role DESC");
        $users = $db->resultset();
        
        if (!empty($users)) {
            echo "<table>";
            echo "<tr><th>Username</th><th>Full Name</th><th>Role</th><th>Status</th></tr>";
            foreach ($users as $user) {
                echo "<tr>";
                echo "<td>" . htmlspecialchars($user['username']) . "</td>";
                echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
                echo "<td>" . htmlspecialchars($user['role']) . "</td>";
                echo "<td>" . htmlspecialchars($user['status']) . "</td>";
                echo "</tr>";
            }
            echo "</table>";
        } else {
            echo "<p class='error'>❌ No users found. Please run the database update script.</p>";
        }
        
        // Check existing drivers and trips
        echo "<h3>Existing Data Status:</h3>";
        
        $db->query("SELECT COUNT(*) as count FROM drivers");
        $driverCount = $db->single()['count'];
        echo "<p class='info'>📊 Drivers: $driverCount records</p>";
        
        $db->query("SELECT COUNT(*) as count FROM trips");
        $tripCount = $db->single()['count'];
        echo "<p class='info'>📊 Trips: $tripCount records</p>";
        
        echo "<h3 class='success'>🚀 System Status: Ready!</h3>";
        echo "<p>Your database has been successfully updated with authentication features.</p>";
        echo "<p><strong>Next Steps:</strong></p>";
        echo "<ul>";
        echo "<li>Visit <a href='login.php'>login.php</a> to test the login system</li>";
        echo "<li>Use credentials: admin / admin123 or user1 / admin123</li>";
        echo "<li>Access the admin panel to manage users and drivers</li>";
        echo "</ul>";
        
    } else {
        echo "<h3 class='error'>⚠️ Update Required</h3>";
        echo "<p>Missing tables: " . implode(', ', $missing_tables) . "</p>";
        echo "<p><strong>Please run the database update:</strong></p>";
        echo "<ol>";
        echo "<li>Open phpMyAdmin: <a href='http://localhost/phpmyadmin' target='_blank'>http://localhost/phpmyadmin</a></li>";
        echo "<li>Select your 'driver_tracking' database</li>";
        echo "<li>Go to Import tab and upload 'database_update.sql'</li>";
        echo "<li>Click 'Go' to execute the update</li>";
        echo "<li>Refresh this page to verify</li>";
        echo "</ol>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database connection error: " . $e->getMessage() . "</p>";
    echo "<p>Please ensure:</p>";
    echo "<ul>";
    echo "<li>XAMPP MySQL is running</li>";
    echo "<li>Database 'driver_tracking' exists</li>";
    echo "<li>Database credentials in config.php are correct</li>";
    echo "</ul>";
}

echo "<hr>";
echo "<p><small>Verification completed at " . date('Y-m-d H:i:s') . "</small></p>";
?>
