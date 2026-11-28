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
        case 'toggle':
            $input = json_decode(file_get_contents('php://input'), true);
            $recipe_id = $input['recipe_id'] ?? 0;
            $stmt = $db->prepare("SELECT id FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
            $stmt->execute([$user_id, $recipe_id]);
            if ($stmt->fetch()) {
                $stmt = $db->prepare("DELETE FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
                $stmt->execute([$user_id, $recipe_id]);
                $liked = false;
            } else {
                $stmt = $db->prepare("INSERT INTO recipe_likes (user_id, recipe_id) VALUES (?, ?)");
                $stmt->execute([$user_id, $recipe_id]);
                $liked = true;
            }
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM recipe_likes WHERE recipe_id = ?");
            $stmt->execute([$recipe_id]);
            $count = $stmt->fetch()['count'];
            sendResponse(true, '', ['liked' => $liked, 'count' => $count]);
            break;
            
        case 'get-count':
            $recipe_id = $_GET['recipe_id'] ?? 0;
            $stmt = $db->prepare("SELECT COUNT(*) as count FROM recipe_likes WHERE recipe_id = ?");
            $stmt->execute([$recipe_id]);
            sendResponse(true, '', ['count' => $stmt->fetch()['count']]);
            break;
            
        case 'check':
            $recipe_id = $_GET['recipe_id'] ?? 0;
            $stmt = $db->prepare("SELECT id FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
            $stmt->execute([$user_id, $recipe_id]);
            sendResponse(true, '', ['liked' => $stmt->fetch() ? true : false]);
            break;
            
        default:
            sendResponse(false, 'Invalid action');
            break;
    }
} catch (Exception $e) {
    sendResponse(false, 'Server error');
}
?>