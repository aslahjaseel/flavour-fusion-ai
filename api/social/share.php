<?php
error_reporting(0);
header('Content-Type: application/json');

session_start();
require_once '../../includes/functions.php';

function sendResponse($success, $message = '', $data = []) {
    echo json_encode(array_merge(['success' => $success, 'message' => $message], $data));
    exit();
}

if (!isset($_SESSION['user_id'])) {
    sendResponse(false, 'Please login');
}

$user_id = $_SESSION['user_id'];
$action = $_GET['action'] ?? '';
$db = getDBConnection();

try {
    switch ($action) {
        case 'track':
            $input = json_decode(file_get_contents('php://input'), true);
            $recipe_id = $input['recipe_id'] ?? 0;
            $platform = $input['platform'] ?? 'copy';
            $stmt = $db->prepare("INSERT INTO recipe_shares (user_id, recipe_id, platform) VALUES (?, ?, ?)");
            $stmt->execute([$user_id, $recipe_id, $platform]);
            sendResponse(true, 'Share tracked');
            break;
            
        default:
            sendResponse(false, 'Invalid action');
            break;
    }
} catch (Exception $e) {
    sendResponse(false, 'Server error');
}
?>