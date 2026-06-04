<?php
// Database configuration for XAMPP (Example Template)
define('DB_HOST', 'localhost');
define('DB_USER', 'root');
define('DB_PASS', 'YOUR_DATABASE_PASSWORD');
define('DB_NAME', 'driverlog');

// Application settings
define('APP_NAME', 'Driver Tracking System');
define('APP_VERSION', '1.0');

// Microsoft Azure AD Authentication Configuration
// Please fill these in after creating an App Registration in Azure AD
define('MS_CLIENT_ID', 'YOUR_AZURE_CLIENT_ID');
define('MS_CLIENT_SECRET', 'YOUR_AZURE_CLIENT_SECRET');
define('MS_TENANT_ID', 'YOUR_AZURE_TENANT_ID');
define('MS_REDIRECT_URI', 'http://localhost/DriverLog/ms_auth.php'); // Update this to match your domain when deploying

// Timezone
date_default_timezone_set('Africa/Johannesburg');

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
            PDO::ATTR_PERSISTENT => true,
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC
        );

        try {
            $this->dbh = new PDO($dsn, $this->user, $this->pass, $options);
        } catch(PDOException $e) {
            $this->error = $e->getMessage();
            die("Database connection failed: " . $this->error);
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

// Format date and time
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
?>
