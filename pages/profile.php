<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDBConnection();
$logged_in_user_id = $_SESSION['user_id'];

// Check if viewing another user's profile
$view_user_id = isset($_GET['id']) ? intval($_GET['id']) : $logged_in_user_id;

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$view_user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// If user doesn't exist, redirect to dashboard
if (!$user) {
    header('Location: dashboard.php');
    exit();
}

$is_own_profile = ($view_user_id == $logged_in_user_id);

// Get user stats
$stmt = $db->prepare("SELECT COUNT(*) FROM recipes WHERE author_id = ?");
$stmt->execute([$view_user_id]);
$recipe_count = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM saved_recipes WHERE user_id = ?");
$stmt->execute([$view_user_id]);
$saved_count = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM ratings WHERE user_id = ?");
$stmt->execute([$view_user_id]);
$rating_count = $stmt->fetchColumn();

// Check follow status
$follow_status = 'none';
if (!$is_own_profile) {
    $stmt = $db->prepare("SELECT status FROM user_follows WHERE follower_id = ? AND following_id = ?");
    $stmt->execute([$logged_in_user_id, $view_user_id]);
    $follow = $stmt->fetch();
    if ($follow) {
        $follow_status = $follow['status'];
    }
}

// Get follower/following counts
$stmt = $db->prepare("SELECT COUNT(*) FROM user_follows WHERE following_id = ? AND status = 'accepted'");
$stmt->execute([$view_user_id]);
$followers_count = $stmt->fetchColumn();

$stmt = $db->prepare("SELECT COUNT(*) FROM user_follows WHERE follower_id = ? AND status = 'accepted'");
$stmt->execute([$view_user_id]);
$following_count = $stmt->fetchColumn();

