<?php
require_once 'config.php';

class Auth {
    private $db;
    
    public function __construct() {
        $this->db = new Database();
    }
    
    // Login user
    public function login($username, $password) {
        try {
            // Get user by username or email
            $this->db->query("SELECT * FROM users WHERE (username = :username OR email = :username) AND status = 'active'");
            $this->db->bind(':username', $username);
            $user = $this->db->single();
            
            if ($user && password_verify($password, $user['password_hash'])) {
                // Create session
                $sessionToken = $this->generateSessionToken();
                $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
                
                // Store session in database
                $this->db->query("INSERT INTO user_sessions (user_id, session_token, expires_at, ip_address, user_agent) 
                                 VALUES (:user_id, :token, :expires, :ip, :agent)");
                $this->db->bind(':user_id', $user['id']);
                $this->db->bind(':token', $sessionToken);
                $this->db->bind(':expires', $expiresAt);
                $this->db->bind(':ip', isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
                $this->db->bind(':agent', isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '');
                $this->db->execute();
                
                // Update last login
                $this->db->query("UPDATE users SET last_login = NOW() WHERE id = :id");
                $this->db->bind(':id', $user['id']);
                $this->db->execute();
                
                // Set session cookie (expires when browser closes)
                setcookie('session_token', $sessionToken, 0, '/', '', false, true);
                
                // Log activity
                $this->logActivity($user['id'], 'login', 'User logged in successfully');
                
                return ['success' => true, 'user' => $user];
            }
            
            return ['success' => false, 'message' => 'Invalid credentials'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Login error: ' . $e->getMessage()];
        }
    }
    
    // Login user with Microsoft Account
    public function loginWithMicrosoft($email, $fullName) {
        try {
            // Check if user exists by email
            $this->db->query("SELECT * FROM users WHERE email = :email");
            $this->db->bind(':email', $email);
            $user = $this->db->single();
            
            if (!$user) {
                // User doesn't exist, auto-create them
                // We'll generate a random password since they use Microsoft to login
                if (function_exists('random_bytes')) {
                    $randomPassword = bin2hex(random_bytes(10));
                } elseif (function_exists('openssl_random_pseudo_bytes')) {
                    $randomPassword = bin2hex(openssl_random_pseudo_bytes(10));
                } else {
                    $randomPassword = substr(md5(uniqid(mt_rand(), true)), 0, 20);
                }
                $username = explode('@', $email)[0] . rand(1000, 9999); // Generate a unique-ish username
                
                $createResult = $this->createUser($username, $email, $randomPassword, $fullName, 'user');
                
                if (!$createResult['success']) {
                    return ['success' => false, 'message' => 'Failed to auto-create user account: ' . $createResult['message']];
                }
                
                // Fetch the newly created user
                $this->db->query("SELECT * FROM users WHERE id = :id");
                $this->db->bind(':id', $createResult['user_id']);
                $user = $this->db->single();
            } else if ($user['status'] !== 'active') {
                return ['success' => false, 'message' => 'Account is deactivated. Please contact an administrator.'];
            }
            
            // Create session
            $sessionToken = $this->generateSessionToken();
            $expiresAt = date('Y-m-d H:i:s', strtotime('+24 hours'));
            
            // Store session in database
            $this->db->query("INSERT INTO user_sessions (user_id, session_token, expires_at, ip_address, user_agent) 
                             VALUES (:user_id, :token, :expires, :ip, :agent)");
            $this->db->bind(':user_id', $user['id']);
            $this->db->bind(':token', $sessionToken);
            $this->db->bind(':expires', $expiresAt);
            $this->db->bind(':ip', isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
            $this->db->bind(':agent', isset($_SERVER['HTTP_USER_AGENT']) ? $_SERVER['HTTP_USER_AGENT'] : '');
            $this->db->execute();
            
            // Update last login
            $this->db->query("UPDATE users SET last_login = NOW() WHERE id = :id");
            $this->db->bind(':id', $user['id']);
            $this->db->execute();
            
            // Set session cookie (expires when browser closes)
            setcookie('session_token', $sessionToken, 0, '/', '', false, true);
            
            // Log activity
            $this->logActivity($user['id'], 'login_microsoft', 'User logged in via Microsoft');
            
            return ['success' => true, 'user' => $user];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Microsoft Login error: ' . $e->getMessage()];
        }
    }
    
    // Check if user is authenticated
    public function isAuthenticated() {
        $sessionToken = isset($_COOKIE['session_token']) ? $_COOKIE['session_token'] : '';
        
        if (empty($sessionToken)) {
            return false;
        }
        
        try {
            $this->db->query("SELECT u.*, s.expires_at 
                             FROM users u 
                             JOIN user_sessions s ON u.id = s.user_id 
                             WHERE s.session_token = :token AND s.expires_at > NOW() AND u.status = 'active'");
            $this->db->bind(':token', $sessionToken);
            $user = $this->db->single();
            
            if ($user) {
                // Extend session
                $this->extendSession($sessionToken);
                return $user;
            }
            
            return false;
        } catch (Exception $e) {
            return false;
        }
    }
    
    // Logout user
    public function logout() {
        $sessionToken = isset($_COOKIE['session_token']) ? $_COOKIE['session_token'] : '';
        
        if ($sessionToken) {
            // Get user for logging
            $user = $this->isAuthenticated();
            
            // Delete session from database
            $this->db->query("DELETE FROM user_sessions WHERE session_token = :token");
            $this->db->bind(':token', $sessionToken);
            $this->db->execute();
            
            // Clear cookie
            setcookie('session_token', '', time() - 3600, '/', '', false, true);
            
            // Log activity
            if ($user) {
                $this->logActivity($user['id'], 'logout', 'User logged out');
            }
        }
        
        return true;
    }
    
    // Check if user has admin role
    public function isAdmin($user = null) {
        if (!$user) {
            $user = $this->isAuthenticated();
        }
        
        return $user && $user['role'] === 'admin';
    }
    
    // Check if user can add trips (admin or reception)
    public function canAddTrips($user = null) {
        if (!$user) {
            $user = $this->isAuthenticated();
        }
        
        return $user && ($user['role'] === 'admin' || $user['role'] === 'reception');
    }
    
    // Change user password
    public function changePassword($userId, $currentPassword, $newPassword) {
        try {
            // Get current user
            $this->db->query("SELECT password_hash FROM users WHERE id = :id");
            $this->db->bind(':id', $userId);
            $user = $this->db->single();
            
            if (!$user) {
                return ['success' => false, 'message' => 'User not found'];
            }
            
            // Verify current password
            if (!password_verify($currentPassword, $user['password_hash'])) {
                return ['success' => false, 'message' => 'Current password is incorrect'];
            }
            
            // Hash new password
            $newPasswordHash = password_hash($newPassword, PASSWORD_DEFAULT);
            
            // Update password
            $this->db->query("UPDATE users SET password_hash = :password WHERE id = :id");
            $this->db->bind(':password', $newPasswordHash);
            $this->db->bind(':id', $userId);
            $this->db->execute();
            
            // Log activity
            $this->logActivity($userId, 'change_password', 'User changed their password');
            
            return ['success' => true, 'message' => 'Password changed successfully'];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error changing password: ' . $e->getMessage()];
        }
    }
    
    // Generate secure session token
    private function generateSessionToken() {
        // PHP 5.x compatible random token generation
        if (function_exists('random_bytes')) {
            // PHP 7+ method
            return bin2hex(random_bytes(32));
        } elseif (function_exists('openssl_random_pseudo_bytes')) {
            // PHP 5.3+ with OpenSSL
            return bin2hex(openssl_random_pseudo_bytes(32));
        } else {
            // Fallback for older PHP versions
            $token = '';
            for ($i = 0; $i < 64; $i++) {
                $token .= dechex(mt_rand(0, 15));
            }
            return $token;
        }
    }
    
    // Extend session expiry
    private function extendSession($sessionToken) {
        $newExpiry = date('Y-m-d H:i:s', strtotime('+24 hours'));
        $this->db->query("UPDATE user_sessions SET expires_at = :expires WHERE session_token = :token");
        $this->db->bind(':expires', $newExpiry);
        $this->db->bind(':token', $sessionToken);
        $this->db->execute();
    }
    
    // Log user activity
    public function logActivity($userId, $action, $description = '') {
        try {
            $this->db->query("INSERT INTO activity_log (user_id, action, description, ip_address) 
                             VALUES (:user_id, :action, :description, :ip)");
            $this->db->bind(':user_id', $userId);
            $this->db->bind(':action', $action);
            $this->db->bind(':description', $description);
            $this->db->bind(':ip', isset($_SERVER['REMOTE_ADDR']) ? $_SERVER['REMOTE_ADDR'] : '');
            $this->db->execute();
        } catch (Exception $e) {
            // Log error but don't break the application
            error_log("Activity logging error: " . $e->getMessage());
        }
    }
    
    // Clean expired sessions
    public function cleanExpiredSessions() {
        $this->db->query("DELETE FROM user_sessions WHERE expires_at < NOW()");
        $this->db->execute();
    }
    
    // Create new user (admin only)
    public function createUser($username, $email, $password, $fullName, $role = 'user') {
        try {
            // Check if username or email already exists
            $this->db->query("SELECT id FROM users WHERE username = :username OR email = :email");
            $this->db->bind(':username', $username);
            $this->db->bind(':email', $email);
            $existing = $this->db->single();
            
            if ($existing) {
                return ['success' => false, 'message' => 'Username or email already exists'];
            }
            
            // Hash password
            $passwordHash = password_hash($password, PASSWORD_DEFAULT);
            
            // Insert user
            $this->db->query("INSERT INTO users (username, email, password_hash, full_name, role) 
                             VALUES (:username, :email, :password, :name, :role)");
            $this->db->bind(':username', $username);
            $this->db->bind(':email', $email);
            $this->db->bind(':password', $passwordHash);
            $this->db->bind(':name', $fullName);
            $this->db->bind(':role', $role);
            $this->db->execute();
            
            $userId = $this->db->lastInsertId();
            
            return ['success' => true, 'user_id' => $userId];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error creating user: ' . $e->getMessage()];
        }
    }
    
    // Update user
    public function updateUser($userId, $data) {
        try {
            $setParts = [];
            $params = [':id' => $userId];
            
            if (isset($data['username'])) {
                $setParts[] = "username = :username";
                $params[':username'] = $data['username'];
            }
            
            if (isset($data['email'])) {
                $setParts[] = "email = :email";
                $params[':email'] = $data['email'];
            }
            
            if (isset($data['full_name'])) {
                $setParts[] = "full_name = :full_name";
                $params[':full_name'] = $data['full_name'];
            }
            
            if (isset($data['role'])) {
                $setParts[] = "role = :role";
                $params[':role'] = $data['role'];
            }
            
            if (isset($data['status'])) {
                $setParts[] = "status = :status";
                $params[':status'] = $data['status'];
            }
            
            if (isset($data['password']) && !empty($data['password'])) {
                $setParts[] = "password_hash = :password";
                $params[':password'] = password_hash($data['password'], PASSWORD_DEFAULT);
            }
            
            if (empty($setParts)) {
                return ['success' => false, 'message' => 'No data to update'];
            }
            
            $sql = "UPDATE users SET " . implode(', ', $setParts) . " WHERE id = :id";
            $this->db->query($sql);
            
            foreach ($params as $param => $value) {
                $this->db->bind($param, $value);
            }
            
            $this->db->execute();
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error updating user: ' . $e->getMessage()];
        }
    }
    
    // Delete user
    public function deleteUser($userId) {
        try {
            $this->db->query("DELETE FROM users WHERE id = :id");
            $this->db->bind(':id', $userId);
            $this->db->execute();
            
            return ['success' => true];
        } catch (Exception $e) {
            return ['success' => false, 'message' => 'Error deleting user: ' . $e->getMessage()];
        }
    }
    
    // Get all users
    public function getAllUsers() {
        $this->db->query("SELECT id, username, email, full_name, role, status, last_login, created_at 
                         FROM users ORDER BY created_at DESC");
        return $this->db->resultset();
    }
    
    // Get user by ID
    public function getUserById($userId) {
        $this->db->query("SELECT id, username, email, full_name, role, status, last_login, created_at 
                         FROM users WHERE id = :id");
        $this->db->bind(':id', $userId);
        return $this->db->single();
    }
}
?>
