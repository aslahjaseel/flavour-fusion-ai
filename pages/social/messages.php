<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get all chats for user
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
        us.is_online
    FROM users u
    JOIN chat_messages m ON (m.sender_id = u.id AND m.receiver_id = ?) OR (m.receiver_id = u.id AND m.sender_id = ?)
    LEFT JOIN user_status us ON u.id = us.user_id
    WHERE u.id != ?
    GROUP BY u.id
    ORDER BY last_time DESC
");
$stmt->execute([$user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id, $user_id]);
$chats = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Messages - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .messages-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .chat-list {
            background: var(--card-bg);
            border-radius: 20px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
        }
        
        .chat-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            border-bottom: 1px solid var(--border-color);
            cursor: pointer;
            transition: background 0.3s ease;
            text-decoration: none;
            color: var(--text-primary);
        }
        
        .chat-item:hover {
            background: var(--bg-tertiary);
        }
        
        .chat-avatar {
            width: 55px;
            height: 55px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
            position: relative;
        }
        
        .online-dot {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: #43e97b;
            border-radius: 50%;
            border: 2px solid var(--card-bg);
        }
        
        .chat-info {
            flex: 1;
        }
        
        .chat-name {
            font-weight: 600;
            margin-bottom: 0.2rem;
        }
        
        .chat-last-message {
            font-size: 0.85rem;
            color: var(--text-secondary);
            white-space: nowrap;
            overflow: hidden;
            text-overflow: ellipsis;
            max-width: 300px;
        }
        
        .chat-meta {
            text-align: right;
        }
        
        .chat-time {
            font-size: 0.7rem;
            color: var(--text-muted);
            margin-bottom: 0.3rem;
        }
        
        .unread-badge {
            background: #ef476f;
            color: white;
            font-size: 0.7rem;
            padding: 0.2rem 0.5rem;
            border-radius: 20px;
            min-width: 20px;
            text-align: center;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="messages-page">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-comments"></i> Messages</h1>
                <p>Chat with your friends</p>
            </div>
            
            <?php if (empty($chats)): ?>
                <div class="empty-state">
                    <i class="fas fa-inbox"></i>
                    <h3>No messages yet</h3>
                    <p>Connect with friends to start chatting!</p>
                    <a href="friends.php" class="btn btn-primary" style="margin-top: 1rem; display: inline-block;">
                        <i class="fas fa-users"></i> Find Friends
                    </a>
                </div>
            <?php else: ?>
                <div class="chat-list">
                    <?php foreach ($chats as $chat): ?>
                        <a href="chat.php?user=<?php echo $chat['id']; ?>" class="chat-item">
                            <div class="chat-avatar">
                                <?php echo strtoupper(substr($chat['username'], 0, 1)); ?>
                                <?php if ($chat['is_online']): ?>
                                    <span class="online-dot"></span>
                                <?php endif; ?>
                            </div>
                            <div class="chat-info">
                                <div class="chat-name"><?php echo htmlspecialchars($chat['full_name'] ?: $chat['username']); ?></div>
                                <div class="chat-last-message"><?php echo htmlspecialchars(substr($chat['last_message'] ?? 'No messages yet', 0, 50)); ?></div>
                            </div>
                            <div class="chat-meta">
                                <?php if ($chat['last_time']): ?>
                                    <div class="chat-time"><?php echo time_ago($chat['last_time']); ?></div>
                                <?php endif; ?>
                                <?php if ($chat['unread_count'] > 0): ?>
                                    <div class="unread-badge"><?php echo $chat['unread_count']; ?></div>
                                <?php endif; ?>
                            </div>
                        </a>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <?php
    function time_ago($datetime) {
        $time = strtotime($datetime);
        $now = time();
        $diff = $now - $time;
        if ($diff < 60) return 'Just now';
        if ($diff < 3600) return floor($diff / 60) . 'm';
        if ($diff < 86400) return floor($diff / 3600) . 'h';
        return floor($diff / 86400) . 'd';
    }
    ?>
</body>
</html>