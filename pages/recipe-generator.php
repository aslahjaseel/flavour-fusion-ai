<?php
session_start();
require_once '../includes/functions.php';
requireLogin();

$db = getDBConnection();
$generated_recipes = [];
$ingredients_input = '';
$servings = 1;

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST') {
    $ingredients_input = sanitize($_POST['ingredients']);
    $servings = intval($_POST['servings'] ?? 1);
    
    // Save to ingredients history
    try {
        $stmt = $db->prepare("
            INSERT INTO user_ingredients_history (user_id, ingredient_list, servings, created_at)
            VALUES (?, ?, ?, NOW())
        ");
        $stmt->execute([$_SESSION['user_id'], $ingredients_input, $servings]);
    } catch (PDOException $e) {
        // Table might not exist, ignore
        error_log("Note: user_ingredients_history: " . $e->getMessage());
    }
    
    // Process ingredients
    $ingredient_list = explode(',', $ingredients_input);
    $ingredient_list = array_map('trim', $ingredient_list);
    $ingredient_list = array_filter($ingredient_list);
    
    if (!empty($ingredient_list)) {
        // **IMPROVED QUERY: Find recipes with matching ingredients**
        // Build LIKE conditions for each ingredient
        $like_conditions = [];
        $params = [];
        
        foreach ($ingredient_list as $ingredient) {
            // Search in ingredient names (case-insensitive)
            $like_conditions[] = "i.name LIKE ?";
            $params[] = "%" . $ingredient . "%";
        }
        
        $like_sql = implode(" OR ", $like_conditions);
        
        $stmt = $db->prepare("
            SELECT DISTINCT r.*, 
                   COUNT(DISTINCT i2.id) as match_count,
                   (SELECT COUNT(DISTINCT ingredient_id) 
                    FROM recipe_ingredients ri2 
                    WHERE ri2.recipe_id = r.id) as total_ingredients,
                   u.username as author_name
            FROM recipes r
            LEFT JOIN users u ON r.author_id = u.id
            LEFT JOIN recipe_ingredients ri ON r.id = ri.recipe_id
            LEFT JOIN ingredients i ON ri.ingredient_id = i.id
            LEFT JOIN ingredients i2 ON ri.ingredient_id = i2.id 
                AND (i2.name LIKE CONCAT('%', ?, '%') OR $like_sql)
            WHERE r.is_public = 1
            GROUP BY r.id
            HAVING match_count > 0
            ORDER BY match_count DESC, r.created_at DESC
            LIMIT 12
        ");
        
        // Add the first ingredient again for the CONCAT search
        $search_params = [$ingredient_list[0]];
        $search_params = array_merge($search_params, $params);
        
        $stmt->execute($search_params);
        $generated_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no matches found, try simpler search
        if (empty($generated_recipes)) {
            $stmt = $db->prepare("
                SELECT r.*, 
                       u.username as author_name,
                       0 as match_count,
                       0 as total_ingredients
                FROM recipes r
                LEFT JOIN users u ON r.author_id = u.id
                WHERE r.is_public = 1
                ORDER BY RAND()
                LIMIT 6
            ");
            $stmt->execute();
            $generated_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Calculate match percentages
        foreach ($generated_recipes as &$recipe) {
            $recipe['adjusted_servings'] = $servings;
            if ($recipe['total_ingredients'] > 0) {
                $recipe['match_percentage'] = round(($recipe['match_count'] / $recipe['total_ingredients']) * 100);
            } else {
                $recipe['match_percentage'] = 0;
            }
        }
    }
}

// Get recent searches
$recent_searches = [];
try {
    $stmt = $db->prepare("
        SELECT ingredient_list, servings, created_at
        FROM user_ingredients_history
        WHERE user_id = ?
        ORDER BY created_at DESC
        LIMIT 5
    ");
    $stmt->execute([$_SESSION['user_id']]);
    $recent_searches = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    // Table doesn't exist yet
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
    <title>Generate Recipes - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="generator-page">
        <div class="container">
            <!-- Generator Header -->
            <div class="generator-header">
                <h1>AI Recipe Generator</h1>
                <p class="subtitle">Enter ingredients you have, and our AI will create amazing recipes for you!</p>
            </div>
            
            <div class="generator-layout">
                <!-- Left Column: Input Form -->
                <div class="generator-input">
                    <form method="POST" action="" class="generator-form">
                        <div class="form-group">
                            <label for="ingredients">
                                <i class="fas fa-carrot"></i> Enter Your Ingredients
                            </label>
                            <textarea id="ingredients" name="ingredients" 
                                     class="ingredients-textarea" 
                                     placeholder="Enter ingredients separated by commas...
Example: chicken, garlic, broccoli, soy sauce, olive oil"
                                     required><?php echo htmlspecialchars($ingredients_input); ?></textarea>
                            <small class="form-help">Separate ingredients with commas. Be as specific as possible!</small>
                        </div>
                        
                        <!-- Serving Size -->
                        <div class="form-group">
                            <label><i class="fas fa-users"></i> Serving Size</label>
                            <div class="servings-selector">
                                <button type="button" class="servings-btn servings-minus">
                                    <i class="fas fa-minus"></i>
                                </button>
                                <span class="servings-count"><?php echo $servings; ?></span>
                                <button type="button" class="servings-btn servings-plus">
                                    <i class="fas fa-plus"></i>
                                </button>
                                <input type="hidden" name="servings" value="<?php echo $servings; ?>">
                                <span class="servings-label">person<?php echo $servings > 1 ? 's' : ''; ?></span>
                            </div>
                        </div>
                        
                        <!-- Dietary Preferences -->
                        <div class="form-group">
                            <label><i class="fas fa-apple-alt"></i> Dietary Preferences</label>
                            <div class="preferences-grid">
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="vegetarian">
                                    <span>Vegetarian</span>
                                </label>
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="vegan">
                                    <span>Vegan</span>
                                </label>
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="gluten_free">
                                    <span>Gluten-Free</span>
                                </label>
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="dairy_free">
                                    <span>Dairy-Free</span>
                                </label>
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="keto">
                                    <span>Keto</span>
                                </label>
                                <label class="checkbox-tag">
                                    <input type="checkbox" name="preferences[]" value="low_carb">
                                    <span>Low-Carb</span>
                                </label>
                            </div>
                        </div>
                        
                        <!-- Meal Type -->
                        <div class="form-group">
                            <label><i class="fas fa-utensils"></i> Meal Type</label>
                            <div class="meal-type-buttons">
                                <button type="button" class="meal-type-btn active" data-type="any">
                                    <i class="fas fa-random"></i> Any
                                </button>
                                <button type="button" class="meal-type-btn" data-type="breakfast">
                                    <i class="fas fa-bacon"></i> Breakfast
                                </button>
                                <button type="button" class="meal-type-btn" data-type="lunch">
                                    <i class="fas fa-hamburger"></i> Lunch
                                </button>
                                <button type="button" class="meal-type-btn" data-type="dinner">
                                    <i class="fas fa-drumstick-bite"></i> Dinner
                                </button>
                                <button type="button" class="meal-type-btn" data-type="dessert">
                                    <i class="fas fa-ice-cream"></i> Dessert
                                </button>
                                <input type="hidden" name="meal_type" value="any">
                            </div>
                        </div>
                        
                        <button type="submit" class="btn btn-primary btn-block btn-generate">
                            <i class="fas fa-magic"></i> Generate Recipes
                        </button>
                    </form>
                    
                    <!-- Recent Searches -->
                    <?php if (!empty($recent_searches)): ?>
                        <div class="recent-searches">
                            <h3><i class="fas fa-history"></i> Recent Searches</h3>
                            <ul>
                                <?php foreach ($recent_searches as $search): ?>
                                    <li>
                                        <a href="#" class="recent-search-link" data-ingredients="<?php echo htmlspecialchars($search['ingredient_list']); ?>">
                                            <?php echo htmlspecialchars($search['ingredient_list']); ?>
                                            <span class="servings-badge"><?php echo $search['servings']; ?> servings</span>
                                        </a>
                                    </li>
                                <?php endforeach; ?>
                            </ul>
                        </div>
                    <?php endif; ?>
                </div>
                
                <!-- Right Column: Results -->
                <div class="generator-results">
                    <?php if (!empty($ingredients_input)): ?>
                        <div class="results-header">
                            <h2>Generated Recipes</h2>
                            <p class="results-count">
                                Found <?php echo count($generated_recipes); ?> recipes 
                                <?php if ($servings != 1): ?>
                                    (adjusted for <?php echo $servings; ?> servings)
                                <?php endif; ?>
                            </p>
                        </div>
                        
                        <?php if (empty($generated_recipes)): ?>
                            <div class="no-results-found">
                                <i class="fas fa-search fa-3x"></i>
                                <h3>No recipes found</h3>
                                <p>Try different ingredients or be less specific</p>
                            </div>
                        <?php else: ?>
                            <div class="generated-recipes-list">
                                <?php foreach ($generated_recipes as $recipe): ?>
                                    <div class="generated-recipe-card">
                                        <!-- Match Score -->
                                        <div class="match-score" 
                                             style="background: linear-gradient(135deg, 
                                                 <?php 
                                                 $percentage = $recipe['match_percentage'] ?? 0;
                                                 if ($percentage >= 80) echo '#43e97b';
                                                 elseif ($percentage >= 60) echo '#4facfe';
                                                 elseif ($percentage >= 40) echo '#ffd166';
                                                 else echo '#ef476f';
                                                 ?> 0%, 
                                                 <?php 
                                                 if ($percentage >= 80) echo '#38f9d7';
                                                 elseif ($percentage >= 60) echo '#00f2fe';
                                                 elseif ($percentage >= 40) echo '#fee140';
                                                 else echo '#f5576c';
                                                 ?> 100%);">
                                            <?php echo $percentage; ?>% Match
                                        </div>
                                        
                                        <!-- Recipe Image/Color -->
                                        <div class="recipe-color" 
                                             style="background: linear-gradient(135deg, 
                                                 <?php echo getAvatarColor($recipe['id']); ?> 0%, 
                                                 <?php echo darkenColor(getAvatarColor($recipe['id']), 20); ?> 100%);">
                                            <i class="fas fa-utensils"></i>
                                        </div>
                                        
                                        <!-- Recipe Info -->
                                        <div class="recipe-info">
                                            <h3><?php echo htmlspecialchars($recipe['title'] ?? 'Untitled Recipe'); ?></h3>
                                            <div class="recipe-meta">
                                                <span><i class="far fa-clock"></i> <?php echo formatTime($recipe['total_time'] ?? 0); ?></span>
                                                <span><i class="fas fa-users"></i> <?php echo $recipe['adjusted_servings'] ?? 1; ?> servings</span>
                                                <span><i class="fas fa-fire"></i> <?php echo $recipe['difficulty'] ?? 'Medium'; ?></span>
                                            </div>
                                            
                                            <?php if ($recipe['match_count'] > 0): ?>
                                                <div class="ingredients-match">
                                                    <p class="match-text">
                                                        <i class="fas fa-check-circle"></i>
                                                        Matches <?php echo $recipe['match_count']; ?> of <?php echo $recipe['total_ingredients']; ?> ingredients
                                                    </p>
                                                </div>
                                            <?php endif; ?>
                                            
                                            <!-- Actions -->
                                            <div class="recipe-actions">
                                                <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" 
                                                   class="btn btn-primary btn-sm">
                                                    <i class="fas fa-eye"></i> View Recipe
                                                </a>
                                                <button class="btn btn-secondary btn-sm save-recipe-btn" 
                                                        data-recipe-id="<?php echo $recipe['id']; ?>">
                                                    <i class="far fa-heart"></i> Save
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            </div>
                        <?php endif; ?>
                    <?php else: ?>
                        <!-- Empty State -->
                        <div class="empty-state">
                            <div class="empty-state-icon">
                                <i class="fas fa-magic"></i>
                            </div>
                            <h2>Ready to Create Magic?</h2>
                            <p>Enter ingredients you have, and our AI will generate amazing recipes for you!</p>
                            <div class="tips">
                                <h3><i class="fas fa-lightbulb"></i> Tips for Best Results:</h3>
                                <ul>
                                    <li>Enter 3-5 main ingredients (e.g., "chicken, rice, vegetables")</li>
                                    <li>Be specific with ingredient names</li>
                                    <li>Separate ingredients with commas</li>
                                    <li>Include main ingredients first</li>
                                </ul>
                            </div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
        </div>
    </div>
    
    <script src="../assets/js/common.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Serving selector
        const minusBtn = document.querySelector('.servings-minus');
        const plusBtn = document.querySelector('.servings-plus');
        const countEl = document.querySelector('.servings-count');
        const hiddenInput = document.querySelector('input[name="servings"]');
        
        if (minusBtn && plusBtn) {
            let count = parseInt(countEl.textContent);
            
            minusBtn.addEventListener('click', () => {
                if (count > 1) {
                    count--;
                    updateServings();
                }
            });
            
            plusBtn.addEventListener('click', () => {
                if (count < 20) {
                    count++;
                    updateServings();
                }
            });
            
            function updateServings() {
                countEl.textContent = count;
                hiddenInput.value = count;
                document.querySelector('.servings-label').textContent = 
                    count === 1 ? 'person' : 'people';
            }
        }
        
        // Meal type buttons
        const mealTypeBtns = document.querySelectorAll('.meal-type-btn');
        const mealTypeInput = document.querySelector('input[name="meal_type"]');
        
        mealTypeBtns.forEach(btn => {
            btn.addEventListener('click', function() {
                mealTypeBtns.forEach(b => b.classList.remove('active'));
                this.classList.add('active');
                mealTypeInput.value = this.dataset.type;
            });
        });
        
        // Recent search links
        document.querySelectorAll('.recent-search-link').forEach(link => {
            link.addEventListener('click', function(e) {
                e.preventDefault();
                const ingredients = this.getAttribute('data-ingredients');
                if (ingredients) {
                    document.getElementById('ingredients').value = ingredients;
                    document.querySelector('.generator-form').submit();
                }
            });
        });
        
        // Initialize save buttons (will be done by common.js)
        console.log('Recipe generator page loaded');
    });
</script>
    
    <style>
        /* [ALL YOUR CSS STYLES REMAIN THE SAME - NO CHANGES NEEDED] */
        .generator-page {
            padding: 6rem 0 2rem;
            min-height: 100vh;
        }
        
        .generator-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .generator-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .generator-layout {
            display: grid;
            grid-template-columns: 400px 1fr;
            gap: 3rem;
        }
        
        .generator-input {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .ingredients-textarea {
            width: 100%;
            min-height: 150px;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-family: 'Poppins', sans-serif;
            font-size: 1rem;
            resize: vertical;
            transition: border-color 0.3s ease;
        }
        
        .ingredients-textarea:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-help {
            display: block;
            margin-top: 0.5rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .servings-selector {
            display: flex;
            align-items: center;
            gap: 1rem;
            margin-top: 0.5rem;
        }
        
        .servings-btn {
            width: 40px;
            height: 40px;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 50%;
            cursor: pointer;
            font-size: 1rem;
            display: flex;
            align-items: center;
            justify-content: center;
            transition: all 0.3s ease;
        }
        
        .servings-btn:hover {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .servings-count {
            font-size: 1.5rem;
            font-weight: 600;
            min-width: 40px;
            text-align: center;
        }
        
        .servings-label {
            color: #666;
        }
        
        .preferences-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .checkbox-tag {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            cursor: pointer;
            transition: background 0.3s ease;
        }
        
        .checkbox-tag:hover {
            background: #e9ecef;
        }
        
        .checkbox-tag input {
            display: none;
        }
        
        .checkbox-tag span {
            position: relative;
            padding-left: 25px;
        }
        
        .checkbox-tag span::before {
            content: '';
            position: absolute;
            left: 0;
            top: 50%;
            transform: translateY(-50%);
            width: 16px;
            height: 16px;
            border: 2px solid #dee2e6;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .checkbox-tag input:checked + span::before {
            background: #667eea;
            border-color: #667eea;
        }
        
        .checkbox-tag input:checked + span::after {
            content: '✓';
            position: absolute;
            left: 4px;
            top: 50%;
            transform: translateY(-50%);
            color: white;
            font-size: 10px;
        }
        
        .meal-type-buttons {
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
            margin-top: 0.5rem;
        }
        
        .meal-type-btn {
            flex: 1;
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 10px;
            cursor: pointer;
            display: flex;
            flex-direction: column;
            align-items: center;
            gap: 0.3rem;
            transition: all 0.3s ease;
            min-width: 80px;
        }
        
        .meal-type-btn:hover {
            border-color: #667eea;
        }
        
        .meal-type-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .btn-generate {
            margin-top: 2rem;
            padding: 1rem;
            font-size: 1.1rem;
            border-radius: 12px;
        }
        
        .recent-searches {
            margin-top: 2rem;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .recent-searches h3 {
            margin-bottom: 1rem;
            color: #333;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .recent-searches ul {
            list-style: none;
        }
        
        .recent-searches li {
            margin-bottom: 0.5rem;
        }
        
        .recent-searches a {
            display: block;
            padding: 0.8rem 1rem;
            background: #f8f9fa;
            border-radius: 8px;
            text-decoration: none;
            color: #333;
            transition: background 0.3s ease;
        }
        
        .recent-searches a:hover {
            background: #e9ecef;
        }
        
        .servings-badge {
            float: right;
            background: #667eea;
            color: white;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            font-size: 0.8rem;
        }
        
        /* Results Section */
        .generator-results {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .results-header {
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .results-count {
            color: #666;
        }
        
        .no-results-found {
            text-align: center;
            padding: 4rem 2rem;
            color: #666;
        }
        
        .no-results-found i {
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        .generated-recipes-list {
            display: flex;
            flex-direction: column;
            gap: 1.5rem;
        }
        
        .generated-recipe-card {
            display: flex;
            background: #f8f9fa;
            border-radius: 16px;
            overflow: hidden;
            position: relative;
        }
        
        .match-score {
            position: absolute;
            top: 1rem;
            right: 1rem;
            padding: 0.5rem 1rem;
            border-radius: 20px;
            color: white;
            font-weight: 600;
            font-size: 0.9rem;
            z-index: 2;
        }
        
        .recipe-color {
            width: 120px;
            min-height: 150px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 2.5rem;
            color: white;
        }
        
        .recipe-info {
            flex: 1;
            padding: 1.5rem;
        }
        
        .recipe-info h3 {
            margin-bottom: 0.5rem;
        }
        
        .recipe-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .ingredients-match {
            margin-bottom: 1rem;
        }
        
        .match-text {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #43e97b;
            font-weight: 500;
        }
        
        .empty-state {
            text-align: center;
            padding: 4rem 2rem;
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
        
        .empty-state h2 {
            margin-bottom: 1rem;
        }
        
        .tips {
            margin-top: 2rem;
            text-align: left;
            max-width: 500px;
            margin-left: auto;
            margin-right: auto;
        }
        
        .tips h3 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .tips ul {
            list-style: none;
            padding-left: 1.5rem;
        }
        
        .tips li {
            margin-bottom: 0.5rem;
            position: relative;
        }
        
        .tips li::before {
            content: '✓';
            position: absolute;
            left: -1.5rem;
            color: #43e97b;
        }
        
        @media (max-width: 1024px) {
            .generator-layout {
                grid-template-columns: 1fr;
            }
        }
        
        @media (max-width: 768px) {
            .generator-input,
            .generator-results {
                padding: 1.5rem;
            }
            
            .preferences-grid {
                grid-template-columns: 1fr;
            }
            
            .generated-recipe-card {
                flex-direction: column;
            }
            
            .recipe-color {
                width: 100%;
                height: 100px;
            }
        }
    </style>
</body>
</html>