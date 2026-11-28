<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get friend requests received
$stmt = $db->prepare("
    SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at 
    FROM user_follows uf
    JOIN users u ON uf.follower_id = u.id
    WHERE uf.following_id = ? AND uf.status = 'pending'
    ORDER BY uf.created_at DESC
");
$stmt->execute([$user_id]);
$friend_requests = $stmt->fetchAll();

// Get accepted friends (users that follow each other)
$stmt = $db->prepare("
    SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at as since
    FROM user_follows uf
    JOIN users u ON uf.following_id = u.id
    WHERE uf.follower_id = ? AND uf.status = 'accepted'
    UNION
    SELECT u.id, u.username, u.full_name, u.avatar_url, uf.created_at as since
    FROM user_follows uf
    JOIN users u ON uf.follower_id = u.id
    WHERE uf.following_id = ? AND uf.status = 'accepted'
    ORDER BY since DESC
");
$stmt->execute([$user_id, $user_id]);
$friends = $stmt->fetchAll();

// Get users that current user is following (but not mutual)
$stmt = $db->prepare("
    SELECT u.id, u.username, u.full_name, u.avatar_url
    FROM user_follows uf
    JOIN users u ON uf.following_id = u.id
    WHERE uf.follower_id = ? AND uf.status = 'accepted'
    AND u.id NOT IN (
        SELECT follower_id FROM user_follows WHERE following_id = ? AND status = 'accepted'
    )
");
$stmt->execute([$user_id, $user_id]);
$following = $stmt->fetchAll();

// Get followers (users that follow current user but not mutual)
$stmt = $db->prepare("
    SELECT u.id, u.username, u.full_name, u.avatar_url
    FROM user_follows uf
    JOIN users u ON uf.follower_id = u.id
    WHERE uf.following_id = ? AND uf.status = 'accepted'
    AND u.id NOT IN (
        SELECT following_id FROM user_follows WHERE follower_id = ? AND status = 'accepted'
    )
");
$stmt->execute([$user_id, $user_id]);
$followers = $stmt->fetchAll();

// Get follow stats
$stmt = $db->prepare("
    SELECT 
        (SELECT COUNT(*) FROM user_follows WHERE following_id = ? AND status = 'accepted') as followers_count,
        (SELECT COUNT(*) FROM user_follows WHERE follower_id = ? AND status = 'accepted') as following_count,
        (SELECT COUNT(*) FROM user_follows WHERE following_id = ? AND status = 'pending') as requests_count
");
$stmt->execute([$user_id, $user_id, $user_id]);
$stats = $stmt->fetch();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Friends - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .friends-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .stats-bar {
            display: flex;
            justify-content: center;
            gap: 2rem;
            margin-bottom: 2rem;
            flex-wrap: wrap;
        }
        
        .stat-box {
            text-align: center;
            padding: 1rem 2rem;
            background: white;
            border-radius: 16px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            min-width: 120px;
        }
        
        .stat-number {
            font-size: 1.8rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-label {
            font-size: 0.8rem;
            color: #666;
        }
        
        .tabs {
            display: flex;
            gap: 0.5rem;
            margin-bottom: 2rem;
            border-bottom: 2px solid #e2e8f0;
            flex-wrap: wrap;
        }
        
        .tab {
            padding: 0.8rem 1.5rem;
            cursor: pointer;
            color: #666;
            transition: all 0.3s ease;
            border-radius: 8px 8px 0 0;
        }
        
        .tab:hover {
            color: #667eea;
            background: #f8f9fa;
        }
        
        .tab.active {
            color: #667eea;
            border-bottom: 2px solid #667eea;
            margin-bottom: -2px;
        }
        
        .tab-content {
            display: none;
        }
        
        .tab-content.active {
            display: block;
        }
        
        /* Friend Cards Grid */
        .friends-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(280px, 1fr));
            gap: 1.5rem;
        }
        
        .friend-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            text-align: center;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            box-shadow: 0 5px 15px rgba(0,0,0,0.05);
            cursor: pointer;
        }
        
        .friend-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 35px rgba(0,0,0,0.1);
        }
        
        .friend-avatar {
            width: 80px;
            height: 80px;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 2rem;
            font-weight: 600;
        }
        
        .friend-name {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
            color: #333;
        }
        
        .friend-username {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .friend-since {
            font-size: 0.7rem;
            color: #999;
            margin-bottom: 1rem;
        }
        
        .friend-actions {
            display: flex;
            gap: 0.5rem;
            justify-content: center;
            margin-top: 0.5rem;
        }
        
        .btn-message, .btn-unfriend, .btn-accept, .btn-decline, .btn-follow {
            padding: 0.4rem 1rem;
            border: none;
            border-radius: 20px;
            cursor: pointer;
            font-size: 0.85rem;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.3rem;
        }
        
        .btn-message {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-unfriend {
            background: #ef476f;
            color: white;
        }
        
        .btn-accept {
            background: #43e97b;
            color: white;
        }
        
        .btn-decline {
            background: #ef476f;
            color: white;
        }
        
        .btn-follow {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-message:hover, .btn-unfriend:hover, .btn-accept:hover, .btn-decline:hover, .btn-follow:hover {
            transform: translateY(-2px);
            filter: brightness(1.05);
        }
        
        .request-card {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            margin-bottom: 0.8rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        .request-info {
            display: flex;
            align-items: center;
            gap: 1rem;
            cursor: pointer;
        }
        
        .request-avatar {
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
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: #666;
            background: white;
            border-radius: 16px;
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        .search-container {
            margin-bottom: 2rem;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 50px;
            font-size: 1rem;
            transition: all 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-result {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            margin-bottom: 0.8rem;
            box-shadow: 0 2px 8px rgba(0,0,0,0.05);
        }
        
        body.dark-mode .stat-box,
        body.dark-mode .friend-card,
        body.dark-mode .request-card,
        body.dark-mode .search-result,
        body.dark-mode .empty-state {
            background: #1e293b;
        }
        
        body.dark-mode .friend-name {
            color: #f1f5f9;
        }
        
        body.dark-mode .stat-label,
        body.dark-mode .friend-username,
        body.dark-mode .friend-since {
            color: #94a3b8;
        }
        
        body.dark-mode .search-input {
            background: #334155;
            border-color: #475569;
            color: #f1f5f9;
        }
        
        @media (max-width: 768px) {
            .friends-grid {
                grid-template-columns: 1fr;
            }
            
            .stats-bar {
                flex-direction: column;
                align-items: center;
            }
            
            .request-card {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            
            .request-info {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="friends-page">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-users"></i> Friends & Connections</h1>
                <p>Connect with other food lovers</p>
            </div>
            
            <div class="stats-bar">
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['followers_count']; ?></div>
                    <div class="stat-label">Followers</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo $stats['following_count']; ?></div>
                    <div class="stat-label">Following</div>
                </div>
                <div class="stat-box">
                    <div class="stat-number"><?php echo count($friends); ?></div>
                    <div class="stat-label">Friends</div>
                </div>
            </div>
            
            <div class="tabs">
                <div class="tab active" data-tab="friends">
                    <i class="fas fa-user-friends"></i> Friends (<?php echo count($friends); ?>)
                </div>
                <div class="tab" data-tab="requests">
                    <i class="fas fa-user-plus"></i> Requests (<?php echo count($friend_requests); ?>)
                </div>
                <div class="tab" data-tab="following">
                    <i class="fas fa-user-check"></i> Following (<?php echo count($following); ?>)
                </div>
                <div class="tab" data-tab="followers">
                    <i class="fas fa-user-friends"></i> Followers (<?php echo count($followers); ?>)
                </div>
                <div class="tab" data-tab="search">
                    <i class="fas fa-search"></i> Find Friends
                </div>
            </div>
            
            <!-- Friends Tab -->
            <div id="friends-tab" class="tab-content active">
                <?php if (empty($friends)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-friends"></i>
                        <h3>No friends yet</h3>
                        <p>Connect with other food lovers to see their recipes!</p>
                        <button class="btn-follow" onclick="document.querySelector('.tab[data-tab=\'search\']').click()">
                            <i class="fas fa-search"></i> Find Friends
                        </button>
                    </div>
                <?php else: ?>
                    <div class="friends-grid">
                        <?php foreach ($friends as $friend): ?>
                            <div class="friend-card" onclick="window.location.href='../profile.php?id=<?php echo $friend['id']; ?>'">
                                <div class="friend-avatar">
                                    <?php echo strtoupper(substr($friend['username'], 0, 1)); ?>
                                </div>
                                <div class="friend-name"><?php echo htmlspecialchars($friend['full_name'] ?: $friend['username']); ?></div>
                                <div class="friend-username">@<?php echo htmlspecialchars($friend['username']); ?></div>
                                <div class="friend-since">Friends since <?php echo date('M j, Y', strtotime($friend['since'])); ?></div>
                                <div class="friend-actions" onclick="event.stopPropagation()">
                                    <button class="btn-message" onclick="window.location.href='chat.php?user=<?php echo $friend['id']; ?>'">
                                        <i class="fas fa-comment"></i> Message
                                    </button>
                                    <button class="btn-unfriend" onclick="unfriend(<?php echo $friend['id']; ?>, '<?php echo addslashes($friend['username']); ?>')">
                                        <i class="fas fa-user-minus"></i> Unfriend
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Requests Tab -->
            <div id="requests-tab" class="tab-content">
                <?php if (empty($friend_requests)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-plus"></i>
                        <h3>No friend requests</h3>
                        <p>When someone sends you a friend request, it will appear here.</p>
                    </div>
                <?php else: ?>
                    <?php foreach ($friend_requests as $request): ?>
                        <div class="request-card">
                            <div class="request-info" onclick="window.location.href='../profile.php?id=<?php echo $request['id']; ?>'">
                                <div class="request-avatar">
                                    <?php echo strtoupper(substr($request['username'], 0, 1)); ?>
                                </div>
                                <div>
                                    <strong><?php echo htmlspecialchars($request['full_name'] ?: $request['username']); ?></strong>
                                    <div style="font-size: 0.8rem; color: #666;">@<?php echo htmlspecialchars($request['username']); ?></div>
                                </div>
                            </div>
                            <div class="request-actions">
                                <button class="btn-accept" onclick="acceptRequest(<?php echo $request['id']; ?>)">
                                    <i class="fas fa-check"></i> Accept
                                </button>
                                <button class="btn-decline" onclick="declineRequest(<?php echo $request['id']; ?>)">
                                    <i class="fas fa-times"></i> Decline
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                <?php endif; ?>
            </div>
            
            <!-- Following Tab (Users you follow who don't follow back) -->
            <div id="following-tab" class="tab-content">
                <?php if (empty($following)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-check"></i>
                        <h3>Not following anyone</h3>
                        <p>Follow users to see their recipes in your feed!</p>
                        <button class="btn-follow" onclick="document.querySelector('.tab[data-tab=\'search\']').click()">
                            <i class="fas fa-search"></i> Find Friends
                        </button>
                    </div>
                <?php else: ?>
                    <div class="friends-grid">
                        <?php foreach ($following as $user): ?>
                            <div class="friend-card" onclick="window.location.href='../profile.php?id=<?php echo $user['id']; ?>'">
                                <div class="friend-avatar">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                <div class="friend-name"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></div>
                                <div class="friend-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                <div class="friend-actions" onclick="event.stopPropagation()">
                                    <button class="btn-message" onclick="window.location.href='chat.php?user=<?php echo $user['id']; ?>'">
                                        <i class="fas fa-comment"></i> Message
                                    </button>
                                    <button class="btn-unfriend" onclick="unfollow(<?php echo $user['id']; ?>, '<?php echo addslashes($user['username']); ?>')">
                                        <i class="fas fa-user-minus"></i> Unfollow
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Followers Tab (Users who follow you but you don't follow back) -->
            <div id="followers-tab" class="tab-content">
                <?php if (empty($followers)): ?>
                    <div class="empty-state">
                        <i class="fas fa-user-friends"></i>
                        <h3>No followers yet</h3>
                        <p>Create great recipes to attract followers!</p>
                    </div>
                <?php else: ?>
                    <div class="friends-grid">
                        <?php foreach ($followers as $user): ?>
                            <div class="friend-card" onclick="window.location.href='../profile.php?id=<?php echo $user['id']; ?>'">
                                <div class="friend-avatar">
                                    <?php echo strtoupper(substr($user['username'], 0, 1)); ?>
                                </div>
                                <div class="friend-name"><?php echo htmlspecialchars($user['full_name'] ?: $user['username']); ?></div>
                                <div class="friend-username">@<?php echo htmlspecialchars($user['username']); ?></div>
                                <div class="friend-actions" onclick="event.stopPropagation()">
                                    <button class="btn-message" onclick="window.location.href='chat.php?user=<?php echo $user['id']; ?>'">
                                        <i class="fas fa-comment"></i> Message
                                    </button>
                                    <button class="btn-follow" onclick="followBack(<?php echo $user['id']; ?>, this)">
                                        <i class="fas fa-user-plus"></i> Follow Back
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Search Tab -->
            <div id="search-tab" class="tab-content">
                <div class="search-container">
                    <input type="text" id="searchInput" class="search-input" 
                           placeholder="Search by username or name..." autocomplete="off">
                </div>
                <div id="searchResults"></div>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <script>
        let searchTimeout;
        
        // Tab switching
        document.querySelectorAll('.tab').forEach(tab => {
            tab.addEventListener('click', function() {
                const tabId = this.dataset.tab;
                
                document.querySelectorAll('.tab').forEach(t => t.classList.remove('active'));
                document.querySelectorAll('.tab-content').forEach(c => c.classList.remove('active'));
                
                this.classList.add('active');
                document.getElementById(`${tabId}-tab`).classList.add('active');
                
                if (tabId === 'search') {
                    document.getElementById('searchInput').focus();
                }
            });
        });
        
        // Search users
        const searchInput = document.getElementById('searchInput');
        if (searchInput) {
            searchInput.addEventListener('input', function() {
                clearTimeout(searchTimeout);
                searchTimeout = setTimeout(() => {
                    const query = this.value.trim();
                    if (query.length >= 2) {
                        searchUsers(query);
                    } else if (query.length === 0) {
                        document.getElementById('searchResults').innerHTML = '';
                    }
                }, 500);
            });
        }
        
        function searchUsers(query) {
            fetch(`../../api/social/search-users.php?q=${encodeURIComponent(query)}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displaySearchResults(data.data);
                    }
                })
                .catch(error => console.error('Error:', error));
        }
        
        function displaySearchResults(users) {
            const container = document.getElementById('searchResults');
            
            if (users.length === 0) {
                container.innerHTML = '<div class="empty-state"><p>No users found</p></div>';
                return;
            }
            
            container.innerHTML = users.map(user => `
                <div class="search-result">
                    <div class="request-info" onclick="window.location.href='../profile.php?id=${user.id}'">
                        <div class="request-avatar">
                            ${user.username.charAt(0).toUpperCase()}
                        </div>
                        <div>
                            <strong>${escapeHtml(user.full_name || user.username)}</strong>
                            <div style="font-size: 0.8rem; color: #666;">@${escapeHtml(user.username)}</div>
                        </div>
                    </div>
                    <button class="btn-follow" onclick="sendFollowRequest(${user.id}, this)">
                        <i class="fas fa-user-plus"></i> Follow
                    </button>
                </div>
            `).join('');
        }
        
        function sendFollowRequest(userId, btn) {
            fetch('../../api/social/follow.php?action=follow', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-clock"></i> Request Sent';
                    btn.disabled = true;
                    showNotification('Friend request sent!', 'success');
                } else {
                    showNotification(data.message, 'error');
                }
            })
            .catch(error => {
                console.error('Error:', error);
                showNotification('Network error', 'error');
            });
        }
        
        function acceptRequest(userId) {
            fetch('../../api/social/follow.php?action=accept', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Friend request accepted!', 'success');
                    location.reload();
                }
            });
        }
        
        function declineRequest(userId) {
            fetch('../../api/social/follow.php?action=decline', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    showNotification('Friend request declined', 'info');
                    location.reload();
                }
            });
        }
        
        function unfriend(userId, username) {
            if (confirm(`Are you sure you want to remove ${username} from your friends?`)) {
                fetch('../../api/social/follow.php?action=unfollow', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(`Removed ${username} from friends`, 'success');
                        location.reload();
                    }
                });
            }
        }
        
        function unfollow(userId, username) {
            if (confirm(`Stop following ${username}?`)) {
                fetch('../../api/social/follow.php?action=unfollow', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ user_id: userId })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        showNotification(`Unfollowed ${username}`, 'success');
                        location.reload();
                    }
                });
            }
        }
        
        function followBack(userId, btn) {
            fetch('../../api/social/follow.php?action=follow', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ user_id: userId })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    btn.innerHTML = '<i class="fas fa-check"></i> Request Sent';
                    btn.disabled = true;
                    showNotification('Follow request sent!', 'success');
                }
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
        
        function escapeHtml(str) {
            if (!str) return '';
            return str.replace(/[&<>]/g, function(m) {
                if (m === '&') return '&amp;';
                if (m === '<') return '&lt;';
                if (m === '>') return '&gt;';
                return m;
            });
        }
        
        const style = document.createElement('style');
        style.textContent = `@keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }`;
        document.head.appendChild(style);
    </script>
</body>
</html>