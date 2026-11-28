<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get saved recipes
$stmt = $db->prepare("
    SELECT r.*, sr.saved_at, sr.notes as saved_notes,
           c.name as category_name, u.username as author_name
    FROM saved_recipes sr
    JOIN recipes r ON sr.recipe_id = r.id
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.author_id = u.id
    WHERE sr.user_id = ?
    ORDER BY sr.saved_at DESC
");
$stmt->execute([$user_id]);
$saved_recipes = $stmt->fetchAll();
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
    <title>Saved Recipes - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .saved-recipes-page {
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
            margin-bottom: 3rem;
            text-align: center;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .subtitle {
            color: #666;
            font-size: 1.1rem;
        }
        
        .header-stats {
            display: flex;
            justify-content: center;
            gap: 3rem;
            margin-top: 2rem;
        }
        
        .stat {
            text-align: center;
        }
        
        .stat-number {
            display: block;
            font-size: 2rem;
            font-weight: 700;
            color: #667eea;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
            max-width: 500px;
            margin: 0 auto;
        }
        
        .empty-state-icon {
            width: 80px;
            height: 80px;
            margin: 0 auto 1.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2rem;
            color: white;
        }
        
        .empty-state-actions {
            display: flex;
            gap: 1rem;
            justify-content: center;
            margin-top: 2rem;
        }
        
        .saved-recipes-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(350px, 1fr));
            gap: 2rem;
            margin-bottom: 4rem;
        }
        
        .saved-recipe-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            position: relative;
            transition: transform 0.3s ease, box-shadow 0.3s ease;
        }
        
        .saved-recipe-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 20px 40px rgba(0,0,0,0.15);
        }
        
        .recipe-color {
            height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }
        
        .saved-badge {
            position: absolute;
            top: 1rem;
            right: 1rem;
            background: rgba(255,255,255,0.9);
            padding: 0.5rem 1rem;
            border-radius: 20px;
            font-size: 0.8rem;
            color: #667eea;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recipe-info {
            padding: 1.5rem;
        }
        
        .recipe-info h3 {
            margin-bottom: 0.8rem;
            color: #333;
        }
        
        .recipe-meta {
            display: flex;
            flex-wrap: wrap;
            gap: 0.8rem;
            margin-bottom: 1rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .category-tag {
            background: #e2e8f0;
            padding: 0.2rem 0.8rem;
            border-radius: 12px;
            font-size: 0.8rem;
        }
        
        .saved-notes {
            background: #f8f9fa;
            padding: 0.8rem;
            border-radius: 8px;
            margin-bottom: 1rem;
            font-style: italic;
            display: flex;
            gap: 0.5rem;
            color: #555;
        }
        
        .saved-notes i {
            color: #667eea;
        }
        
        .recipe-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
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
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .collection-stats {
            background: white;
            padding: 2rem;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-top: 3rem;
        }
        
        .collection-stats h3 {
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .stats-cards {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(250px, 1fr));
            gap: 1.5rem;
        }
        
        .stat-card {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 1rem;
            background: #f8f9fa;
            border-radius: 12px;
        }
        
        .stat-card .stat-icon {
            width: 50px;
            height: 50px;
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }
        
        .stat-content h4 {
            margin-bottom: 0.3rem;
            font-size: 1rem;
        }
        
        .stat-content p {
            font-weight: 600;
            color: #333;
        }
        
        .stat-content small {
            color: #666;
            font-size: 0.8rem;
        }
        
        /* Toast Notifications */
        .toast-container {
            position: fixed;
            top: 20px;
            right: 20px;
            z-index: 9999;
        }
        
        .toast {
            background: white;
            color: #333;
            padding: 1rem 1.5rem;
            border-radius: 10px;
            margin-bottom: 0.5rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.2);
            display: flex;
            align-items: center;
            gap: 0.8rem;
            animation: slideIn 0.3s ease;
            border-left: 4px solid;
        }
        
        .toast.success { border-left-color: #43e97b; }
        .toast.error { border-left-color: #ef476f; }
        .toast.info { border-left-color: #4facfe; }
        
        @keyframes slideIn {
            from { transform: translateX(100%); opacity: 0; }
            to { transform: translateX(0); opacity: 1; }
        }
        
        @keyframes slideOut {
            from { transform: translateX(0); opacity: 1; }
            to { transform: translateX(100%); opacity: 0; }
        }
        
        @keyframes fadeOut {
            from { opacity: 1; transform: scale(1); }
            to { opacity: 0; transform: scale(0.9); }
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .header-stats {
                flex-direction: column;
                gap: 1.5rem;
            }
            
            .saved-recipes-grid {
                grid-template-columns: 1fr;
            }
            
            .empty-state-actions {
                flex-direction: column;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="saved-recipes-page">
        <div class="container">
            <!-- Header -->
            <div class="page-header">
                <h1>Your Saved Recipes</h1>
                <p class="subtitle">All your favorite recipes in one place</p>
                <div class="header-stats">
                    <div class="stat">
                        <span class="stat-number"><?php echo count($saved_recipes); ?></span>
                        <span class="stat-label">Recipes Saved</span>
                    </div>
                    <?php if (!empty($saved_recipes)): ?>
                        <?php
                        $oldest = strtotime($saved_recipes[count($saved_recipes)-1]['saved_at']);
                        $newest = strtotime($saved_recipes[0]['saved_at']);
                        $days = round(($newest - $oldest) / (60 * 60 * 24));
                        ?>
                        <div class="stat">
                            <span class="stat-number"><?php echo $days; ?></span>
                            <span class="stat-label">Days of Collection</span>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <?php if (empty($saved_recipes)): ?>
                <!-- Empty State -->
                <div class="empty-state">
                    <div class="empty-state-icon">
                        <i class="far fa-heart"></i>
                    </div>
                    <h2>No Saved Recipes Yet</h2>
                    <p>Start saving your favorite recipes to see them here!</p>
                    <div class="empty-state-actions">
                        <a href="recipe-search.php" class="btn btn-primary">
                            <i class="fas fa-search"></i> Browse Recipes
                        </a>
                        <a href="recipe-generator.php" class="btn btn-secondary">
                            <i class="fas fa-magic"></i> Generate Recipes
                        </a>
                    </div>
                </div>
            <?php else: ?>
                <!-- Saved Recipes Grid -->
                <div class="saved-recipes-grid">
                    <?php foreach ($saved_recipes as $recipe): ?>
                        <div class="saved-recipe-card" data-recipe-id="<?php echo $recipe['id']; ?>">
                            <!-- Recipe Image/Color -->
                            <div class="recipe-color" 
                                 style="background: linear-gradient(135deg, 
                                     <?php echo getAvatarColor($recipe['id']); ?> 0%, 
                                     <?php echo darkenColor(getAvatarColor($recipe['id']), 20); ?> 100%);">
                                <i class="fas fa-utensils"></i>
                            </div>
                            
                            <!-- Saved Badge -->
                            <div class="saved-badge" title="Saved on <?php echo date('M d, Y', strtotime($recipe['saved_at'])); ?>">
                                <i class="fas fa-heart"></i>
                                <?php echo time_ago($recipe['saved_at']); ?>
                            </div>
                            
                            <!-- Recipe Info -->
                            <div class="recipe-info">
                                <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                <div class="recipe-meta">
                                    <span><i class="far fa-clock"></i> <?php echo formatTime($recipe['total_time']); ?></span>
                                    <span><i class="fas fa-users"></i> <?php echo $recipe['servings']; ?> servings</span>
                                    <?php if ($recipe['category_name']): ?>
                                        <span class="category-tag"><?php echo $recipe['category_name']; ?></span>
                                    <?php endif; ?>
                                </div>
                                
                                <?php if (!empty($recipe['saved_notes'])): ?>
                                    <div class="saved-notes">
                                        <i class="fas fa-sticky-note"></i>
                                        <p>"<?php echo htmlspecialchars($recipe['saved_notes']); ?>"</p>
                                    </div>
                                <?php endif; ?>
                                
                                <!-- Actions -->
                                <div class="recipe-actions">
                                    <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" 
                                       class="btn btn-primary btn-sm">
                                        <i class="fas fa-eye"></i> View
                                    </a>
                                    <button class="btn btn-danger btn-sm unsave-btn" 
                                            data-recipe-id="<?php echo $recipe['id']; ?>">
                                        <i class="fas fa-trash"></i> Remove
                                    </button>
                                </div>
                            </div>
                        </div>
                    <?php endforeach; ?>
                </div>
                
                <!-- Collection Stats -->
                <div class="collection-stats">
                    <h3><i class="fas fa-chart-pie"></i> Collection Statistics</h3>
                    <div class="stats-cards">
                        <?php
                        // Count by category
                        $category_counts = [];
                        $difficulty_counts = [];
                        $total_time = 0;
                        
                        foreach ($saved_recipes as $recipe) {
                            $category = $recipe['category_name'] ?: 'Uncategorized';
                            $category_counts[$category] = ($category_counts[$category] ?? 0) + 1;
                            
                            $difficulty = $recipe['difficulty'] ?: 'Unknown';
                            $difficulty_counts[$difficulty] = ($difficulty_counts[$difficulty] ?? 0) + 1;
                            
                            $total_time += $recipe['total_time'];
                        }
                        
                        // Find most common category
                        arsort($category_counts);
                        $top_category = key($category_counts);
                        
                        // Find most common difficulty
                        arsort($difficulty_counts);
                        $top_difficulty = key($difficulty_counts);
                        ?>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                                <i class="fas fa-tag"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Top Category</h4>
                                <p><?php echo $top_category; ?></p>
                                <small><?php echo $category_counts[$top_category]; ?> recipes</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                                <i class="fas fa-fire"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Most Common</h4>
                                <p><?php echo $top_difficulty; ?> Difficulty</p>
                                <small><?php echo $difficulty_counts[$top_difficulty]; ?> recipes</small>
                            </div>
                        </div>
                        
                        <div class="stat-card">
                            <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                                <i class="fas fa-clock"></i>
                            </div>
                            <div class="stat-content">
                                <h4>Total Cooking Time</h4>
                                <p><?php echo formatTime($total_time); ?></p>
                                <small>Across all recipes</small>
                            </div>
                        </div>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>

    <script src="../assets/js/common.js"></script>
    <script>
    document.addEventListener('DOMContentLoaded', function() {
        // Function to show notification
        function showNotification(message, type) {
            // Remove existing notifications
            document.querySelectorAll('.toast').forEach(t => t.remove());
            
            const toast = document.createElement('div');
            toast.className = `toast ${type}`;
            let icon = type === 'success' ? 'check-circle' : (type === 'error' ? 'exclamation-circle' : 'info-circle');
            toast.innerHTML = `<i class="fas fa-${icon}"></i> ${message}`;
            
            const container = document.querySelector('.toast-container') || (() => {
                const c = document.createElement('div');
                c.className = 'toast-container';
                document.body.appendChild(c);
                return c;
            })();
            
            container.appendChild(toast);
            
            setTimeout(() => {
                toast.style.animation = 'slideOut 0.3s ease forwards';
                setTimeout(() => toast.remove(), 300);
            }, 3000);
        }
        
        // ========== UNSAVE BUTTON FUNCTIONALITY ==========
        const unsaveBtns = document.querySelectorAll('.unsave-btn');
        console.log('Found unsave buttons:', unsaveBtns.length);
        
        unsaveBtns.forEach(btn => {
            // Remove existing listeners by cloning
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);
            
            newBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const recipeId = this.dataset.recipeId;
                const recipeCard = this.closest('.saved-recipe-card');
                const recipeName = recipeCard?.querySelector('.recipe-info h3')?.innerText || 'this recipe';
                
                console.log('Unsave button clicked for recipe:', recipeId);
                
                if (confirm(`Are you sure you want to remove "${recipeName}" from your saved collection?`)) {
                    // Disable button while processing
                    this.disabled = true;
                    this.innerHTML = '<i class="fas fa-spinner fa-spin"></i> Removing...';
                    
                    // Send AJAX request to unsave
                    fetch('../api/controllers/recipes.php?action=unsave', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                        },
                        credentials: 'include',
                        body: JSON.stringify({
                            recipe_id: parseInt(recipeId)
                        })
                    })
                    .then(response => {
                        console.log('Response status:', response.status);
                        return response.json();
                    })
                    .then(data => {
                        console.log('Unsave response:', data);
                        
                        if (data.success) {
                            // Remove card with animation
                            recipeCard.style.animation = 'fadeOut 0.3s ease forwards';
                            setTimeout(() => {
                                recipeCard.remove();
                                
                                // Update count
                                const countEl = document.querySelector('.stat-number');
                                if (countEl) {
                                    const currentCount = parseInt(countEl.textContent);
                                    countEl.textContent = currentCount - 1;
                                }
                                
                                // Show success message
                                showNotification('Recipe removed from saved!', 'success');
                                
                                // If no more saved recipes, reload page to show empty state
                                const remainingCards = document.querySelectorAll('.saved-recipe-card').length;
                                if (remainingCards === 0) {
                                    window.location.reload();
                                }
                            }, 300);
                        } else {
                            showNotification(data.message || 'Failed to remove recipe', 'error');
                            // Re-enable button
                            this.disabled = false;
                            this.innerHTML = '<i class="fas fa-trash"></i> Remove';
                        }
                    })
                    .catch(error => {
                        console.error('Error:', error);
                        showNotification('Network error', 'error');
                        // Re-enable button
                        this.disabled = false;
                        this.innerHTML = '<i class="fas fa-trash"></i> Remove';
                    });
                }
            });
        });
        
        console.log('Saved recipes page loaded');
    });
    </script>
</body>
</html>

<?php
function time_ago($datetime) {
    $time = strtotime($datetime);
    $now = time();
    $diff = $now - $time;
    
    if ($diff < 60) {
        return 'Just now';
    } elseif ($diff < 3600) {
        $mins = floor($diff / 60);
        return $mins . ' minute' . ($mins > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 86400) {
        $hours = floor($diff / 3600);
        return $hours . ' hour' . ($hours > 1 ? 's' : '') . ' ago';
    } elseif ($diff < 604800) {
        $days = floor($diff / 86400);
        return $days . ' day' . ($days > 1 ? 's' : '') . ' ago';
    } else {
        return date('M d, Y', $time);
    }
}
?>