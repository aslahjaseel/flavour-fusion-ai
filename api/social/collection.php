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
        case 'get-collections':
            $stmt = $db->prepare("SELECT c.*, COUNT(cr.recipe_id) as recipe_count FROM recipe_collections c LEFT JOIN collection_recipes cr ON c.id = cr.collection_id WHERE c.user_id = ? GROUP BY c.id ORDER BY c.created_at DESC");
            $stmt->execute([$user_id]);
            sendResponse(true, '', ['collections' => $stmt->fetchAll()]);
            break;
            
        case 'create':
            $input = json_decode(file_get_contents('php://input'), true);
            $name = trim($input['name'] ?? '');
            if (empty($name)) sendResponse(false, 'Collection name required');
            $stmt = $db->prepare("INSERT INTO recipe_collections (user_id, name, is_private) VALUES (?, ?, 0)");
            $stmt->execute([$user_id, $name]);
            sendResponse(true, 'Collection created', ['collection_id' => $db->lastInsertId()]);
            break;
            
        case 'add-recipe':
            $input = json_decode(file_get_contents('php://input'), true);
            $collection_id = $input['collection_id'] ?? 0;
            $recipe_id = $input['recipe_id'] ?? 0;
            $stmt = $db->prepare("SELECT id FROM recipe_collections WHERE id = ? AND user_id = ?");
            $stmt->execute([$collection_id, $user_id]);
            if (!$stmt->fetch()) sendResponse(false, 'Collection not found');
            $stmt = $db->prepare("INSERT IGNORE INTO collection_recipes (collection_id, recipe_id) VALUES (?, ?)");
            $stmt->execute([$collection_id, $recipe_id]);
            sendResponse(true, 'Recipe added to collection');
            break;
            
        default:
            sendResponse(false, 'Invalid action');
            break;
    }
} catch (Exception $e) {
    sendResponse(false, 'Server error: ' . $e->getMessage());
}
?>