<?php
session_start();
require_once '../../includes/functions.php';
requireLogin();

$collection_id = $_GET['id'] ?? 0;
if (!$collection_id) {
    header('Location: collections.php');
    exit();
}

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get collection details
$stmt = $db->prepare("
    SELECT c.*, u.username, u.full_name
    FROM recipe_collections c
    JOIN users u ON c.user_id = u.id
    WHERE c.id = ? AND (c.is_private = 0 OR c.user_id = ?)
");
$stmt->execute([$collection_id, $user_id]);
$collection = $stmt->fetch();

if (!$collection) {
    header('Location: collections.php');
    exit();
}

// Get recipes in collection
$stmt = $db->prepare("
    SELECT r.*, cr.notes, cr.added_at,
           u.username as author_name
    FROM collection_recipes cr
    JOIN recipes r ON cr.recipe_id = r.id
    LEFT JOIN users u ON r.author_id = u.id
    WHERE cr.collection_id = ?
    ORDER BY cr.added_at DESC
");
$stmt->execute([$collection_id]);
$recipes = $stmt->fetchAll();

$is_owner = ($collection['user_id'] == $user_id);
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($collection['name']); ?> - FlavorFusion AI</title>
    <link rel="stylesheet" href="../../style.css">
    <link rel="stylesheet" href="../../assets/css/dark-mode.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .collection-detail-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
        }
        
        .container {
            max-width: 1200px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .collection-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 3rem;
            border-radius: 20px;
            margin-bottom: 2rem;
            text-align: center;
        }
        
        .collection-header h1 {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .collection-meta {
            display: flex;
            justify-content: center;
            gap: 1rem;
            margin-top: 1rem;
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 1.5rem;
        }
        
        .recipe-card {
            background: var(--card-bg);
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 5px 20px rgba(0,0,0,0.05);
            transition: transform 0.3s ease;
        }
        
        .recipe-card:hover {
            transform: translateY(-5px);
        }
        
        .recipe-image {
            height: 160px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
        }
        
        .recipe-content {
            padding: 1rem;
        }
        
        .recipe-title {
            font-size: 1.1rem;
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        
        .recipe-title a {
            color: var(--text-primary);
            text-decoration: none;
        }
        
        .recipe-title a:hover {
            color: #667eea;
        }
        
        .recipe-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.75rem;
            color: var(--text-muted);
            margin-bottom: 0.5rem;
        }
        
        .remove-btn {
            background: none;
            border: none;
            color: #ef476f;
            cursor: pointer;
            font-size: 0.8rem;
            margin-top: 0.5rem;
            padding: 0.3rem 0.5rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .remove-btn:hover {
            background: #ef476f;
            color: white;
        }
        
        .empty-state {
            text-align: center;
            padding: 3rem;
            color: var(--text-secondary);
        }
        
        .empty-state i {
            font-size: 3rem;
            margin-bottom: 1rem;
        }
        
        .btn {
            padding: 0.6rem 1.2rem;
            border: none;
            border-radius: 25px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-block;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        @media (max-width: 768px) {
            .recipes-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../../includes/navbar.php'; ?>
    
    <div class="collection-detail-page">
        <div class="container">
            <div class="collection-header">
                <h1><i class="fas fa-folder"></i> <?php echo htmlspecialchars($collection['name']); ?></h1>
                <p><?php echo htmlspecialchars($collection['description'] ?: 'No description'); ?></p>
                <div class="collection-meta">
                    <span><i class="fas fa-user"></i> by <?php echo htmlspecialchars($collection['full_name'] ?: $collection['username']); ?></span>
                    <span><i class="fas fa-bookmark"></i> <?php echo count($recipes); ?> recipes</span>
                    <?php if ($collection['is_private']): ?>
                        <span><i class="fas fa-lock"></i> Private</span>
                    <?php endif; ?>
                </div>
                <?php if (!$is_owner && !$collection['is_private']): ?>
                    <div style="margin-top: 1rem;">
                        <button class="btn btn-primary" onclick="window.location.href='../recipe-search.php'">
                            <i class="fas fa-search"></i> Explore Recipes
                        </button>
                    </div>
                <?php endif; ?>
            </div>
            
            <?php if (empty($recipes)): ?>
                <div class="empty-state">
                    <i class="fas fa-book-open"></i>
                    <h3>No recipes in this collection yet</h3>
                    <?php if ($is_owner): ?>
                        <p>Start adding your favorite recipes!</p>
                        <a href="../recipe-search.php" class="btn btn-primary" style="margin-top: 1rem;">
                            <i class="fas fa-search"></i> Browse Recipes
                        </a>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <div class="recipes-grid">
                    <?php foreach ($recipes as $recipe): ?>
                        <div class="recipe-card">
                            <div class="recipe-image">
                                <i class="fas fa-utensils"></i>
                            </div>
                            <div class="recipe-content">
                                <div class="recipe-title">
                                    <a href="../recipe-detail.php?id=<?php echo $recipe['id']; ?>">
                                        <?php echo htmlspecialchars($recipe['title']); ?>
                                    </a>
                                </div>
                                <div class="recipe-meta">
                                    <span><i class="fas fa-clock"></i> <?php echo formatTime($recipe['total_time']); ?></span>
                                    <span><i class="fas fa-fire"></i> <?php echo $recipe['difficulty']; ?></span>
                                </div>
                                <?php if ($is_owner): ?>
                                    <button class="remove-btn" onclick="removeFromCollection(<?php echo $collection_id; ?>, <?php echo $recipe['id']; ?>, '<?php echo addslashes($recipe['title']); ?>')">
                                        <i class="fas fa-trash"></i> Remove from Collection
                                    </button>
                                <?php endif; ?>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script src="../../assets/js/dark-mode.js"></script>
    <script>
        function removeFromCollection(collectionId, recipeId, recipeTitle) {
            if (confirm(`Remove "${recipeTitle}" from this collection?`)) {
                fetch('../../api/social/collection.php?action=remove-recipe', {
                    method: 'POST',
                    headers: { 'Content-Type': 'application/json' },
                    body: JSON.stringify({
                        collection_id: collectionId,
                        recipe_id: recipeId
                    })
                })
                .then(response => response.json())
                .then(data => {
                    if (data.success) {
                        location.reload();
                    }
                });
            }
        }
    </script>
</body>
</html>