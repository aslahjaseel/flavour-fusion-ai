<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Handle actions
$action = $_GET['action'] ?? '';
$message = '';
$error = '';

// Create new list
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['create_list'])) {
    $list_name = sanitize($_POST['list_name'] ?? 'New Shopping List');
    
    try {
        $stmt = $db->prepare("
            INSERT INTO shopping_lists (user_id, list_name, created_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$user_id, $list_name]);
        $message = "Shopping list created successfully!";
        // Redirect to refresh page
        header("Location: shopping-lists.php?message=" . urlencode($message));
        exit();
    } catch (PDOException $e) {
        $error = "Failed to create list: " . $e->getMessage();
    }
}

// Delete list
if (isset($_GET['delete_list'])) {
    $list_id = intval($_GET['delete_list']);
    try {
        // Delete items first
        $stmt = $db->prepare("DELETE FROM shopping_list_items WHERE shopping_list_id = ?");
        $stmt->execute([$list_id]);
        
        // Delete list
        $stmt = $db->prepare("DELETE FROM shopping_lists WHERE id = ? AND user_id = ?");
        $stmt->execute([$list_id, $user_id]);
        $message = "List deleted successfully!";
        header("Location: shopping-lists.php?message=" . urlencode($message));
        exit();
    } catch (PDOException $e) {
        $error = "Failed to delete list: " . $e->getMessage();
    }
}

