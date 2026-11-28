<?php
session_start();
require_once '../../includes/functions.php';

header('Content-Type: application/json');

// Check if user is logged in
if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to continue']);
    exit();
}

$user_id = $_SESSION['user_id'];
$data = json_decode(file_get_contents('php://input'), true);
$action = $_GET['action'] ?? '';

$db = getDBConnection();

switch ($action) {
    case 'follow':
        followUser();
        break;
    case 'unfollow':
        unfollowUser();
        break;
    case 'accept':
        acceptRequest();
        break;
    case 'decline':
        declineRequest();
        break;
    case 'get-followers':
        getFollowers();
        break;
    case 'get-following':
        getFollowing();
        break;
    case 'get-requests':
        getRequests();
        break;
    case 'check-status':
        checkFollowStatus();
        break;
    default:
        echo json_encode(['success' => false, 'message' => 'Invalid action']);
        break;
}

function followUser() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $following_id = $data['user_id'] ?? 0;
    
    if (!$following_id || $following_id == $user_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid user']);
        return;
    }
    
    try {
        // Check if already following
        $stmt = $db->prepare("SELECT * FROM user_follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$user_id, $following_id]);
        $existing = $stmt->fetch();
        
        if ($existing) {
            if ($existing['status'] == 'pending') {
                echo json_encode(['success' => false, 'message' => 'Friend request already sent']);
            } else {
                echo json_encode(['success' => false, 'message' => 'Already following']);
            }
            return;
        }
        
        // Create follow/friend request
        $stmt = $db->prepare("INSERT INTO user_follows (follower_id, following_id, status) VALUES (?, ?, 'pending')");
        $stmt->execute([$user_id, $following_id]);
        
        // Add to activity feed
        $stmt = $db->prepare("INSERT INTO user_activities (user_id, activity_type, reference_id, reference_type) VALUES (?, 'friend_request', ?, 'user')");
        $stmt->execute([$following_id, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Friend request sent', 'status' => 'pending']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

function unfollowUser() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $following_id = $data['user_id'] ?? 0;
    
    try {
        $stmt = $db->prepare("DELETE FROM user_follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$user_id, $following_id]);
        
        echo json_encode(['success' => true, 'message' => 'Unfollowed']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function acceptRequest() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $follower_id = $data['user_id'] ?? 0;
    
    try {
        $stmt = $db->prepare("UPDATE user_follows SET status = 'accepted' WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$follower_id, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Friend request accepted']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function declineRequest() {
    global $db, $user_id;
    $data = json_decode(file_get_contents('php://input'), true);
    $follower_id = $data['user_id'] ?? 0;
    
    try {
        $stmt = $db->prepare("DELETE FROM user_follows WHERE follower_id = ? AND following_id = ?");
        $stmt->execute([$follower_id, $user_id]);
        
        echo json_encode(['success' => true, 'message' => 'Friend request declined']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error']);
    }
}

function getFollowers() {
    global $db, $user_id;
    $target_id = $_GET['user_id'] ?? $user_id;
    
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at 
        FROM user_follows uf
        JOIN users u ON uf.follower_id = u.id
        WHERE uf.following_id = ? AND uf.status = 'accepted'
        ORDER BY uf.created_at DESC
    ");
    $stmt->execute([$target_id]);
    $followers = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $followers]);
}

function getFollowing() {
    global $db, $user_id;
    $target_id = $_GET['user_id'] ?? $user_id;
    
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at 
        FROM user_follows uf
        JOIN users u ON uf.following_id = u.id
        WHERE uf.follower_id = ? AND uf.status = 'accepted'
        ORDER BY uf.created_at DESC
    ");
    $stmt->execute([$target_id]);
    $following = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $following]);
}

function getRequests() {
    global $db, $user_id;
    
    $stmt = $db->prepare("
        SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at 
        FROM user_follows uf
        JOIN users u ON uf.follower_id = u.id
        WHERE uf.following_id = ? AND uf.status = 'pending'
        ORDER BY uf.created_at DESC
    ");
    $stmt->execute([$user_id]);
    $requests = $stmt->fetchAll();
    
    echo json_encode(['success' => true, 'data' => $requests]);
}

function checkFollowStatus() {
    global $db, $user_id;
    $target_id = $_GET['user_id'] ?? 0;
    
    $stmt = $db->prepare("
        SELECT status FROM user_follows 
        WHERE follower_id = ? AND following_id = ?
    ");
    $stmt->execute([$user_id, $target_id]);
    $result = $stmt->fetch();
    
    $status = $result ? $result['status'] : 'none';
    echo json_encode(['success' => true, 'status' => $status]);
}
?>