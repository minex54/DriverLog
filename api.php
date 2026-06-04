<?php
require_once 'config.php';
require_once 'auth.php';

header('Content-Type: application/json');

$auth = new Auth();
$user = $auth->isAuthenticated();

if (!$user) {
    echo json_encode(['success' => false, 'message' => 'Not authenticated']);
    exit;
}

$db = new Database();
$action = isset($_POST['action']) ? $_POST['action'] : (isset($_GET['action']) ? $_GET['action'] : '');

switch ($action) {
    case 'add_trip':
        addTrip();
        break;
    case 'return_driver':
        returnDriver();
        break;
    case 'get_driver_status':
        getDriverStatus();
        break;
    case 'get_available_drivers':
        getAvailableDrivers();
        break;
    case 'get_recent_activity':
        getRecentActivity();
        break;
    case 'change_password':
        changePassword();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function addTrip() {
    global $db, $user;
    
    $driver_id = isset($_POST['driver_id']) ? $_POST['driver_id'] : '';
    $destination = isset($_POST['destination']) ? $_POST['destination'] : '';
    $time_out = isset($_POST['time_out']) ? $_POST['time_out'] : '';
    $notes = isset($_POST['notes']) ? $_POST['notes'] : '';
    
    if (empty($driver_id) || empty($destination) || empty($time_out)) {
        echo json_encode(['success' => false, 'message' => 'Missing required fields']);
        return;
    }
    
    try {
        // Start transaction
        $db->query("START TRANSACTION");
        $db->execute();
        
        // Add trip
        $db->query("INSERT INTO trips (driver_id, destination, time_out, notes, created_by) VALUES (:driver_id, :destination, :time_out, :notes, :created_by)");
        $db->bind(':driver_id', $driver_id);
        $db->bind(':destination', $destination);
        $db->bind(':time_out', $time_out);
        $db->bind(':notes', $notes);
        $db->bind(':created_by', $user['id']);
        $db->execute();
        
        // Update driver status
        $db->query("UPDATE drivers SET status = 'out' WHERE id = :driver_id");
        $db->bind(':driver_id', $driver_id);
        $db->execute();
        
        // Commit transaction
        $db->query("COMMIT");
        $db->execute();
        
        echo json_encode(['success' => true, 'message' => 'Trip added successfully']);
    } catch (Exception $e) {
        $db->query("ROLLBACK");
        $db->execute();
        echo json_encode(['success' => false, 'message' => 'Error adding trip: ' . $e->getMessage()]);
    }
}

function returnDriver() {
    global $db, $user, $auth;
    
    $trip_id = isset($_POST['trip_id']) ? $_POST['trip_id'] : '';
    $driver_id = isset($_POST['driver_id']) ? $_POST['driver_id'] : '';
    
    if (empty($trip_id) || empty($driver_id)) {
        echo json_encode(['success' => false, 'message' => 'Missing trip or driver ID']);
        return;
    }
    
    try {
        // Check permission
        $db->query("SELECT created_by FROM trips WHERE id = :trip_id");
        $db->bind(':trip_id', $trip_id);
        $trip = $db->single();
        
        if (!$auth->isAdmin($user) && $trip['created_by'] != $user['id']) {
            echo json_encode(['success' => false, 'message' => 'Only the person who added this trip can return the driver']);
            return;
        }
        
        // Start transaction
        $db->query("START TRANSACTION");
        $db->execute();
        
        // Update trip with return time
        $db->query("UPDATE trips SET time_in = NOW() WHERE id = :trip_id");
        $db->bind(':trip_id', $trip_id);
        $db->execute();
        
        // Update driver status
        $db->query("UPDATE drivers SET status = 'available' WHERE id = :driver_id");
        $db->bind(':driver_id', $driver_id);
        $db->execute();
        
        // Commit transaction
        $db->query("COMMIT");
        $db->execute();
        
        echo json_encode(['success' => true, 'message' => 'Driver returned successfully']);
    } catch (Exception $e) {
        $db->query("ROLLBACK");
        $db->execute();
        echo json_encode(['success' => false, 'message' => 'Error returning driver: ' . $e->getMessage()]);
    }
}

function getDriverStatus() {
    global $db;
    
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
    
    // Format time_out for display
    foreach ($drivers as &$driver) {
        if ($driver['status'] == 'available' && $isHoliday) {
            $driver['status'] = 'unavailable';
        }
        
        if ($driver['time_out']) {
            $driver['time_out_formatted'] = formatTime($driver['time_out']);
            $driver['time_ago'] = timeAgo($driver['time_out']);
        }
    }
    
    echo json_encode(['success' => true, 'drivers' => $drivers]);
}

function getAvailableDrivers() {
    global $db;
    
    if (isWeekendOrHoliday()) {
        echo json_encode(['success' => true, 'drivers' => []]);
        return;
    }
    
    $db->query("SELECT id, name FROM drivers WHERE status = 'available' ORDER BY name");
    $drivers = $db->resultset();
    
    echo json_encode(['success' => true, 'drivers' => $drivers]);
}

function getRecentActivity() {
    global $db;
    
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
    
    // Format times for display
    foreach ($recent_trips as &$trip) {
        $trip['time_out_formatted'] = formatTime($trip['time_out']);
        $trip['time_in_formatted'] = formatTime($trip['time_in']);
        $trip['date_formatted'] = formatDate($trip['time_in']);
    }
    
    echo json_encode(['success' => true, 'recent_trips' => $recent_trips]);
}

function changePassword() {
    require_once 'auth.php';
    
    $auth = new Auth();
    $user = $auth->isAuthenticated();
    
    if (!$user) {
        echo json_encode(['success' => false, 'message' => 'Not authenticated']);
        return;
    }
    
    $currentPassword = isset($_POST['current_password']) ? $_POST['current_password'] : '';
    $newPassword = isset($_POST['new_password']) ? $_POST['new_password'] : '';
    
    if (empty($currentPassword) || empty($newPassword)) {
        echo json_encode(['success' => false, 'message' => 'All fields are required']);
        return;
    }
    
    if (strlen($newPassword) < 6) {
        echo json_encode(['success' => false, 'message' => 'New password must be at least 6 characters long']);
        return;
    }
    
    $result = $auth->changePassword($user['id'], $currentPassword, $newPassword);
    echo json_encode($result);
}
?>