// Toggle item purchased status
if (isset($_GET['toggle_item'])) {
    $item_id = intval($_GET['toggle_item']);
    $list_id = isset($_GET['list_id']) ? intval($_GET['list_id']) : 0;
    try {
        $stmt = $db->prepare("
            UPDATE shopping_list_items 
            SET purchased = NOT purchased 
            WHERE id = ? AND shopping_list_id IN 
                (SELECT id FROM shopping_lists WHERE user_id = ?)
        ");
        $stmt->execute([$item_id, $user_id]);
        header("Location: shopping-lists.php?list_id=" . $list_id);
        exit();
    } catch (PDOException $e) {
        $error = "Failed to update item: " . $e->getMessage();
    }
}

// Remove item from list
if (isset($_GET['remove_item'])) {
    $item_id = intval($_GET['remove_item']);
    $list_id = isset($_GET['list_id']) ? intval($_GET['list_id']) : 0;
    try {
        $stmt = $db->prepare("
            DELETE FROM shopping_list_items 
            WHERE id = ? AND shopping_list_id IN 
                (SELECT id FROM shopping_lists WHERE user_id = ?)
        ");
        $stmt->execute([$item_id, $user_id]);
        $message = "Item removed from list!";
        header("Location: shopping-lists.php?list_id=" . $list_id . "&message=" . urlencode($message));
        exit();
    } catch (PDOException $e) {
        $error = "Failed to remove item: " . $e->getMessage();
    }
}

// Check for message in URL
if (isset($_GET['message'])) {
    $message = $_GET['message'];
}

// Get all shopping lists for user
$stmt = $db->prepare("
    SELECT sl.*, 
           COUNT(sli.id) as total_items,
           SUM(CASE WHEN sli.purchased = 1 THEN 1 ELSE 0 END) as purchased_items
    FROM shopping_lists sl
    LEFT JOIN shopping_list_items sli ON sl.id = sli.shopping_list_id
    WHERE sl.user_id = ?
    GROUP BY sl.id
    ORDER BY sl.created_at DESC
");
$stmt->execute([$user_id]);
$lists = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get items for a specific list if selected
$selected_list = isset($_GET['list_id']) ? intval($_GET['list_id']) : null;
$list_items = [];
$list_name = '';

if ($selected_list) {
    // Verify list belongs to user
    $stmt = $db->prepare("SELECT id, list_name FROM shopping_lists WHERE id = ? AND user_id = ?");
    $stmt->execute([$selected_list, $user_id]);
    $list_data = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if ($list_data) {
        $list_name = $list_data['list_name'];
        
        $stmt = $db->prepare("
            SELECT sli.*, i.name as ingredient_name, i.category
            FROM shopping_list_items sli
            JOIN ingredients i ON sli.ingredient_id = i.id
            WHERE sli.shopping_list_id = ?
            ORDER BY i.category, i.name
        ");
        $stmt->execute([$selected_list]);
        $list_items = $stmt->fetchAll(PDO::FETCH_ASSOC);
    } else {
        // Invalid list, redirect
        header("Location: shopping-lists.php");
        exit();
    }
}
?>

<!DOCTYPE html>
<html lang="en">
<head>

<!-- Dark Mode Styles -->
<link rel="stylesheet" href="/asdfgh/assets/css/dark-mode.css">

<!-- Dark Mode Script -->
<script src="/asdfgh/assets/js/dark-mode.js"></script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Shopping Lists - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
            font-family: 'Poppins', sans-serif;
        }

        body {
            background: #f8f9fa;
        }

        .shopping-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .page-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            flex-wrap: wrap;
            gap: 1rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 1rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }
        
        .btn-danger {
            background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);
            color: white;
        }
        
        .btn-sm {
            padding: 0.5rem 1rem;
            font-size: 0.9rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .lists-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .list-card {
            background: white;
            border-radius: 16px;
            padding: 1.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
            cursor: pointer;
            position: relative;
        }
        
        .list-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .list-card.active {
            border: 3px solid #667eea;
        }
        
        .list-icon {
            width: 50px;
            height: 50px;
            background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }
        
        .list-title {
            font-size: 1.3rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .list-stats {
            display: flex;
            gap: 1rem;
            color: #666;
            font-size: 0.9rem;
            margin-bottom: 1rem;
        }
        
        .progress-bar {
            height: 8px;
            background: #e2e8f0;
            border-radius: 4px;
            overflow: hidden;
            margin-bottom: 1rem;
        }
        
        .progress-fill {
            height: 100%;
            background: linear-gradient(90deg, #43e97b 0%, #38f9d7 100%);
            border-radius: 4px;
            transition: width 0.3s ease;
        }
        
        .list-actions {
            display: flex;
            gap: 0.5rem;
            position: absolute;
            top: 1rem;
            right: 1rem;
            opacity: 0;
            transition: opacity 0.3s ease;
        }
        
        .list-card:hover .list-actions {
            opacity: 1;
        }
        
        .list-actions button {
            background: white;
            border: none;
            width: 32px;
            height: 32px;
            border-radius: 8px;
            cursor: pointer;
            color: #666;
            transition: all 0.3s ease;
        }
        
        .list-actions button:hover {
            background: #f8f9fa;
            color: #667eea;
        }
        
        .list-actions button.delete:hover {
            color: #ef476f;
        }
        
        /* Items Section */
        .items-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        
        .items-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .items-header h2 {
            font-size: 1.8rem;
            color: #333;
        }
        
        .items-list {
            max-height: 500px;
            overflow-y: auto;
        }
        
        .item-row {
            display: flex;
            align-items: center;
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s ease;
        }
        
        .item-row:hover {
            background: #f8f9fa;
        }
        
        .item-row.purchased {
            opacity: 0.6;
        }
        
        .item-row.purchased .item-name {
            text-decoration: line-through;
        }
        
        .item-checkbox {
            margin-right: 1rem;
            width: 20px;
            height: 20px;
            cursor: pointer;
        }
        
        .item-details {
            flex: 1;
            display: flex;
            align-items: center;
            gap: 1rem;
            flex-wrap: wrap;
        }
        
        .item-quantity {
            font-weight: 600;
            color: #667eea;
            min-width: 80px;
        }
        
        .item-name {
            color: #333;
            font-weight: 500;
        }
        
        .item-category {
            font-size: 0.8rem;
            color: #666;
            background: #f8f9fa;
            padding: 0.3rem 0.8rem;
            border-radius: 12px;
        }
        
        .item-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .item-actions button {
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
            transition: color 0.3s ease;
            font-size: 1rem;
            padding: 0.3rem;
        }
        
        .item-actions button:hover {
            color: #ef476f;
        }
        
        .empty-items {
            text-align: center;
            padding: 3rem;
            color: #666;
        }
        
        .empty-items i {
            font-size: 3rem;
            color: #ccc;
            margin-bottom: 1rem;
        }
        
        /* Create List Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-content h2 {
            margin-bottom: 1.5rem;
            color: #333;
        }
        
        .modal-content input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 1rem;
            font-size: 1rem;
        }
        
        .modal-content input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
            border: 1px solid #c3e6cb;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
            border: 1px solid #f5c6cb;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .page-header {
                flex-direction: column;
                text-align: center;
            }
            
            .lists-grid {
                grid-template-columns: 1fr;
            }
            
            .item-row {
                flex-wrap: wrap;
            }
            
            .item-details {
                flex-wrap: wrap;
            }
        }

        /* Print styles */
        @media print {
            .navbar, .page-header button, .list-actions, .item-actions,
            .modal, .btn, .list-card {
                display: none !important;
            }
            
            .items-section {
                box-shadow: none;
                padding: 0;
            }
            
            .item-row {
                break-inside: avoid;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="shopping-page">
        <div class="container">
            <!-- Header with New List Button -->
            <div class="page-header">
                <h1>Shopping Lists</h1>
                <button class="btn btn-primary" onclick="openModal()">
                    <i class="fas fa-plus"></i> New List
                </button>
            </div>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($message); ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo htmlspecialchars($error); ?></div>
            <?php endif; ?>
            
            <!-- Lists Grid -->
            <?php if (empty($lists)): ?>
                <div class="empty-items">
                    <i class="fas fa-shopping-cart"></i>
                    <h3>No Shopping Lists Yet</h3>
                    <p>Click the "New List" button to create your first shopping list!</p>
                </div>
            <?php else: ?>
                <div class="lists-grid">
                    <?php foreach ($lists as $list): 
                        $progress = $list['total_items'] > 0 ? 
                            round(($list['purchased_items'] / $list['total_items']) * 100) : 0;
                    ?>
                        <div class="list-card <?php echo $selected_list == $list['id'] ? 'active' : ''; ?>" 
                             onclick="window.location.href='?list_id=<?php echo $list['id']; ?>'">
                            <div class="list-icon">
                                <i class="fas fa-shopping-basket"></i>
                            </div>
                            <h3 class="list-title"><?php echo htmlspecialchars($list['list_name']); ?></h3>
                            <div class="list-stats">
                                <span><i class="fas fa-box"></i> <?php echo $list['total_items']; ?> items</span>
                                <span><i class="fas fa-check-circle"></i> <?php echo $list['purchased_items']; ?> purchased</span>
                            </div>
                            <?php if ($list['total_items'] > 0): ?>
                                <div class="progress-bar">
                                    <div class="progress-fill" style="width: <?php echo $progress; ?>%"></div>
                                </div>
                            <?php endif; ?>
                            <div class="list-actions">
                                <button onclick="event.stopPropagation(); deleteList(<?php echo $list['id']; ?>, '<?php echo addslashes($list['list_name']); ?>')" class="delete">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
            
            <!-- Items Section -->
            <?php if ($selected_list && !empty($list_items)): ?>
                <div class="items-section">
                    <div class="items-header">
                        <h2><?php echo htmlspecialchars($list_name); ?></h2>
                        <button class="btn btn-secondary" onclick="window.print()">
                            <i class="fas fa-print"></i> Print
                        </button>
                    </div>
                    
                    <div class="items-list">
                        <?php foreach ($list_items as $item): ?>
                            <div class="item-row <?php echo $item['purchased'] ? 'purchased' : ''; ?>">
                                <input type="checkbox" class="item-checkbox" 
                                       <?php echo $item['purchased'] ? 'checked' : ''; ?>
                                       onchange="toggleItem(<?php echo $item['id']; ?>)">
                                <div class="item-details">
                                    <span class="item-quantity">
                                        <?php echo $item['quantity']; ?> <?php echo $item['unit']; ?>
                                    </span>
                                    <span class="item-name">
                                        <?php echo htmlspecialchars($item['ingredient_name']); ?>
                                    </span>
                                    <?php if ($item['category']): ?>
                                        <span class="item-category">
                                            <?php echo htmlspecialchars($item['category']); ?>
                                        </span>
                                    <?php endif; ?>
                                </div>
                                <div class="item-actions">
                                    <button onclick="removeItem(<?php echo $item['id']; ?>, '<?php echo addslashes($item['ingredient_name']); ?>')">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php elseif ($selected_list): ?>
                <div class="items-section">
                    <div class="items-header">
                        <h2><?php echo htmlspecialchars($list_name); ?></h2>
                    </div>
                    <div class="empty-items">
                        <i class="fas fa-box-open"></i>
                        <h3>This list is empty</h3>
                        <p>Add items from recipes to get started!</p>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create List Modal -->
    <div class="modal" id="createListModal">
        <div class="modal-content">
            <h2>Create New Shopping List</h2>
            <form method="POST" action="">
                <input type="text" name="list_name" placeholder="List Name (e.g., Weekly Groceries)" required>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" name="create_list" class="btn btn-primary">Create</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/common.js"></script>
    <script>
        function openModal() {
            document.getElementById('createListModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('createListModal').classList.remove('active');
        }
        
        function deleteList(listId, listName) {
            if (confirm(`Are you sure you want to delete "${listName}"?`)) {
                window.location.href = `?delete_list=${listId}`;
            }
        }
        
        function toggleItem(itemId) {
            const listId = <?php echo $selected_list ?: 0; ?>;
            window.location.href = `?list_id=${listId}&toggle_item=${itemId}`;
        }
        
        function removeItem(itemId, itemName) {
            if (confirm(`Remove "${itemName}" from the list?`)) {
                const listId = <?php echo $selected_list ?: 0; ?>;
                window.location.href = `?list_id=${listId}&remove_item=${itemId}`;
            }
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('createListModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>