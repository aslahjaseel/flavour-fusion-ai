<?php
session_start();
require_once '../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];
$username = $_SESSION['username'];

// Get user data
$stmt = $db->prepare("SELECT * FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user = $stmt->fetch(PDO::FETCH_ASSOC);

// Get saved recipes count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM saved_recipes WHERE user_id = ?");
$stmt->execute([$user_id]);
$saved_result = $stmt->fetch(PDO::FETCH_ASSOC);
$saved_count = $saved_result['count'] ?? 0;

// Get created recipes count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM recipes WHERE author_id = ?");
$stmt->execute([$user_id]);
$created_result = $stmt->fetch(PDO::FETCH_ASSOC);
$created_count = $created_result['count'] ?? 0;

// Get unique ingredients count from user's recipes
$stmt = $db->prepare("
    SELECT COUNT(DISTINCT ri.ingredient_id) as count 
    FROM recipe_ingredients ri 
    JOIN recipes r ON ri.recipe_id = r.id 
    WHERE r.author_id = ?
");
$stmt->execute([$user_id]);
$ingredient_result = $stmt->fetch(PDO::FETCH_ASSOC);
$ingredient_count = $ingredient_result['count'] ?? 0;

// Get total meal plans count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM meal_plans WHERE user_id = ?");
$stmt->execute([$user_id]);
$meal_plan_count = $stmt->fetchColumn();

// Get recent recipes (last 6)
$stmt = $db->prepare("
    SELECT r.*, c.name as category_name, u.username as author_name
    FROM recipes r 
    LEFT JOIN categories c ON r.category_id = c.id 
    LEFT JOIN users u ON r.author_id = u.id
    WHERE r.is_public = 1 OR r.author_id = ? 
    ORDER BY r.created_at DESC 
    LIMIT 6
");
$stmt->execute([$user_id]);
$recent_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get recent activity
$stmt = $db->prepare("
    (SELECT 'recipe' as type, title as name, created_at, 'fa-utensils' as icon
     FROM recipes WHERE author_id = ?)
    UNION ALL
    (SELECT 'save' as type, r.title as name, sr.saved_at as created_at, 'fa-heart' as icon
     FROM saved_recipes sr
     JOIN recipes r ON sr.recipe_id = r.id
     WHERE sr.user_id = ?)
    UNION ALL
    (SELECT 'rating' as type, r.title as name, rt.created_at, 'fa-star' as icon
     FROM ratings rt
     JOIN recipes r ON rt.recipe_id = r.id
     WHERE rt.user_id = ?)
    ORDER BY created_at DESC
    LIMIT 5
");
$stmt->execute([$user_id, $user_id, $user_id]);
$activities = $stmt->fetchAll(PDO::FETCH_ASSOC);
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
    <title>Dashboard - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link href="https://fonts.googleapis.com/css2?family=Poppins:wght@300;400;500;600;700&display=swap" rel="stylesheet">
    <style>
        * {
            margin: 0;
            padding: 0;
            box-sizing: border-box;
        }

        body {
            font-family: 'Poppins', sans-serif;
            background: #f8fafc;
        }

        /* Dashboard Container */
        .dashboard-container {
            padding: 100px 2rem 2rem;
            max-width: 1400px;
            margin: 0 auto;
        }

        /* Welcome Section */
        .welcome-section {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 24px;
            padding: 2rem 2.5rem;
            margin-bottom: 2rem;
            color: white;
            position: relative;
            overflow: hidden;
        }

        .welcome-section::before {
            content: '';
            position: absolute;
            top: -50%;
            right: -20%;
            width: 300px;
            height: 300px;
            background: rgba(255,255,255,0.1);
            border-radius: 50%;
        }

        .welcome-section h1 {
            font-size: 2.2rem;
            margin-bottom: 0.5rem;
            position: relative;
            z-index: 1;
        }

        .welcome-section .subtitle {
            font-size: 1.1rem;
            opacity: 0.9;
            position: relative;
            z-index: 1;
        }

        .welcome-date {
            position: absolute;
            top: 2rem;
            right: 2rem;
            font-size: 1rem;
            opacity: 0.8;
        }

        /* Stats Grid */
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(220px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2.5rem;
        }

        .stat-card {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
            transition: all 0.3s ease;
            position: relative;
            overflow: hidden;
        }

        .stat-card:hover {
            transform: translateY(-5px);
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }

        .stat-icon {
            width: 55px;
            height: 55px;
            border-radius: 15px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.5rem;
            color: white;
            margin-bottom: 1rem;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #1e293b;
            margin-bottom: 0.3rem;
        }

        .stat-label {
            color: #64748b;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 0.5px;
        }

        .stat-trend {
            position: absolute;
            bottom: 1rem;
            right: 1rem;
            font-size: 0.8rem;
            color: #94a3b8;
        }

        /* Section Title */
        .section-title {
            font-size: 1.5rem;
            margin-bottom: 1.5rem;
            color: #1e293b;
            display: flex;
            align-items: center;
            gap: 0.8rem;
        }

        .section-title i {
            color: #667eea;
            font-size: 1.3rem;
        }

        /* Quick Actions */
        .quick-actions {
            margin-bottom: 2.5rem;
        }

        .actions-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(240px, 1fr));
            gap: 1.2rem;
        }

        .action-card {
            background: white;
            border-radius: 16px;
            padding: 1.2rem 1.5rem;
            text-decoration: none;
            color: inherit;
            display: flex;
            align-items: center;
            gap: 1rem;
            transition: all 0.3s ease;
            border: 1px solid #e2e8f0;
        }

        .action-card:hover {
            transform: translateY(-3px);
            border-color: #667eea;
            box-shadow: 0 10px 25px rgba(102, 126, 234, 0.1);
        }

        .action-icon {
            width: 45px;
            height: 45px;
            border-radius: 12px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.2rem;
            color: white;
        }

        .action-info h3 {
            font-size: 1rem;
            margin-bottom: 0.2rem;
            color: #1e293b;
        }

        .action-info p {
            font-size: 0.8rem;
            color: #64748b;
        }

        /* Two Column Layout */
        .dashboard-two-col {
            display: grid;
            grid-template-columns: 1fr 1fr;
            gap: 2rem;
            margin-bottom: 2rem;
        }

        /* Recent Recipes */
        .recent-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .recipe-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .recipe-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem;
            border-radius: 12px;
            transition: background 0.3s ease;
            text-decoration: none;
            color: inherit;
        }

        .recipe-item:hover {
            background: #f8fafc;
        }

        .recipe-icon {
            width: 50px;
            height: 50px;
            border-radius: 12px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }

        .recipe-details {
            flex: 1;
        }

        .recipe-details h4 {
            font-size: 1rem;
            margin-bottom: 0.3rem;
            color: #1e293b;
        }

        .recipe-meta {
            display: flex;
            gap: 1rem;
            font-size: 0.75rem;
            color: #64748b;
        }

        .recipe-meta span {
            display: flex;
            align-items: center;
            gap: 0.3rem;
        }

        /* Activity Feed */
        .activity-section {
            background: white;
            border-radius: 20px;
            padding: 1.5rem;
            box-shadow: 0 4px 15px rgba(0,0,0,0.05);
        }

        .activity-list {
            display: flex;
            flex-direction: column;
            gap: 1rem;
        }

        .activity-item {
            display: flex;
            align-items: center;
            gap: 1rem;
            padding: 0.8rem;
            border-radius: 12px;
            transition: background 0.3s ease;
        }

        .activity-item:hover {
            background: #f8fafc;
        }

        .activity-icon {
            width: 40px;
            height: 40px;
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
        }

        .activity-icon.recipe { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); }
        .activity-icon.save { background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%); }
        .activity-icon.rating { background: linear-gradient(135deg, #ffd166 0%, #ff9f1c 100%); }

        .activity-details {
            flex: 1;
        }

        .activity-details h4 {
            font-size: 0.95rem;
            margin-bottom: 0.2rem;
            color: #1e293b;
        }

        .activity-time {
            font-size: 0.7rem;
            color: #94a3b8;
        }

        /* Empty State */
        .empty-state {
            text-align: center;
            padding: 2rem;
            color: #94a3b8;
        }

        .empty-state i {
            font-size: 2.5rem;
            margin-bottom: 1rem;
            color: #cbd5e1;
        }

        .empty-state p {
            margin-bottom: 1rem;
        }

        .btn {
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }

        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }

        .btn-sm {
            padding: 0.4rem 1rem;
            font-size: 0.85rem;
        }

        /* Responsive */
        @media (max-width: 1024px) {
            .dashboard-two-col {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 768px) {
            .dashboard-container {
                padding: 80px 1rem 1rem;
            }
            
            .welcome-section {
                padding: 1.5rem;
            }
            
            .welcome-section h1 {
                font-size: 1.5rem;
            }
            
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .actions-grid {
                grid-template-columns: 1fr;
            }
        }

        @media (max-width: 480px) {
            .stats-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="dashboard-container">
        <!-- Welcome Section -->
        <div class="welcome-section">
            <div class="welcome-date">
                <?php echo date('l, F j, Y'); ?>
            </div>
            <h1>Welcome back, <?php echo htmlspecialchars($username); ?>! 👋</h1>
            <p class="subtitle">Here's what's happening with your recipes today.</p>
        </div>
        
        <!-- Stats Grid -->
        <div class="stats-grid">
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                    <i class="fas fa-heart"></i>
                </div>
                <div class="stat-number"><?php echo $saved_count; ?></div>
                <div class="stat-label">Saved Recipes</div>
                <div class="stat-trend">
                    <i class="fas fa-bookmark"></i> Collection
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                    <i class="fas fa-magic"></i>
                </div>
                <div class="stat-number"><?php echo $created_count; ?></div>
                <div class="stat-label">Created Recipes</div>
                <div class="stat-trend">
                    <i class="fas fa-utensils"></i> Your creations
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                    <i class="fas fa-carrot"></i>
                </div>
                <div class="stat-number"><?php echo $ingredient_count; ?></div>
                <div class="stat-label">Unique Ingredients</div>
                <div class="stat-trend">
                    <i class="fas fa-leaf"></i> Used
                </div>
            </div>
            
            <div class="stat-card">
                <div class="stat-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                    <i class="fas fa-calendar-week"></i>
                </div>
                <div class="stat-number"><?php echo $meal_plan_count; ?></div>
                <div class="stat-label">Meal Plans</div>
                <div class="stat-trend">
                    <i class="fas fa-chart-line"></i> Active
                </div>
            </div>
        </div>
        
        <!-- Quick Actions -->
        <div class="quick-actions">
            <h2 class="section-title">
                <i class="fas fa-bolt"></i> Quick Actions
            </h2>
            <div class="actions-grid">
                <a href="ai-recipe-generator.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);">
                        <i class="fas fa-robot"></i>
                    </div>
                    <div class="action-info">
                        <h3>AI Chef</h3>
                        <p>Generate recipes with AI</p>
                    </div>
                    <i class="fas fa-arrow-right" style="margin-left: auto; color: #94a3b8;"></i>
                </a>
                
                <a href="recipe-generator.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #4facfe 0%, #00f2fe 100%);">
                        <i class="fas fa-magic"></i>
                    </div>
                    <div class="action-info">
                        <h3>Recipe Generator</h3>
                        <p>Create from ingredients</p>
                    </div>
                    <i class="fas fa-arrow-right" style="margin-left: auto; color: #94a3b8;"></i>
                </a>
                
                <a href="recipe-search.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #f093fb 0%, #f5576c 100%);">
                        <i class="fas fa-search"></i>
                    </div>
                    <div class="action-info">
                        <h3>Search Recipes</h3>
                        <p>Find by name or category</p>
                    </div>
                    <i class="fas fa-arrow-right" style="margin-left: auto; color: #94a3b8;"></i>
                </a>
                
                <a href="saved-recipes.php" class="action-card">
                    <div class="action-icon" style="background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%);">
                        <i class="fas fa-heart"></i>
                    </div>
                    <div class="action-info">
                        <h3>Saved Recipes</h3>
                        <p>View your collection</p>
                    </div>
                    <i class="fas fa-arrow-right" style="margin-left: auto; color: #94a3b8;"></i>
                </a>
            </div>
        </div>
        
        <!-- Two Column Layout -->
        <div class="dashboard-two-col">
            <!-- Recent Recipes -->
            <div class="recent-section">
                <div class="section-header" style="display: flex; justify-content: space-between; align-items: center; margin-bottom: 1rem;">
                    <h2 class="section-title" style="margin-bottom: 0;">
                        <i class="fas fa-clock"></i> Recent Recipes
                    </h2>
                    <a href="recipe-search.php" class="btn btn-primary btn-sm">View All</a>
                </div>
                
                <?php if (!empty($recent_recipes)): ?>
                    <div class="recipe-list">
                        <?php foreach ($recent_recipes as $recipe): ?>
                            <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" class="recipe-item">
                                <div class="recipe-icon">
                                    <i class="fas fa-utensils"></i>
                                </div>
                                <div class="recipe-details">
                                    <h4><?php echo htmlspecialchars($recipe['title']); ?></h4>
                                    <div class="recipe-meta">
                                        <span><i class="far fa-clock"></i> <?php echo formatTime($recipe['total_time'] ?? 0); ?></span>
                                        <span><i class="fas fa-users"></i> <?php echo $recipe['servings']; ?> servings</span>
                                        <?php if ($recipe['category_name']): ?>
                                            <span><i class="fas fa-tag"></i> <?php echo $recipe['category_name']; ?></span>
                                        <?php endif; ?>
                                    </div>
                                </div>
                                <i class="fas fa-chevron-right" style="color: #94a3b8;"></i>
                            </a>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-utensils"></i>
                        <p>No recipes yet. Start by generating or searching for recipes!</p>
                        <a href="recipe-generator.php" class="btn btn-primary btn-sm">Generate Recipe</a>
                    </div>
                <?php endif; ?>
            </div>
            
            <!-- Recent Activity -->
            <div class="activity-section">
                <h2 class="section-title">
                    <i class="fas fa-history"></i> Recent Activity
                </h2>
                
                <?php if (!empty($activities)): ?>
                    <div class="activity-list">
                        <?php foreach ($activities as $activity): ?>
                            <div class="activity-item">
                                <div class="activity-icon <?php echo $activity['type']; ?>">
                                    <i class="fas <?php echo $activity['icon']; ?>"></i>
                                </div>
                                <div class="activity-details">
                                    <h4>
                                        <?php if ($activity['type'] == 'recipe'): ?>
                                            Created recipe: <?php echo htmlspecialchars($activity['name']); ?>
                                        <?php elseif ($activity['type'] == 'save'): ?>
                                            Saved recipe: <?php echo htmlspecialchars($activity['name']); ?>
                                        <?php else: ?>
                                            Rated recipe: <?php echo htmlspecialchars($activity['name']); ?>
                                        <?php endif; ?>
                                    </h4>
                                    <div class="activity-time">
                                        <?php echo time_ago($activity['created_at']); ?>
                                    </div>
                                </div>
                            </div>
                        <?php endforeach; ?>
                    </div>
                <?php else: ?>
                    <div class="empty-state">
                        <i class="fas fa-clock"></i>
                        <p>No recent activity. Start exploring recipes!</p>
                    </div>
                <?php endif; ?>
            </div>
        </div>
        
        <!-- Inspiration Section -->
        <div class="inspiration-section" style="background: linear-gradient(135deg, #f8fafc 0%, #eef2ff 100%); border-radius: 20px; padding: 1.5rem; margin-top: 1rem;">
            <div style="display: flex; align-items: center; justify-content: space-between; flex-wrap: wrap; gap: 1rem;">
                <div>
                    <h3 style="color: #1e293b; margin-bottom: 0.3rem;">✨ Need Cooking Inspiration?</h3>
                    <p style="color: #64748b;">Try our AI Chef to generate recipes from ingredients you have!</p>
                </div>
                <a href="ai-recipe-generator.php" class="btn btn-primary" style="padding: 0.8rem 1.5rem;">
                    <i class="fas fa-robot"></i> Try AI Chef
                </a>
            </div>
        </div>
    </div>

    <script src="../assets/js/common.js"></script>
    <script>
        function time_ago(datetime) {
            const time = new Date(datetime).getTime();
            const now = new Date().getTime();
            const diff = Math.floor((now - time) / 1000);
            
            if (diff < 60) return 'Just now';
            if (diff < 3600) return Math.floor(diff / 60) + ' minutes ago';
            if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
            if (diff < 604800) return Math.floor(diff / 86400) + ' days ago';
            return new Date(datetime).toLocaleDateString();
        }
        
        // Apply time ago to all activity times
        document.querySelectorAll('.activity-time').forEach(el => {
            const dateText = el.textContent;
            if (dateText && dateText.includes('-')) {
                el.textContent = time_ago(dateText);
            }
        });
    </script>
</body>
</html>

<?php
// Helper function for time ago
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
        return date('M j, Y', $time);
    }
}


// Get user's theme preference
$stmt = $db->prepare("SELECT theme_preference FROM users WHERE id = ?");
$stmt->execute([$user_id]);
$user_theme = $stmt->fetchColumn() ?: 'auto';

?>