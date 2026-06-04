<?php
// Driver Tracking System - Setup Script
// Run this once after copying files to XAMPP

$errors = [];
$success = [];

// Check if XAMPP is running
function checkXAMPP() {
    $apache_running = false;
    $mysql_running = false;
    
    // Check if we can connect to localhost:80 (Apache)
    $connection = @fsockopen('localhost', 80, $errno, $errstr, 1);
    if ($connection) {
        $apache_running = true;
        fclose($connection);
    }
    
    // Check if we can connect to MySQL
    try {
        $pdo = new PDO('mysql:host=localhost', 'root', '');
        $mysql_running = true;
    } catch (PDOException $e) {
        // MySQL not running or accessible
    }
    
    return ['apache' => $apache_running, 'mysql' => $mysql_running];
}

// Create database and tables
function setupDatabase() {
    global $errors, $success;
    
    try {
        // Connect to MySQL
        $pdo = new PDO('mysql:host=localhost', 'root', '');
        $pdo->setAttribute(PDO::ATTR_ERRMODE, PDO::ERRMODE_EXCEPTION);
        
        // Read and execute SQL file
        $sql = file_get_contents('database_setup.sql');
        if (!$sql) {
            $errors[] = "Could not read database_setup.sql file";
            return false;
        }
        
        // Split SQL into individual statements
        $statements = explode(';', $sql);
        
        foreach ($statements as $statement) {
            $statement = trim($statement);
            if (!empty($statement)) {
                $pdo->exec($statement);
            }
        }
        
        $success[] = "Database and tables created successfully";
        return true;
        
    } catch (PDOException $e) {
        $errors[] = "Database error: " . $e->getMessage();
        return false;
    }
}

// Check file permissions
function checkPermissions() {
    global $errors, $success;
    
    $files_to_check = [
        'config.php',
        'index.php',
        'api.php',
        'reports.php',
        'assets/css/style.css',
        'assets/js/script.js'
    ];
    
    $all_readable = true;
    
    foreach ($files_to_check as $file) {
        if (!is_readable($file)) {
            $errors[] = "File not readable: $file";
            $all_readable = false;
        }
    }
    
    if ($all_readable) {
        $success[] = "All files are readable";
    }
    
    return $all_readable;
}

// Run setup if requested
if (isset($_POST['run_setup'])) {
    $xampp_status = checkXAMPP();
    
    if (!$xampp_status['apache']) {
        $errors[] = "Apache is not running. Please start Apache in XAMPP Control Panel.";
    }
    
    if (!$xampp_status['mysql']) {
        $errors[] = "MySQL is not running. Please start MySQL in XAMPP Control Panel.";
    }
    
    if ($xampp_status['apache'] && $xampp_status['mysql']) {
        checkPermissions();
        setupDatabase();
        
        if (empty($errors)) {
            $success[] = "Setup completed successfully! You can now access the Driver Tracking System.";
        }
    }
}

