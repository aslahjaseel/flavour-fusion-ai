<?php
session_start();
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);
$theme = $data['theme_preference'] ?? 'auto';

// Validate theme value
$allowed_themes = ['light', 'dark', 'auto'];
if (!in_array($theme, $allowed_themes)) {
    echo json_encode(['success' => false, 'message' => 'Invalid theme preference']);
    exit();
}

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Check if theme_preference column exists, if not create it
    $stmt = $db->query("SHOW COLUMNS FROM users LIKE 'theme_preference'");
    if (!$stmt->fetch()) {
        $db->exec("ALTER TABLE users ADD COLUMN theme_preference ENUM('light', 'dark', 'auto') DEFAULT 'auto'");
    }
    
    // Update user's theme preference
    $stmt = $db->prepare("UPDATE users SET theme_preference = ? WHERE id = ?");
    $stmt->execute([$theme, $user_id]);
    
    echo json_encode([
        'success' => true,
        'message' => 'Theme preference saved',
        'theme' => $theme
    ]);
    
} catch (PDOException $e) {
    echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
}
?>