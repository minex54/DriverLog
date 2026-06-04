<?php
require_once 'auth.php';

$auth = new Auth();
$auth->logout();

// Return success response for AJAX calls
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    header('Content-Type: application/json');
    echo json_encode(['success' => true]);
    exit;
}

// Redirect to login for direct access
header('Location: login.php');
exit;
?>
