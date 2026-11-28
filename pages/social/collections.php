<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get user's collections
$stmt = $db->prepare("
    SELECT c.*, COUNT(cr.recipe_id) as recipe_count
    FROM recipe_collections c
    LEFT JOIN collection_recipes cr ON c.id = cr.collection_id
    WHERE c.user_id = ?
    GROUP BY c.id
    ORDER BY c.created_at DESC
");
$stmt->execute([$user_id]);
$collections = $stmt->fetchAll();
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>My Collections - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="../../assets/css/social.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .collections-page {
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
            flex-wrap: wrap;
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .page-header h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .collections-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .collection-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s ease, box-shadow 0.3s ease;
            cursor: pointer;
        }
        
        .collection-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 15px 40px rgba(0,0,0,0.1);
        }
        
        .collection-cover {
            height: 140px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
            position: relative;
        }
        
        .collection-cover .fa-lock {
            position: absolute;
            top: 1rem;
            right: 1rem;
            font-size: 1rem;
            background: rgba(0,0,0,0.3);
            padding: 0.3rem;
            border-radius: 50%;
        }
        
        .collection-info {
            padding: 1rem;
        }
        
        .collection-name {
            font-size: 1.2rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        
        .collection-desc {
            font-size: 0.85rem;
            color: var(--text-secondary);
            margin-bottom: 0.5rem;
            display: -webkit-box;
            -webkit-line-clamp: 2;
            -webkit-box-orient: vertical;
            overflow: hidden;
        }
        
        .collection-stats {
            display: flex;
            gap: 1rem;
            font-size: 0.8rem;
            color: var(--text-muted);
        }
        
        .collection-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 1rem;
            padding-top: 0.5rem;
            border-top: 1px solid var(--border-color);
        }
        
        .collection-actions button {
            background: none;
            border: none;
            cursor: pointer;
            color: var(--text-secondary);
            padding: 0.3rem 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .collection-actions button:hover {
            background: var(--bg-tertiary);
            color: #ef476f;
        }
        
        /* Modal Styles */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 10000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: var(--card-bg);
            border-radius: 20px;
            padding: 2rem;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-content h2 {
            margin-bottom: 1rem;
        }
        
        .modal-content input,
        .modal-content textarea {
            width: 100%;
            padding: 0.8rem;
            margin-bottom: 1rem;
            border: 2px solid var(--border-color);
            border-radius: 10px;
            background: var(--input-bg);
            color: var(--text-primary);
        }
        
        .modal-content label {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            margin-bottom: 1rem;
            cursor: pointer;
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
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: var(--bg-tertiary);
            color: var(--text-primary);
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
            margin-top: 1rem;
        }
        
        @media (max-width: 768px) {
            .collections-grid {
                grid-template-columns: 1fr;
            }
            
            .page-header {
                flex-direction: column;
                text-align: center;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="collections-page">
        <div class="container">
            <div class="page-header">
                <h1><i class="fas fa-folder"></i> My Recipe Collections</h1>
                <button class="btn btn-primary" onclick="openCreateModal()">
                    <i class="fas fa-plus"></i> New Collection
                </button>
            </div>
            
            <?php if (empty($collections)): ?>
                <div class="empty-state">
                    <i class="fas fa-folder-open"></i>
                    <h3>No collections yet</h3>
                    <p>Create collections to organize your favorite recipes!</p>
                    <button class="btn btn-primary" onclick="openCreateModal()" style="margin-top: 1rem;">
                        <i class="fas fa-plus"></i> Create Your First Collection
                    </button>
                </div>
            <?php else: ?>
                <div class="collections-grid" id="collectionsGrid">
                    <?php foreach ($collections as $collection): ?>
                        <div class="collection-card" onclick="viewCollection(<?php echo $collection['id']; ?>)">
                            <div class="collection-cover">
                                <i class="fas fa-utensils"></i>
                                <?php if ($collection['is_private']): ?>
                                    <i class="fas fa-lock"></i>
                                <?php endif; ?>
                            </div>
                            <div class="collection-info">
                                <div class="collection-name"><?php echo htmlspecialchars($collection['name']); ?></div>
                                <div class="collection-desc"><?php echo htmlspecialchars($collection['description'] ?: 'No description'); ?></div>
                                <div class="collection-stats">
                                    <span><i class="fas fa-bookmark"></i> <?php echo $collection['recipe_count']; ?> recipes</span>
                                </div>
                                <div class="collection-actions">
                                    <button onclick="event.stopPropagation(); editCollection(<?php echo $collection['id']; ?>, '<?php echo addslashes($collection['name']); ?>', '<?php echo addslashes($collection['description']); ?>', <?php echo $collection['is_private']; ?>)">
                                        <i class="fas fa-edit"></i> Edit
                                    </button>
                                    <button onclick="event.stopPropagation(); deleteCollection(<?php echo $collection['id']; ?>, '<?php echo addslashes($collection['name']); ?>')">
                                        <i class="fas fa-trash"></i> Delete
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Create/Edit Collection Modal -->
    <div class="modal" id="collectionModal">
        <div class="modal-content">
            <h2 id="modalTitle">Create New Collection</h2>
            <input type="hidden" id="collectionId" value="0">
            <input type="text" id="collectionName" placeholder="Collection Name" required>
            <textarea id="collectionDesc" placeholder="Description (optional)" rows="3"></textarea>
            <label>
                <input type="checkbox" id="collectionPrivate"> Make this collection private
            </label>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                <button class="btn btn-primary" onclick="saveCollection()">Save</button>
            </div>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <script>
        let currentCollectionId = 0;
        
        function openCreateModal() {
            currentCollectionId = 0;
            document.getElementById('modalTitle').textContent = 'Create New Collection';
            document.getElementById('collectionId').value = '';
            document.getElementById('collectionName').value = '';
            document.getElementById('collectionDesc').value = '';
            document.getElementById('collectionPrivate').checked = false;
            document.getElementById('collectionModal').classList.add('active');
        }
        
        function editCollection(id, name, desc, isPrivate) {
            currentCollectionId = id;
            document.getElementById('modalTitle').textContent = 'Edit Collection';
            document.getElementById('collectionId').value = id;
            document.getElementById('collectionName').value = name;
            document.getElementById('collectionDesc').value = desc;
            document.getElementById('collectionPrivate').checked = isPrivate == 1;
            document.getElementById('collectionModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('collectionModal').classList.remove('active');
        }
        
        function saveCollection() {
            const name = document.getElementById('collectionName').value.trim();
            const desc = document.getElementById('collectionDesc').value;
            const isPrivate = document.getElementById('collectionPrivate').checked ? 1 : 0;
            const collectionId = document.getElementById('collectionId').value;
            
            if (!name) {
                alert('Please enter a collection name');
                return;
            }
            
            const action = collectionId ? 'update' : 'create';
            const url = '../../api/social/collection.php?action=' + action;
            
            fetch(url, {
                method: 'POST',
                headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({
                    collection_id: collectionId,
                    name: name,
                    description: desc,
                    is_private: isPrivate
                })
            })
            .then(response => response.json())
            .then(data => {
                if (data.success) {
                    closeModal();
                    location.reload();
                } else {
                    alert(data.message);
                }
            });
        }
        
        function deleteCollection(id, name) {
            if (confirm(`Are you sure you want to delete "${name}" collection?`)) {
                fetch('../../api/social/collection.php?action=delete', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({ collection_id: id })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }
        
        function viewCollection(id) {
            window.location.href = `collection-detail.php?id=${id}`;
        }
        
        // Close modal on outside click
        window.onclick = function(event) {
            const modal = document.getElementById('collectionModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>