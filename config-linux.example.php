<?php
// Database configuration for Linux deployment (Example Template)
define('DB_HOST', 'localhost');
define('DB_USER', 'driverlog_user');  // Changed from 'root' for security
define('DB_PASS', 'YOUR_LINUX_DATABASE_PASSWORD');  // Set your secure password
define('DB_NAME', 'driver_tracking');

// Application settings
define('APP_NAME', 'Alliance Insurance Driver Tracking System');
define('APP_VERSION', '1.0');

// Microsoft Azure AD Authentication Configuration
// Please fill these in after creating an App Registration in Azure AD
define('MS_CLIENT_ID', 'YOUR_AZURE_CLIENT_ID');
define('MS_CLIENT_SECRET', 'YOUR_AZURE_CLIENT_SECRET');
define('MS_TENANT_ID', 'YOUR_AZURE_TENANT_ID');
define('MS_REDIRECT_URI', 'http://localhost/DriverLog/ms_auth.php'); // Update this to match your domain when deploying

// Timezone
date_default_timezone_set('Africa/Johannesburg');

// Linux-specific paths
define('UPLOAD_PATH', '/var/www/html/DriverLog/uploads/');
define('LOG_PATH', '/var/log/driverlog/');
define('BACKUP_PATH', '/var/backups/driverlog/');

// Security settings for production
define('SECURE_COOKIES', true);
define('SESSION_TIMEOUT', 3600); // 1 hour
define('MAX_LOGIN_ATTEMPTS', 5);

// Database connection class
class Database {
    private $host = DB_HOST;
    private $user = DB_USER;
    private $pass = DB_PASS;
    private $dbname = DB_NAME;
    private $dbh;
    private $error;

    public function __construct() {
        $dsn = 'mysql:host=' . $this->host . ';dbname=' . $this->dbname . ';charset=utf8mb4';
        $options = array(
            PDO::ATTR_PERSISTENT => false,  // Changed for production
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
            PDO::ATTR_EMULATE_PREPARES => false,  // Added for security
            PDO::MYSQL_ATTR_SSL_VERIFY_SERVER_CERT => false
        );

        try {
            $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            // Log error instead of displaying it
            error_log("Database connection failed: " . $this->error);
            die("Database connection failed. Please contact administrator.");
        }
    }

    public function query($query) {
        $this->stmt = $this->dbh->prepare($query);
    }

    public function bind($param, $value, $type = null) {
        if (is_null($type)) {
            switch (true) {
                case is_int($value):
                    $type = PDO::PARAM_INT;
                    break;
                case is_bool($value):
                    $type = PDO::PARAM_BOOL;
                    break;
                case is_null($value):
                    $type = PDO::PARAM_NULL;
                    break;
                default:
                    $type = PDO::PARAM_STR;
            }
        }
        $this->stmt->bindValue($param, $value, $type);
    }

    public function execute() {
        return $this->stmt->execute();
    }

    public function resultset() {
        $this->execute();
        return $this->stmt->fetchAll();
    }

    public function single() {
        $this->execute();
        return $this->stmt->fetch();
    }

    public function rowCount() {
        return $this->stmt->rowCount();
    }

    public function lastInsertId() {
        return $this->dbh->lastInsertId();
    }
}

// Helper functions
function formatTime($datetime) {
    if (!$datetime) return '';
    return date('H:i', strtotime($datetime));
}

function formatDate($datetime) {
    if (!$datetime) return '';
    return date('Y-m-d', strtotime($datetime));
}

function formatDateTime($datetime) {
    if (!$datetime) return '';
    return date('Y-m-d H:i', strtotime($datetime));
}

function timeAgo($datetime) {
    if (!$datetime) return '';
    $time = time() - strtotime($datetime);
    
    if ($time < 60) return 'Just now';
    if ($time < 3600) return floor($time/60) . ' min ago';
    if ($time < 86400) return floor($time/3600) . ' hr ago';
    return floor($time/86400) . ' day(s) ago';
}

function isWeekendOrHoliday($date = null) {
    if (!$date) $date = time();
    else if (is_string($date)) $date = strtotime($date);
    
    // Check if weekend (0 = Sunday, 6 = Saturday)
    $dayOfWeek = date('w', $date);
    if ($dayOfWeek == 0 || $dayOfWeek == 6) {
        return true;
    }
    
    // Define Zimbabwean public holidays (format: MM-DD)
    // Note: Easter, Heroes' Day, and Defense Forces Day change dates yearly and are not included in this fixed list
    $holidays = [
        '01-01', // New Year's Day
        '02-21', // Robert Gabriel Mugabe National Youth Day
        '04-18', // Independence Day
        '05-01', // Workers' Day
        '05-25', // Africa Day
        '12-22', // Unity Day
        '12-25', // Christmas Day
        '12-26', // Boxing Day
    ];
    
    $currentDate = date('m-d', $date);
    if (in_array($currentDate, $holidays)) {
        return true;
    }
    
    return false;
}

// Linux-specific security functions
function sanitizePath($path) {
    return realpath($path);
}

function logSecurityEvent($event, $details = '') {
    $logFile = LOG_PATH . 'security.log';
    $timestamp = date('Y-m-d H:i:s');
    $ip = isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : 'unknown';
    $logEntry = "[$timestamp] IP: $ip | Event: $event | Details: $details\n";
    
    if (!file_exists(dirname($logFile))) {
        mkdir(dirname($logFile), 0755, true);
    }
    
    file_put_contents($logFile, $logEntry, FILE_APPEND | LOCK_EX);
}
?>
