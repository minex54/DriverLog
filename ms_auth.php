<?php
require_once 'config.php';
require_once 'auth.php';

session_start();

$auth = new Auth();

// Check if already logged in
if ($auth->isAuthenticated()) {
    header('Location: index.php');
    exit;
}

// Ensure configuration is set
if (MS_CLIENT_ID === 'YOUR_MS_CLIENT_ID' || MS_CLIENT_SECRET === 'YOUR_MS_CLIENT_SECRET' || MS_TENANT_ID === 'YOUR_MS_TENANT_ID') {
    die('Microsoft Authentication is not configured. Please update config.php with your Azure AD App Registration details.');
}

$action = isset($_GET['action']) ? $_GET['action'] : '';

if ($action === 'login') {
    // Generate state for CSRF protection
    if (function_exists('random_bytes')) {
        $state = bin2hex(random_bytes(16));
    } elseif (function_exists('openssl_random_pseudo_bytes')) {
        $state = bin2hex(openssl_random_pseudo_bytes(16));
    } else {
        $state = md5(uniqid(mt_rand(), true));
    }
    $_SESSION['ms_oauth_state'] = $state;

    // Microsoft Authorization Endpoint
    $authUrl = "https://login.microsoftonline.com/" . MS_TENANT_ID . "/oauth2/v2.0/authorize";
    
    // Authorization parameters
    $params = [
        'client_id' => MS_CLIENT_ID,
        'response_type' => 'code',
        'redirect_uri' => MS_REDIRECT_URI,
        'response_mode' => 'query',
        'scope' => 'openid profile email User.Read',
        'state' => $state,
        'prompt' => 'select_account'
    ];
    
    $redirectUrl = $authUrl . '?' . http_build_query($params);
    header('Location: ' . $redirectUrl);
    exit;
}

// Handle callback
if (isset($_GET['code'])) {
    // Verify state
    $state = isset($_GET['state']) ? $_GET['state'] : '';
    $savedState = isset($_SESSION['ms_oauth_state']) ? $_SESSION['ms_oauth_state'] : '';
    
    if (empty($state) || $state !== $savedState) {
        die('Invalid state. Potential CSRF attack.');
    }
    
    // Clear state
    unset($_SESSION['ms_oauth_state']);
    
    $code = $_GET['code'];
    
    // Token Endpoint
    $tokenUrl = "https://login.microsoftonline.com/" . MS_TENANT_ID . "/oauth2/v2.0/token";
    
    $postData = [
        'client_id' => MS_CLIENT_ID,
        'client_secret' => MS_CLIENT_SECRET,
        'code' => $code,
        'redirect_uri' => MS_REDIRECT_URI,
        'grant_type' => 'authorization_code'
    ];
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $tokenUrl);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, http_build_query($postData));
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($httpCode !== 200) {
        die('Error exchanging code for token. Response: ' . htmlspecialchars($response));
    }
    
    $tokenData = json_decode($response, true);
    $accessToken = $tokenData['access_token'];
    
    // Get user info from Microsoft Graph API
    $graphUrl = "https://graph.microsoft.com/v1.0/me";
    
    $ch = curl_init();
    curl_setopt($ch, CURLOPT_URL, $graphUrl);
    curl_setopt($ch, CURLOPT_HTTPHEADER, [
        'Authorization: Bearer ' . $accessToken,
        'Accept: application/json'
    ]);
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    
    $graphResponse = curl_exec($ch);
    $graphHttpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    curl_close($ch);
    
    if ($graphHttpCode !== 200) {
        die('Error fetching user profile from Microsoft Graph. Response: ' . htmlspecialchars($graphResponse));
    }
    
    $userData = json_decode($graphResponse, true);
    
    // Ensure email is available
    $email = isset($userData['mail']) ? $userData['mail'] : (isset($userData['userPrincipalName']) ? $userData['userPrincipalName'] : '');
    $fullName = isset($userData['displayName']) ? $userData['displayName'] : 'Unknown User';
    
    if (empty($email)) {
        die('Could not retrieve email address from Microsoft Account.');
    }
    
    // Login or Create user
    $result = $auth->loginWithMicrosoft($email, $fullName);
    
    if ($result['success']) {
        header('Location: index.php');
        exit;
    } else {
        die('Login failed: ' . htmlspecialchars($result['message']));
    }
}

// If there's an error from Microsoft
if (isset($_GET['error'])) {
    $errorDescription = isset($_GET['error_description']) ? $_GET['error_description'] : 'Unknown error';
    die('Microsoft Authentication Error: ' . htmlspecialchars($errorDescription));
}

// Direct access without parameters
header('Location: login.php');
exit;
