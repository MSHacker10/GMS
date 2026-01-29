<?php
require_once '../config/database.php';

header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST, GET');
header('Access-Control-Allow-Headers: Content-Type');

$method = $_SERVER['REQUEST_METHOD'];
$action = $_GET['action'] ?? '';

// Login
if ($method === 'POST' && $action === 'login') {
    $data = json_decode(file_get_contents('php://input'), true);
    
    $username = $data['username'] ?? '';
    $password = $data['password'] ?? '';
    
    if (empty($username) || empty($password)) {
        sendError('Username and password are required');
    }
    
    $conn = getDBConnection();
    if (!$conn) {
        sendError('Database connection failed', 500);
    }
    
    $stmt = $conn->prepare("SELECT id, username, password, full_name FROM users WHERE username = ?");
    $stmt->bind_param("s", $username);
    $stmt->execute();
    $result = $stmt->get_result();
    
    if ($result->num_rows === 0) {
        sendError('Invalid username or password', 401);
    }
    
    $user = $result->fetch_assoc();
    
    // Verify password
    if (!password_verify($password, $user['password'])) {
        sendError('Invalid username or password', 401);
    }
    
    // Set session
    $_SESSION['admin_id'] = $user['id'];
    $_SESSION['admin_username'] = $user['username'];
    $_SESSION['admin_name'] = $user['full_name'];
    
    sendSuccess([
        'id' => $user['id'],
        'username' => $user['username'],
        'full_name' => $user['full_name']
    ], 'Login successful');
    
    $stmt->close();
    $conn->close();
}

// Logout
if ($method === 'POST' && $action === 'logout') {
    session_destroy();
    sendSuccess([], 'Logout successful');
}

// Check session
if ($method === 'GET' && $action === 'check') {
    if (isLoggedIn()) {
        sendSuccess([
            'id' => $_SESSION['admin_id'],
            'username' => $_SESSION['admin_username'],
            'full_name' => $_SESSION['admin_name']
        ], 'Session active');
    } else {
        sendError('Not logged in', 401);
    }
}

sendError('Invalid request', 400);
?>