$xampp_status = checkXAMPP();
?>
<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Driver Tracking System - Setup</title>
    <style>
        body {
            font-family: 'Segoe UI', Tahoma, Geneva, Verdana, sans-serif;
            max-width: 800px;
            margin: 0 auto;
            padding: 20px;
            background: #f8fafc;
        }
        .container {
            background: white;
            padding: 30px;
            border-radius: 10px;
            box-shadow: 0 4px 6px rgba(0, 0, 0, 0.1);
        }
        h1 {
            color: #2563eb;
            text-align: center;
            margin-bottom: 30px;
        }
        .status-grid {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 20px;
            margin-bottom: 30px;
        }
        .status-card {
            padding: 20px;
            border-radius: 8px;
            text-align: center;
        }
        .status-running {
            background: #d1fae5;
            border: 2px solid #10b981;
            color: #065f46;
        }
        .status-stopped {
            background: #fee2e2;
            border: 2px solid #ef4444;
            color: #991b1b;
        }
        .messages {
            margin-bottom: 20px;
        }
        .error {
            background: #fee2e2;
            border: 1px solid #ef4444;
            color: #991b1b;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .success {
            background: #d1fae5;
            border: 1px solid #10b981;
            color: #065f46;
            padding: 10px;
            border-radius: 5px;
            margin-bottom: 10px;
        }
        .btn {
            background: #2563eb;
            color: white;
            padding: 15px 30px;
            border: none;
            border-radius: 5px;
            font-size: 16px;
            cursor: pointer;
            width: 100%;
            margin-bottom: 20px;
        }
        .btn:hover {
            background: #1d4ed8;
        }
        .btn:disabled {
            background: #9ca3af;
            cursor: not-allowed;
        }
        .info {
            background: #e0f2fe;
            border: 1px solid #0284c7;
            color: #0c4a6e;
            padding: 15px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .checklist {
            background: #f8fafc;
            padding: 20px;
            border-radius: 5px;
            margin-bottom: 20px;
        }
        .checklist h3 {
            margin-top: 0;
            color: #374151;
        }
        .checklist ul {
            margin: 0;
            padding-left: 20px;
        }
        .checklist li {
            margin-bottom: 5px;
        }
    </style>
</head>
<body>
    <div class="container">
        <h1>🚗 Driver Tracking System Setup</h1>
        
        <div class="info">
            <strong>Welcome!</strong> This setup script will help you configure the Driver Tracking System for XAMPP.
        </div>
        
        <div class="checklist">
            <h3>Pre-Setup Checklist:</h3>
            <ul>
                <li>✅ XAMPP is installed</li>
                <li>✅ Files are copied to <code>C:\xampp\htdocs\DriverLog\</code></li>
                <li>✅ XAMPP Control Panel is open</li>
            </ul>
        </div>
        
        <h3>Service Status:</h3>
        <div class="status-grid">
            <div class="status-card <?php echo $xampp_status['apache'] ? 'status-running' : 'status-stopped'; ?>">
                <h4>Apache Web Server</h4>
                <p><?php echo $xampp_status['apache'] ? '✅ Running' : '❌ Stopped'; ?></p>
            </div>
            <div class="status-card <?php echo $xampp_status['mysql'] ? 'status-running' : 'status-stopped'; ?>">
                <h4>MySQL Database</h4>
                <p><?php echo $xampp_status['mysql'] ? '✅ Running' : '❌ Stopped'; ?></p>
            </div>
        </div>
        
        <div class="messages">
            <?php foreach ($errors as $error): ?>
                <div class="error">❌ <?php echo htmlspecialchars($error); ?></div>
            <?php endforeach; ?>
            
            <?php foreach ($success as $msg): ?>
                <div class="success">✅ <?php echo htmlspecialchars($msg); ?></div>
            <?php endforeach; ?>
        </div>
        
        <form method="post">
            <button type="submit" name="run_setup" class="btn" 
                    <?php echo (!$xampp_status['apache'] || !$xampp_status['mysql']) ? 'disabled' : ''; ?>>
                🚀 Run Setup
            </button>
        </form>
        
        <?php if (!$xampp_status['apache'] || !$xampp_status['mysql']): ?>
            <div class="error">
                <strong>Action Required:</strong>
                <ol>
                    <li>Open XAMPP Control Panel</li>
                    <li>Click "Start" next to Apache (if not running)</li>
                    <li>Click "Start" next to MySQL (if not running)</li>
                    <li>Refresh this page</li>
                </ol>
            </div>
        <?php endif; ?>
        
        <?php if (empty($errors) && !empty($success) && isset($_POST['run_setup'])): ?>
            <div class="success">
                <h3>🎉 Setup Complete!</h3>
                <p>Your Driver Tracking System is ready to use.</p>
                <p><strong>Next Steps:</strong></p>
                <ol>
                    <li><a href="index.php" target="_blank">Open the Dashboard</a></li>
                    <li>Add your drivers in the database (or use the sample data)</li>
                    <li>Start tracking trips!</li>
                </ol>
            </div>
        <?php endif; ?>
        
        <div class="info">
            <strong>Need Help?</strong> Check the <code>README.md</code> file for detailed installation instructions and troubleshooting.
        </div>
    </div>
</body>
</html>
