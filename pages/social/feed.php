<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get friends list (users that current user follows)
$stmt = $db->prepare("
    SELECT following_id as friend_id FROM user_follows WHERE follower_id = ? AND status = 'accepted'
    UNION
    SELECT follower_id as friend_id FROM user_follows WHERE following_id = ? AND status = 'accepted'
");
$stmt->execute([$user_id, $user_id]);
$friends = $stmt->fetchAll();

$friend_ids = array_column($friends, 'friend_id');
$friend_ids[] = $user_id; // Include own activities
$placeholders = implode(',', array_fill(0, count($friend_ids), '?'));

// Get activities from friends and self
$stmt = $db->prepare("
    SELECT a.*, 
           u.username, u.full_name, u.avatar_url,
           r.title as recipe_title, r.id as recipe_id,
           ru.username as reference_username
    FROM user_activities a
    JOIN users u ON a.user_id = u.id
    LEFT JOIN recipes r ON a.reference_id = r.id AND a.reference_type = 'recipe'
    LEFT JOIN users ru ON a.reference_id = ru.id AND a.reference_type = 'user'
    WHERE a.user_id IN ($placeholders)
    ORDER BY a.created_at DESC
    LIMIT 50
");
$stmt->execute($friend_ids);
$activities = $stmt->fetchAll();

// Get current user's info for profile link
$stmt = $db->prepare("SELECT username, full_name FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$current_user = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Activity Feed - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .feed-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
            background: #f8f9fa;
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
        
        .feed-item {
            background: white;
            border-radius: 16px;
            padding: 1.2rem;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        
        .feed-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 25px rgba(0,0,0,0.1);
        }
        
        .feed-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-bottom: 1rem;
        }
        
        .feed-avatar {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-weight: 600;
            font-size: 1.2rem;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .feed-avatar:hover {
            transform: scale(1.05);
        }
        
        .feed-user-info {
            flex: 1;
        }
        
        .feed-user-info h4 {
            margin-bottom: 0.2rem;
        }
        
        .feed-user-info h4 a {
            color: #333;
            text-decoration: none;
        }
        
        .feed-user-info h4 a:hover {
            color: #667eea;
            text-decoration: underline;
        }
        
        .feed-user-info p {
            font-size: 0.8rem;
            color: #666;
        }
        
        .feed-time {
            font-size: 0.7rem;
            color: #999;
        }
        
        .feed-content {
            margin-left: 3.5rem;
            margin-bottom: 1rem;
            padding: 0.5rem;
            background: #f8f9fa;
            border-radius: 12px;
        }
        
        .feed-recipe-link {
            font-weight: 600;
            color: #667eea;
            text-decoration: none;
        }
        
        .feed-recipe-link:hover {
            text-decoration: underline;
        }
        
        .feed-actions {
            display: flex;
            gap: 1rem;
            margin-left: 3.5rem;
            padding-top: 0.8rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .feed-action {
            display: flex;
            align-items: center;
            gap: 0.3rem;
            color: #666;
            cursor: pointer;
            transition: color 0.3s ease;
            font-size: 0.85rem;
            text-decoration: none;
        }
        
        .feed-action:hover {
            color: #667eea;
        }
        
        .empty-feed {
            text-align: center;
            padding: 3rem;
            color: #666;
            background: white;
            border-radius: 16px;
        }
        
        .empty-feed i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        .empty-feed .btn {
            margin-top: 1rem;
            display: inline-block;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 25px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .feed-content,
            .feed-actions {
                margin-left: 0;
            }
            
            .feed-header {
                flex-wrap: wrap;
            }
        }
        
        body.dark-mode .feed-item {
            background: #1e293b;
        }
        
        body.dark-mode .feed-user-info h4 a {
            color: #cbd5e1;
        }
        
        body.dark-mode .feed-content {
            background: #334155;
        }
        
        body.dark-mode .empty-feed {
            background: #1e293b;
            color: #94a3b8;
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="feed-page">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-stream"></i> Activity Feed</h1>
                <p>See what your friends are cooking</p>
            </div>
            
            <?php if (empty($activities)): ?>
                <div class="empty-feed">
                    <i class="fas fa-newspaper"></i>
                    <h3>No activity yet</h3>
                    <p>Follow some friends to see their cooking adventures!</p>
                    <a href="friends.php" class="btn btn-primary">
                        <i class="fas fa-users"></i> Find Friends
                    </a>
                </div>
            <?php else: ?>
                <?php foreach ($activities as $activity): ?>
                    <div class="feed-item">
                        <div class="feed-header">
                            <div class="feed-avatar" onclick="window.location.href='../profile.php?id=<?php echo $activity['user_id']; ?>'">
                                <?php echo strtoupper(substr($activity['username'], 0, 1)); ?>
                            </div>
                            <div class="feed-user-info">
                                <h4>
                                    <a href="../profile.php?id=<?php echo $activity['user_id']; ?>">
                                        <?php echo htmlspecialchars($activity['full_name'] ?: $activity['username']); ?>
                                    </a>
                                </h4>
                                <p>@<?php echo htmlspecialchars($activity['username']); ?></p>
                            </div>
                            <div class="feed-time">
                                <?php echo time_ago($activity['created_at']); ?>
                            </div>
                        </div>
                        <div class="feed-content">
                            <?php if ($activity['activity_type'] == 'like'): ?>
                                <p>❤️ Liked <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-recipe-link">
                                    <?php echo htmlspecialchars($activity['recipe_title']); ?>
                                </a></p>
                            <?php elseif ($activity['activity_type'] == 'comment'): ?>
                                <p>💬 Commented on <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-recipe-link">
                                    <?php echo htmlspecialchars($activity['recipe_title']); ?>
                                </a></p>
                            <?php elseif ($activity['activity_type'] == 'save'): ?>
                                <p>📌 Saved <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-recipe-link">
                                    <?php echo htmlspecialchars($activity['recipe_title']); ?>
                                </a></p>
                            <?php elseif ($activity['activity_type'] == 'create_recipe'): ?>
                                <p>📝 Created a new recipe: <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-recipe-link">
                                    <?php echo htmlspecialchars($activity['recipe_title']); ?>
                                </a></p>
                            <?php elseif ($activity['activity_type'] == 'share'): ?>
                                <p>📤 Shared <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-recipe-link">
                                    <?php echo htmlspecialchars($activity['recipe_title']); ?>
                                </a></p>
                            <?php elseif ($activity['activity_type'] == 'follow'): ?>
                                <p>🤝 Started following @<?php echo htmlspecialchars($activity['reference_username']); ?></p>
                            <?php elseif ($activity['activity_type'] == 'friend_request'): ?>
                                <p>👋 Sent a friend request to @<?php echo htmlspecialchars($activity['reference_username']); ?></p>
                            <?php endif; ?>
                        </div>
                        <div class="feed-actions">
                            <?php if ($activity['recipe_id']): ?>
                                <a href="../recipe-detail.php?id=<?php echo $activity['recipe_id']; ?>" class="feed-action">
                                    <i class="fas fa-eye"></i> View Recipe
                                </a>
                                <button class="feed-action" onclick="likeRecipe(<?php echo $activity['recipe_id']; ?>, this)">
                                    <i class="far fa-heart"></i> Like
                                </button>
                            <?php endif; ?>
                            <a href="../profile.php?id=<?php echo $activity['user_id']; ?>" class="feed-action">
                                <i class="fas fa-user"></i> View Profile
                            </a>
                        </div>
                    </div>
                <?php endforeach; ?>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <script>
    function time_ago(datetime) {
        const time = new Date(datetime).getTime();
        const now = new Date().getTime();
        const diff = Math.floor((now - time) / 1000);
        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
        return new Date(datetime).toLocaleDateString();
    }
    
    function likeRecipe(recipeId, btn) {
        fetch('../../api/social/like.php?action=toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ recipe_id: recipeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                const icon = btn.querySelector('i');
                if (data.liked) {
                    icon.className = 'fas fa-heart';
                    icon.style.color = '#ef476f';
                } else {
                    icon.className = 'far fa-heart';
                    icon.style.color = '';
                }
                showNotification(data.liked ? 'Liked!' : 'Unliked!', 'success');
            }
        })
        .catch(err => console.error('Error:', err));
    }
    
    function showNotification(message, type) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed; bottom: 20px; right: 20px; 
            background: ${type === 'success' ? '#43e97b' : '#ef476f'}; 
            color: white; padding: 0.8rem 1.5rem; 
            border-radius: 10px; z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        toast.innerHTML = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    // Add animation styles
    const style = document.createElement('style');
    style.textContent = `
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
    `;
    document.head.appendChild(style);
    </script>
</body>
</html>

<?php
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) return 'Just now';
    if ($diff < 3600) return floor($diff / 60) . ' minutes ago';
    if ($diff < 86400) return floor($diff / 3600) . ' hours ago';
    if ($diff < 604800) return floor($diff / 86400) . ' days ago';
    return date('M j, Y', $time);
}
?>