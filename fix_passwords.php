<?php
require_once 'config.php';

echo "<h2>Password Fix Tool</h2>";
echo "<style>
    body { font-family: Arial, sans-serif; margin: 20px; }
    .success { color: green; }
    .error { color: red; }
    .info { color: blue; }
    .form { background: #f5f5f5; padding: 20px; border-radius: 8px; margin: 20px 0; }
</style>";

try {
    $db = new Database();
    
    // Check current users
    echo "<h3>Current Users in Database:</h3>";
    $db->query("SELECT id, username, email, full_name, role FROM users");
    $users = $db->resultset();
    
    if (!empty($users)) {
        echo "<table border='1' style='border-collapse: collapse; width: 100%;'>";
        echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Full Name</th><th>Role</th></tr>";
        foreach ($users as $user) {
            echo "<tr>";
            echo "<td>" . $user['id'] . "</td>";
            echo "<td>" . htmlspecialchars($user['username']) . "</td>";
            echo "<td>" . htmlspecialchars($user['email']) . "</td>";
            echo "<td>" . htmlspecialchars($user['full_name']) . "</td>";
            echo "<td>" . htmlspecialchars($user['role']) . "</td>";
            echo "</tr>";
        }
        echo "</table>";
    }
    
    // Handle password reset
    if ($_POST && isset($_POST['action']) && $_POST['action'] === 'reset_passwords') {
        echo "<h3>Resetting Default Passwords...</h3>";
        
        // Hash the password properly
        $hashedPassword = password_hash('admin123', PASSWORD_DEFAULT);
        
        // Update admin password
        $db->query("UPDATE users SET password_hash = :password WHERE username = 'admin'");
        $db->bind(':password', $hashedPassword);
        $result1 = $db->execute();
        
        // Update user1 password
        $db->query("UPDATE users SET password_hash = :password WHERE username = 'user1'");
        $db->bind(':password', $hashedPassword);
        $result2 = $db->execute();
        
        if ($result1 && $result2) {
            echo "<p class='success'>✅ Passwords have been reset successfully!</p>";
            echo "<p class='info'><strong>You can now login with:</strong></p>";
            echo "<ul>";
            echo "<li><strong>Admin:</strong> username: admin, password: admin123</li>";
            echo "<li><strong>User:</strong> username: user1, password: admin123</li>";
            echo "</ul>";
            echo "<p><a href='login.php'>Click here to go to login page</a></p>";
        } else {
            echo "<p class='error'>❌ Error updating passwords</p>";
        }
    }
    
    // Show password reset form
    if (!$_POST) {
        echo "<div class='form'>";
        echo "<h3>Reset Default Passwords</h3>";
        echo "<p>Click the button below to reset the default user passwords to 'admin123'</p>";
        echo "<form method='POST'>";
        echo "<input type='hidden' name='action' value='reset_passwords'>";
        echo "<button type='submit' style='background: #007cba; color: white; padding: 10px 20px; border: none; border-radius: 4px; cursor: pointer;'>Reset Passwords</button>";
        echo "</form>";
        echo "</div>";
        
        // Test password verification
        echo "<div class='form'>";
        echo "<h3>Test Password Verification</h3>";
        $db->query("SELECT password_hash FROM users WHERE username = 'admin' LIMIT 1");
        $adminUser = $db->single();
        
        if ($adminUser) {
            $storedHash = $adminUser['password_hash'];
            $testPassword = 'admin123';
            $isValid = password_verify($testPassword, $storedHash);
            
            echo "<p><strong>Stored hash:</strong> " . substr($storedHash, 0, 50) . "...</p>";
            echo "<p><strong>Test password 'admin123':</strong> " . ($isValid ? "<span class='success'>✅ Valid</span>" : "<span class='error'>❌ Invalid</span>") . "</p>";
            
            if (!$isValid) {
                echo "<p class='error'>The stored password hash is not working with 'admin123'. Please reset the passwords above.</p>";
            }
        }
        echo "</div>";
    }
    
} catch (Exception $e) {
    echo "<p class='error'>❌ Database error: " . $e->getMessage() . "</p>";
}
?>
