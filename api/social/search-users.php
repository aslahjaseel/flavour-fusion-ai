<?php
session_start();
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Authentication required']);
    exit();
}

$user_id = $_SESSION['user_id'];
$query = $_GET['q'] ?? '';

if (strlen($query) < 2) {
    echo json_encode(['success' => true, 'data' => []]);
    exit();
}

$db = getDBConnection();

$stmt = $db->prepare("
    SELECT id, username, full_name, avatar_url 
    FROM users 
    WHERE (username LIKE ? OR full_name LIKE ?) 
    AND id != ?
    LIMIT 20
");
$searchTerm = "%$query%";
$stmt->execute([$searchTerm, $searchTerm, $user_id]);
$users = $stmt->fetchAll();

echo json_encode(['success' => true, 'data' => $users]);
?>