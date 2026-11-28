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
        case 'add':
            $input = json_decode(file_get_contents('php://input'), true);
            $recipe_id = $input['recipe_id'] ?? 0;
            $comment = trim($input['comment'] ?? '');
            $parent_id = $input['parent_id'] ?? null;
            if (empty($comment)) sendResponse(false, 'Comment cannot be empty');
            $stmt = $db->prepare("INSERT INTO recipe_comments (user_id, recipe_id, comment, parent_id) VALUES (?, ?, ?, ?)");
            $stmt->execute([$user_id, $recipe_id, $comment, $parent_id]);
            sendResponse(true, 'Comment added');
            break;
            
        case 'get':
            $recipe_id = $_GET['recipe_id'] ?? 0;
            $stmt = $db->prepare("SELECT c.*, u.username, u.full_name FROM recipe_comments c JOIN users u ON c.user_id = u.id WHERE c.recipe_id = ? AND c.parent_id IS NULL ORDER BY c.created_at DESC");
            $stmt->execute([$recipe_id]);
            $comments = $stmt->fetchAll();
            foreach ($comments as &$c) {
                $stmt = $db->prepare("SELECT c.*, u.username, u.full_name FROM recipe_comments c JOIN users u ON c.user_id = u.id WHERE c.parent_id = ? ORDER BY c.created_at ASC");
                $stmt->execute([$c['id']]);
                $c['replies'] = $stmt->fetchAll();
            }
            sendResponse(true, '', ['comments' => $comments]);
            break;
            
        case 'delete':
            $input = json_decode(file_get_contents('php://input'), true);
            $comment_id = $input['comment_id'] ?? 0;
            $stmt = $db->prepare("DELETE FROM recipe_comments WHERE id = ? AND user_id = ?");
            $stmt->execute([$comment_id, $user_id]);
            sendResponse(true, 'Comment deleted');
            break;
            
        default:
            sendResponse(false, 'Invalid action');
            break;
    }
} catch (Exception $e) {
    sendResponse(false, 'Server error');
}
?>