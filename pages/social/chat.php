<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$user_id = $_SESSION['user_id'];
$other_user_id = $_GET['user'] ?? 0;

if (!$other_user_id) {
    header('Location: messages.php');
    exit();
}

$db = getDBConnection();

// Get other user info
$stmt = $db->prepare("SELECT id, username, full_name, avatar_url FROM users WHERE id = ?");
$stmt->execute([$other_user_id]);
$other_user = $stmt->fetch();

if (!$other_user) {
    header('Location: messages.php');
    exit();
}
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Chat with <?php echo htmlspecialchars($other_user['full_name'] ?: $other_user['username']); ?> - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .chat-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
        }
        
        .container {
            max-width: 800px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .chat-header {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: var(--card-bg);
            border-radius: 16px;
            margin-bottom: 1rem;
            box-shadow: 0 2px 10px rgba(0,0,0,0.05);
        }
        
        .chat-header-avatar {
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
            position: relative;
        }
        
        .online-status {
            position: absolute;
            bottom: 2px;
            right: 2px;
            width: 12px;
            height: 12px;
            background: #ccc;
            border-radius: 50%;
            border: 2px solid var(--card-bg);
        }
        
        .online-status.online {
            background: #43e97b;
        }
        
        .chat-header-info {
            flex: 1;
        }
        
        .chat-header-name {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .chat-header-status {
            font-size: 0.8rem;
            color: var(--text-secondary);
        }
        
        .back-btn {
            background: none;
            border: none;
            font-size: 1.2rem;
            cursor: pointer;
            color: var(--text-primary);
            padding: 0.5rem;
            border-radius: 50%;
            transition: background 0.3s ease;
        }
        
        .back-btn:hover {
            background: var(--bg-tertiary);
        }
        
        .chat-messages {
            background: var(--card-bg);
            border-radius: 16px;
            height: 500px;
            overflow-y: auto;
            padding: 1rem;
            margin-bottom: 1rem;
        }
        
        .message {
            display: flex;
            margin-bottom: 1rem;
            animation: fadeIn 0.3s ease;
        }
        
        .message.sent {
            justify-content: flex-end;
        }
        
        .message-bubble {
            max-width: 70%;
            padding: 0.8rem 1rem;
            border-radius: 18px;
            position: relative;
        }
        
        .message.sent .message-bubble {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border-bottom-right-radius: 4px;
        }
        
        .message.received .message-bubble {
            background: var(--bg-tertiary);
            color: var(--text-primary);
            border-bottom-left-radius: 4px;
        }
        
        .message-time {
            font-size: 0.65rem;
            margin-top: 0.3rem;
            opacity: 0.7;
            text-align: right;
        }
        
        .chat-input-area {
            display: flex;
            gap: 0.5rem;
            background: var(--card-bg);
            padding: 1rem;
            border-radius: 16px;
        }
        
        .chat-input {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid var(--border-color);
            border-radius: 25px;
            background: var(--input-bg);
            color: var(--text-primary);
            resize: none;
            font-family: inherit;
        }
        
        .chat-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .send-btn {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            width: 45px;
            height: 45px;
            border-radius: 50%;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .send-btn:hover {
            transform: scale(1.05);
        }
        
        .typing-indicator {
            padding: 0.5rem 1rem;
            font-size: 0.8rem;
            color: var(--text-secondary);
            font-style: italic;
        }
        
        @keyframes fadeIn {
            from { opacity: 0; transform: translateY(10px); }
            to { opacity: 1; transform: translateY(0); }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .message-bubble {
                max-width: 85%;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="chat-page">
        <div class="container">
            <div class="chat-header">
                <button class="back-btn" onclick="window.location.href='messages.php'">
                    <i class="fas fa-arrow-left"></i>
                </button>
                <div class="chat-header-avatar">
                    <?php echo strtoupper(substr($other_user['username'], 0, 1)); ?>
                    <span class="online-status" id="onlineStatus"></span>
                </div>
                <div class="chat-header-info">
                    <div class="chat-header-name"><?php echo htmlspecialchars($other_user['full_name'] ?: $other_user['username']); ?></div>
                    <div class="chat-header-status" id="statusText">Loading...</div>
                </div>
            </div>
            
            <div class="chat-messages" id="chatMessages">
                <div style="text-align: center; padding: 2rem; color: var(--text-muted);">
                    <i class="fas fa-spinner fa-spin"></i> Loading messages...
                </div>
            </div>
            
            <div class="chat-input-area">
                <textarea class="chat-input" id="messageInput" placeholder="Type a message..." rows="1" onkeypress="handleKeyPress(event)"></textarea>
                <button class="send-btn" onclick="sendMessage()">
                    <i class="fas fa-paper-plane"></i>
                </button>
            </div>
            <div class="typing-indicator" id="typingIndicator" style="display: none;">
                <i class="fas fa-ellipsis-h"></i> Typing...
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <script>
        const otherUserId = <?php echo $other_user_id; ?>;
        let lastMessageId = 0;
        let isTyping = false;
        let typingTimeout = null;
        
        // Load messages
        function loadMessages() {
            fetch(`../../api/social/chat.php?action=get-conversation&user_id=${otherUserId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        displayMessages(data.messages);
                        updateOnlineStatus(data.user?.is_online);
                        scrollToBottom();
                    }
                });
        }
        
        function displayMessages(messages) {
            const container = document.getElementById('chatMessages');
            
            if (messages.length === 0) {
                container.innerHTML = '<div style="text-align: center; padding: 2rem; color: var(--text-muted);">No messages yet. Start the conversation!</div>';
                return;
            }
            
            container.innerHTML = messages.map(msg => `
                <div class="message ${msg.sender_id == <?php echo $user_id; ?> ? 'sent' : 'received'}">
                    <div class="message-bubble">
                        ${escapeHtml(msg.message)}
                        <div class="message-time">${formatTime(msg.created_at)}</div>
                    </div>
                </div>
            `).join('');
            
            if (messages.length > 0) {
                lastMessageId = messages[messages.length - 1].id;
            }
        }
        
        function sendMessage() {
            const input = document.getElementById('messageInput');
            const message = input.value.trim();
            
            if (!message) return;
            
            input.value = '';
            input.style.height = 'auto';
            
            fetch('../../api/social/chat.php?action=send', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    receiver_id: otherUserId,
                    message: message
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    loadMessages();
                    stopTyping();
                }
            });
        }
        
        function handleKeyPress(event) {
            if (event.key === 'Enter' && !event.shiftKey) {
                event.preventDefault();
                sendMessage();
            } else {
                sendTypingIndicator();
            }
        }
        
        function sendTypingIndicator() {
            if (!isTyping) {
                isTyping = true;
                fetch('../../api/social/chat.php?action=update-status', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ is_typing: true })
                });
            }
            
            clearTimeout(typingTimeout);
            typingTimeout = setTimeout(() => {
                stopTyping();
            }, 2000);
        }
        
        function stopTyping() {
            isTyping = false;
            fetch('../../api/social/chat.php?action=update-status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ is_typing: false })
            });
        }
        
        function updateOnlineStatus(isOnline) {
            const statusDot = document.getElementById('onlineStatus');
            const statusText = document.getElementById('statusText');
            
            if (isOnline) {
                statusDot.classList.add('online');
                statusText.textContent = 'Online';
            } else {
                statusDot.classList.remove('online');
                statusText.textContent = 'Offline';
            }
        }
        
        function scrollToBottom() {
            const container = document.getElementById('chatMessages');
            container.scrollTop = container.scrollHeight;
        }
        
        function formatTime(datetime) {
            const date = new Date(datetime);
            const now = new Date();
            const diff = now - date;
            
            if (diff < 60000) return 'Just now';
            if (diff < 3600000) return Math.floor(diff / 60000) + ' min ago';
            if (diff < 86400000) return date.toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' });
            return date.toLocaleDateString();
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
        
        // Auto-resize textarea
        document.getElementById('messageInput').addEventListener('input', function() {
            this.style.height = 'auto';
            this.style.height = Math.min(this.scrollHeight, 100) + 'px';
        });
        
        // Poll for new messages every 3 seconds
        loadMessages();
        setInterval(() => {
            loadMessages();
            checkOnlineStatus();
        }, 3000);
        
        function checkOnlineStatus() {
            fetch(`../../api/social/chat.php?action=check-online&user_ids=${otherUserId}`)
                .then(response => response.json())
                .then(data => {
                    if (data.success && data.status.length > 0) {
                        updateOnlineStatus(data.status[0].is_online == 1);
                    }
                });
        }
        
        // Update user online status when leaving page
        window.addEventListener('beforeunload', function() {
            fetch('../../api/social/chat.php?action=update-status', {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ is_online: 0 }),
                keepalive: true
            });
        });
        
        // Set user online when page loads
        fetch('../../api/social/chat.php?action=update-status', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ is_online: 1 })
        });
    </script>
</body>
</html>