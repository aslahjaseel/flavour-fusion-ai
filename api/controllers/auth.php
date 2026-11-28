<?php
require_once __DIR__ . '/../models/User.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$userModel = new User();

try {
    switch ($action) {
        case 'register':
            handleRegister();
            break;
            
        case 'login':
            handleLogin();
            break;
            
        case 'logout':
            handleLogout();
            break;
            
        case 'profile':
            handleProfile();
            break;
            
        case 'update_profile':
            handleUpdateProfile();
            break;
            
        case 'change_password':
            handleChangePassword();
            break;
            
        default:
            throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function handleRegister() {
    global $userModel;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['username']) || empty($data['email']) || empty($data['password'])) {
        throw new Exception("All fields are required");
    }
    
    // Validate email
    if (!filter_var($data['email'], FILTER_VALIDATE_EMAIL)) {
        throw new Exception("Invalid email address");
    }
    
    // Validate password strength
    if (strlen($data['password']) < 6) {
        throw new Exception("Password must be at least 6 characters long");
    }
    
    $user = $userModel->create([
        'username' => $data['username'],
        'email' => $data['email'],
        'password' => $data['password'],
        'full_name' => $data['full_name'] ?? null
    ]);
    
    // Auto-login after registration
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Registration successful',
        'user' => $user
    ]);
}

function handleLogin() {
    global $userModel;
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['username']) || empty($data['password'])) {
        throw new Exception("Username and password are required");
    }
    
    $user = $userModel->login($data['username'], $data['password']);
    
    // Set session
    $_SESSION['user_id'] = $user['id'];
    $_SESSION['username'] = $user['username'];
    $_SESSION['email'] = $user['email'];
    
    echo json_encode([
        'success' => true,
        'message' => 'Login successful',
        'user' => $user
    ]);
}

function handleLogout() {
    session_destroy();
    session_start();
    
    echo json_encode([
        'success' => true,
        'message' => 'Logged out successfully'
    ]);
}

function handleProfile() {
    global $userModel;
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Not authenticated");
    }
    
    $user = $userModel->getById($_SESSION['user_id']);
    
    echo json_encode([
        'success' => true,
        'user' => $user
    ]);
}

function handleUpdateProfile() {
    global $userModel;
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Not authenticated");
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Update profile
    $user = $userModel->updateProfile($_SESSION['user_id'], $data);
    
    // Update session if username changed
    if (isset($data['username'])) {
        $_SESSION['username'] = $data['username'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully',
        'user' => $user
    ]);
}

function handleChangePassword() {
    global $userModel;
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Not authenticated");
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['current_password']) || empty($data['new_password'])) {
        throw new Exception("Both current and new password are required");
    }
    
    if (strlen($data['new_password']) < 6) {
        throw new Exception("New password must be at least 6 characters long");
    }
    
    $userModel->changePassword(
        $_SESSION['user_id'],
        $data['current_password'],
        $data['new_password']
    );
    
    echo json_encode([
        'success' => true,
        'message' => 'Password changed successfully'
    ]);
}
?>