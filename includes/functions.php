<?php
function getDBConnection() {
    static $conn = null;
    
    if ($conn === null) {
        try {
            $conn = new PDO(
                "mysql:host=localhost;dbname=flavorfusion_db;charset=utf8mb4",  // Changed here
                "root",
                "",
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_DEFAULT_FETCH_MODE => PDO::FETCH_ASSOC,
                    PDO::ATTR_EMULATE_PREPARES => false
                ]
            );
        } catch (PDOException $e) {
            die("Connection failed: " . $e->getMessage());
        }
    }
    
    return $conn;
}

// Sanitize input
function sanitize($input) {
    return htmlspecialchars(trim($input), ENT_QUOTES, 'UTF-8');
}

// Generate random avatar color
function getAvatarColor($string) {
    $colors = [
        '#667eea', '#764ba2', '#f093fb', '#f5576c',
        '#4facfe', '#00f2fe', '#43e97b', '#38f9d7',
        '#fa709a', '#fee140', '#30cfd0', '#330867'
    ];
    
    $hash = crc32($string);
    $index = abs($hash) % count($colors);
    return $colors[$index];
}

// Format time
function formatTime($minutes) {
    if ($minutes < 60) {
        return $minutes . ' min';
    }
    
    $hours = floor($minutes / 60);
    $mins = $minutes % 60;
    
    if ($mins == 0) {
        return $hours . ' hour' . ($hours > 1 ? 's' : '');
    }
    
    return $hours . 'h ' . $mins . 'm';
}

// Check if user is logged in
function isLoggedIn() {
    return isset($_SESSION['user_id']);
}

// Require login
function requireLogin() {
    if (!isLoggedIn()) {
        header('Location: login.php');
        exit();
    }
}

// Generate recipe card HTML
function generateRecipeCard($recipe) {
    $prepTime = formatTime($recipe['prep_time'] ?? 0);
    $cookTime = formatTime($recipe['cook_time'] ?? 0);
    $difficulty = $recipe['difficulty'] ?? 'Medium';
    
    // Generate a color based on recipe ID for placeholder image
    $color = getAvatarColor($recipe['id'] ?? 'default');
    
    return '
    <div class="recipe-card" data-recipe-id="' . ($recipe['id'] ?? '0') . '">
        <div class="recipe-image" style="background: linear-gradient(135deg, ' . $color . ' 0%, ' . darkenColor($color, 20) . ' 100%);">
            <i class="fas fa-utensils"></i>
        </div>
        <div class="recipe-content">
            <h3 class="recipe-title">' . htmlspecialchars($recipe['title'] ?? 'Untitled Recipe') . '</h3>
            <div class="recipe-meta">
                <span><i class="far fa-clock"></i> ' . $prepTime . ' prep</span>
                <span><i class="fas fa-fire"></i> ' . $cookTime . ' cook</span>
                <span><i class="fas fa-users"></i> ' . ($recipe['servings'] ?? 1) . ' serving' . (($recipe['servings'] ?? 1) > 1 ? 's' : '') . '</span>
            </div>
            <p class="recipe-description">' . htmlspecialchars(substr($recipe['description'] ?? 'No description available', 0, 100)) . '...</p>
            <div class="recipe-actions">
                <button class="btn btn-primary btn-sm view-recipe-btn" data-recipe-id="' . ($recipe['id'] ?? '0') . '">
                    <i class="fas fa-eye"></i> View
                </button>
                <button class="btn btn-secondary btn-sm save-recipe-btn" data-recipe-id="' . ($recipe['id'] ?? '0') . '">
                    <i class="far fa-heart"></i> Save
                </button>
            </div>
        </div>
    </div>';
}

// Helper function to darken color
function darkenColor($color, $percent) {
    $color = str_replace('#', '', $color);
    $r = hexdec(substr($color, 0, 2));
    $g = hexdec(substr($color, 2, 2));
    $b = hexdec(substr($color, 4, 2));
    
    $r = max(0, min(255, $r - $percent));
    $g = max(0, min(255, $g - $percent));
    $b = max(0, min(255, $b - $percent));
    
    return sprintf("#%02x%02x%02x", $r, $g, $b);
}

// Get user stats
function getUserStats($user_id) {
    $db = getDBConnection();
    
    $stats = [
        'saved_recipes' => 0,
        'generated_recipes' => 0,
        'total_ingredients' => 0,
        'meal_plans' => 0
    ];
    
    try {
        // Count saved recipes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM saved_recipes WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['saved_recipes'] = $stmt->fetch()['count'] ?? 0;
        
        // Count recipes created by user
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM recipes WHERE author_id = ?");
        $stmt->execute([$user_id]);
        $stats['generated_recipes'] = $stmt->fetch()['count'] ?? 0;
        
        // Count unique ingredients used
        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT ri.ingredient_id) as count 
            FROM recipe_ingredients ri 
            JOIN recipes r ON ri.recipe_id = r.id 
            WHERE r.author_id = ?
        ");
        $stmt->execute([$user_id]);
        $stats['total_ingredients'] = $stmt->fetch()['count'] ?? 0;
        
        // Count meal plans
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM meal_plans WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['meal_plans'] = $stmt->fetch()['count'] ?? 0;
        
    } catch (PDOException $e) {
        // Log error but don't break the page
        error_log("Error getting user stats: " . $e->getMessage());
    }
    
    return $stats;
}
?>