<?php
session_start();
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

$db = getDBConnection();

// Update user online status
$stmt = $db->prepare("INSERT INTO user_status (user_id, is_online, last_seen) VALUES (?, 1, NOW()) ON DUPLICATE KEY UPDATE is_online = 1, last_seen = NOW()");
$stmt->execute([$user_id]);

switch ($action) {
    case 'send':
        sendMessage();
        break;
    case 'get-conversation':
        getConversation();
        break;
    case 'get-chats':
        getChats();
        break;
    case 'mark-read':
        markAsRead();
        break;
    case 'check-online':
        checkOnline();
        break;
    case 'update-status':
        updateStatus();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function sendMessage() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $receiver_id = $data['receiver_id'] ?? 0;
    $message = trim($data['message'] ?? '');
    
    if (!$receiver_id || empty($message)) {
        echo json_encode(['success' => false, 'message' => 'Invalid data']);
        return;
    }
    
    try {
        $stmt = $db->prepare("INSERT INTO chat_messages (sender_id, receiver_id, message) VALUES (?, ?, ?)");
        $stmt->execute([$user_id, $receiver_id, $message]);
        
        echo json_encode([
            'success' => true,
            'message' => 'Message sent',
            'data' => [
                'id' => $db->lastInsertId(),
                'sender_id' => $user_id,
                'receiver_id' => $receiver_id,
                'message' => $message,
                'created_at' => date('Y-m-d H:i:s')
            ]
        ]);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function getConversation() {
    global $db, $user_id;
    $other_user = $_GET['user_id'] ?? 0;
    $limit = intval($_GET['limit'] ?? 50);
    $offset = intval($_GET['offset'] ?? 0);
    
    $stmt = $db->prepare("
        SELECT m.*, u.username, u.full_name, u.avatar_url
        FROM chat_messages m
        JOIN users u ON m.sender_id = u.id
        WHERE (sender_id = ? AND receiver_id = ?) OR (sender_id = ? AND receiver_id = ?)
        ORDER BY m.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$user_id, $other_user, $other_user, $user_id, $limit, $offset]);
    $messages = $stmt->fetchAll();
    
    // Mark messages as read
    $stmt = $db->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ? AND is_read = 0");
    $stmt->execute([$other_user, $user_id]);
    
    // Get user info
    $stmt = $db->prepare("SELECT id, username, full_name, avatar_url FROM users WHERE id = ?");
    $stmt->execute([$other_user]);
    $user = $stmt->fetch();
    
    echo json_encode([
        'success' => true,
        'messages' => array_reverse($messages),
        'user' => $user
    ]);
}

function getChats() {
    global $db, $user_id;
    
    $stmt = $db->prepare("
        SELECT 
            u.id, u.username, u.full_name, u.avatar_url,
            (SELECT message FROM chat_messages 
             WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?)
             ORDER BY created_at DESC LIMIT 1) as last_message,
            (SELECT created_at FROM chat_messages 
             WHERE (sender_id = ? AND receiver_id = u.id) OR (sender_id = u.id AND receiver_id = ?)
             ORDER BY created_at DESC LIMIT 1) as last_time,
            (SELECT COUNT(*) FROM chat_messages WHERE sender_id = u.id AND receiver_id = ? AND is_read = 0) as unread_count,
            us.is_online,
            us.last_seen
        FROM users u
        JOIN chat_messages m ON (m.sender_id = u.id AND m.receiver_id = ?) OR (m.receiver_id = u.id AND m.sender_id = ?)
        LEFT JOIN user_status us ON u.id = us.user_id
        WHERE u.id != ?
        GROUP BY u.id
        ORDER BY last_time DESC
    ");
    $stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
    $chats = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'chats' => $chats]);
}

function markAsRead() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $sender_id = $data['sender_id'] ?? 0;
    
    $stmt = $db->prepare("UPDATE chat_messages SET is_read = 1 WHERE sender_id = ? AND receiver_id = ?");
    $stmt->execute([$sender_id, $user_id]);
    
    echo json_encode(['success' => true]);
}

function checkOnline() {
    global $db;
    $user_ids = $_GET['user_ids'] ?? '';
    if ($user_ids) {
        $ids = explode(',', $user_ids);
        $placeholders = implode(',', array_fill(0, count($ids), '?'));
        $stmt = $db->prepare("SELECT user_id, is_online, last_seen FROM user_status WHERE user_id IN ($placeholders)");
        $stmt->execute($ids);
        $status = $stmt->fetchAll();
        echo json_encode(['success' => true, 'status' => $status]);
    } else {
        echo json_encode(['success' => true, 'status' => []]);
    }
}

function updateStatus() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $is_online = $data['is_online'] ?? 0;
    
    $stmt = $db->prepare("INSERT INTO user_status (user_id, is_online, last_seen) VALUES (?, ?, NOW()) ON DUPLICATE KEY UPDATE is_online = ?, last_seen = NOW()");
    $stmt->execute([$user_id, $is_online, $is_online]);
    
    echo json_encode(['success' => true]);
}
?>