// Get user's recipes
$stmt = $db->prepare("
    SELECT id, title, created_at, views, total_time, difficulty 
    FROM recipes 
    WHERE author_id = ? 
    ORDER BY created_at DESC 
    LIMIT 10
");
$stmt->execute([$view_user_id]);
$user_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($user['username']); ?>'s Profile - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .profile-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1000px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .profile-header {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            margin-bottom: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            display: flex;
            align-items: center;
            gap: 2rem;
            flex-wrap: wrap;
        }
        
        .profile-avatar {
            width: 120px;
            height: 120px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 3rem;
            font-weight: 600;
        }
        
        .profile-info {
            flex: 1;
        }
        
        .profile-info h1 {
            font-size: 2rem;
            margin-bottom: 0.3rem;
        }
        
        .profile-info .username {
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .profile-stats {
            display: flex;
            gap: 2rem;
            margin: 1rem 0;
        }
        
        .stat {
            text-align: center;
        }
        
        .stat-number {
            font-size: 1.5rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .follow-btn {
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .follow-btn.following {
            background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);
        }
        
        .follow-btn.pending {
            background: linear-gradient(135deg, #ffd166 0%, #ff9f1c 100%);
        }
        
        .message-btn {
            padding: 0.6rem 1.5rem;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
            margin-left: 0.5rem;
        }
        
        .section-title {
            font-size: 1.3rem;
            margin-bottom: 1rem;
            color: #333;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .recipe-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
            text-decoration: none;
            color: inherit;
            display: block;
        }
        
        .recipe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .recipe-image {
            height: 150px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2.5rem;
        }
        
        .recipe-content {
            padding: 1rem;
        }
        
        .recipe-title {
            font-size: 1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            color: #333;
        }
        
        .recipe-meta {
            display: flex;
            gap: 0.8rem;
            font-size: 0.7rem;
            color: #999;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
            background: white;
            border-radius: 16px;
        }
        
        body.dark-mode .profile-header,
        body.dark-mode .recipe-card,
        body.dark-mode .empty-state {
            background: #1e293b;
        }
        
        body.dark-mode .profile-info h1,
        body.dark-mode .recipe-title {
            color: #f1f5f9;
        }
        
        body.dark-mode .stat-label,
        body.dark-mode .recipe-meta {
            color: #94a3b8;
        }
        
        @media (max-width: 768px) {
            .profile-header {
                flex-direction: column;
                text-align: center;
            }
            
            .profile-stats {
                justify-content: center;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="profile-page">
        <div class="container">
            <div class="profile-header">
                <div class="profile-avatar">
                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                </div>
                <div class="profile-info">
                    <h1><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></h1>
                    <div class="username">@<?php echo htmlspecialchars($user['username']); ?></div>
                    <?php if (!empty($user['bio'])): ?>
                        <p><?php echo htmlspecialchars($user['bio']); ?></p>
                    <?php endif; ?>
                    <div class="profile-stats">
                        <div class="stat">
                            <div class="stat-number"><?php echo $recipe_count; ?></div>
                            <div class="stat-label">Recipes</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number"><?php echo $followers_count; ?></div>
                            <div class="stat-label">Followers</div>
                        </div>
                        <div class="stat">
                            <div class="stat-number"><?php echo $following_count; ?></div>
                            <div class="stat-label">Following</div>
                        </div>
                    </div>
                    <?php if (!$is_own_profile): ?>
                        <div>
                            <button class="follow-btn <?php echo $follow_status; ?>" 
                                    data-user-id="<?php echo $view_user_id; ?>"
                                    data-status="<?php echo $follow_status; ?>"
                                    onclick="toggleFollow(this, <?php echo $view_user_id; ?>)">
                                <?php if ($follow_status == 'accepted'): ?>
                                    <i class="fas fa-check"></i> Following
                                <?php elseif ($follow_status == 'pending'): ?>
                                    <i class="fas fa-clock"></i> Request Sent
                                <?php else: ?>
                                    <i class="fas fa-user-plus"></i> Follow
                                <?php endif; ?>
                            </button>
                            <button class="message-btn" onclick="window.location.href='social/chat.php?user=<?php echo $view_user_id; ?>'">
                                <i class="fas fa-comment"></i> Message
                            </button>
                        </div>
                    <?php else: ?>
                        <div>
                            <button class="message-btn" onclick="window.location.href='profile-edit.php'">
                                <i class="fas fa-edit"></i> Edit Profile
                            </button>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <div class="recipes-section">
                <h2 class="section-title">
                    <i class="fas fa-utensils"></i> 
                    <?php echo $is_own_profile ? 'Your Recipes' : htmlspecialchars($user['username']) . "'s Recipes"; ?>
                </h2>
                
                <?php if (empty($user_recipes)): ?>
                    <div class="empty-state">
                        <i class="fas fa-utensils fa-2x"></i>
                        <p><?php echo $is_own_profile ? 'You haven\'t created any recipes yet.' : htmlspecialchars($user['username']) . ' hasn\'t created any recipes yet.'; ?></p>
                        <?php if ($is_own_profile): ?>
                            <a href="create-recipe.php" class="btn btn-primary" style="margin-top: 1rem; display: inline-block;">
                                <i class="fas fa-plus"></i> Create Recipe
                            </a>
                        <?php endif; ?>
                    </div>
                <?php else: ?>
                    <div class="recipes-grid">
                        <?php foreach ($user_recipes as $recipe): ?>
                            <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" class="recipe-card">
                                <div class="recipe-image">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <div class="recipe-content">
                                    <div class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></div>
                                    <div class="recipe-meta">
                                        <span><i class="fas fa-clock"></i> <?php echo formatTime($recipe['total_time']); ?></span>
                                        <span><i class="fas fa-eye"></i> <?php echo $recipe['views']; ?> views</span>
                                    </div>
                                </div>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/dark-mode.js"></script>
    <script>
    function toggleFollow(btn, userId) {
        const currentStatus = btn.dataset.status;
        const action = (currentStatus === 'accepted' || currentStatus === 'pending') ? 'unfollow' : 'follow';
        
        fetch('../api/social/follow.php?action=' + action, {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ user_id: userId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (action === 'follow') {
                    btn.dataset.status = 'pending';
                    btn.innerHTML = '<i class="fas fa-clock"></i> Request Sent';
                    btn.classList.add('pending');
                    showNotification('Friend request sent!', 'success');
                } else {
                    btn.dataset.status = 'none';
                    btn.innerHTML = '<i class="fas fa-user-plus"></i> Follow';
                    btn.classList.remove('following', 'pending');
                    showNotification('Unfollowed', 'info');
                }
            } else {
                showNotification(data.message || 'Failed', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error', 'error');
        });
    }
    
    function showNotification(message, type) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed; bottom: 20px; right: 20px; 
            background: ${type === 'success' ? '#43e97b' : type === 'error' ? '#ef476f' : '#4facfe'}; 
            color: white; padding: 0.8rem 1.5rem; 
            border-radius: 10px; z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        toast.innerHTML = message;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    const style = document.createElement('style');
    style.textContent = `@keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }`;
    document.head.appendChild(style);
    </script>
</body>
</html>