<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];
$message = '';
$error = '';

// Handle form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['submit_recipe'])) {
    $title = trim($_POST['title'] ?? '');
    $description = trim($_POST['description'] ?? '');
    $instructions = trim($_POST['instructions'] ?? '');
    $category_id = intval($_POST['category_id'] ?? 0);
    $difficulty = $_POST['difficulty'] ?? 'Medium';
    $prep_time = intval($_POST['prep_time'] ?? 0);
    $cook_time = intval($_POST['cook_time'] ?? 0);
    $servings = intval($_POST['servings'] ?? 4);
    
    // Get ingredient names from text inputs
    $ingredient_names = $_POST['ingredient_names'] ?? [];
    $quantities = $_POST['quantities'] ?? [];
    $units = $_POST['units'] ?? [];
    
    // Validation
    if (empty($title) || empty($instructions)) {
        $error = "Please fill in recipe title and instructions";
    } elseif ($category_id == 0) {
        $error = "Please select a category";
    } elseif (empty(array_filter($ingredient_names))) {
        $error = "Please add at least one ingredient";
    } else {
        try {
            $db->beginTransaction();
            
            // Insert recipe
            $total_time = $prep_time + $cook_time;
            $stmt = $db->prepare("
                INSERT INTO recipes (title, description, instructions, author_id, category_id, 
                                   prep_time, cook_time, total_time, servings, difficulty, 
                                   is_public, created_at)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
            ");
            $stmt->execute([
                $title, $description, $instructions, $user_id, $category_id,
                $prep_time, $cook_time, $total_time, $servings, $difficulty
            ]);
            $recipe_id = $db->lastInsertId();
            
            // Process ingredients
            for ($i = 0; $i < count($ingredient_names); $i++) {
                $ingredient_name = trim($ingredient_names[$i]);
                if (empty($ingredient_name)) continue;
                
                // Check if ingredient exists
                $stmt = $db->prepare("SELECT id FROM ingredients WHERE name = ?");
                $stmt->execute([$ingredient_name]);
                $existing = $stmt->fetch();
                
                if ($existing) {
                    $ingredient_id = $existing['id'];
                } else {
                    // Create new ingredient
                    $stmt = $db->prepare("INSERT INTO ingredients (name, unit_type, created_at) VALUES (?, 'other', NOW())");
                    $stmt->execute([$ingredient_name]);
                    $ingredient_id = $db->lastInsertId();
                }
                
                // Insert into recipe_ingredients
                $stmt = $db->prepare("
                    INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, display_order)
                    VALUES (?, ?, ?, ?, ?)
                ");
                $stmt->execute([
                    $recipe_id,
                    $ingredient_id,
                    floatval($quantities[$i] ?? 1),
                    $units[$i] ?? '',
                    $i
                ]);
            }
            
            $db->commit();
            $message = "Recipe created successfully!";
            
            // Redirect after 2 seconds
            echo '<script>
                setTimeout(function() {
                    window.location.href = "recipe-detail.php?id=' . $recipe_id . '";
                }, 2000);
            </script>';
            
        } catch (Exception $e) {
            $db->rollBack();
            $error = "Failed to create recipe: " . $e->getMessage();
        }
    }
}

// Get categories for dropdown
$categories = $db->query("SELECT id, name FROM categories ORDER BY name")->fetchAll();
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
    <title>Create Recipe - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .create-recipe-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .container {
            max-width: 900px;
            margin: 0 auto;
            padding: 0 2rem;
        }
        
        .form-card {
            background: white;
            border-radius: 24px;
            padding: 2rem;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
        }
        
        .form-header {
            text-align: center;
            margin-bottom: 2rem;
        }
        
        .form-header h1 {
            font-size: 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 600;
            color: #333;
        }
        
        .form-group label i {
            margin-right: 0.5rem;
            color: #667eea;
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: all 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
            box-shadow: 0 0 0 3px rgba(102, 126, 234, 0.1);
        }
        
        textarea.form-control {
            resize: vertical;
            min-height: 120px;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        /* Ingredients Section */
        .ingredients-section {
            background: #f8f9fa;
            border-radius: 16px;
            padding: 1.5rem;
            margin: 1rem 0;
        }
        
        .ingredient-row {
            display: grid;
            grid-template-columns: 1fr 100px 100px 40px;
            gap: 0.5rem;
            margin-bottom: 0.8rem;
            align-items: center;
        }
        
        .ingredient-name-input {
            width: 100%;
            padding: 0.6rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-size: 0.9rem;
        }
        
        .ingredient-name-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .quantity-input, .unit-input {
            padding: 0.6rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            text-align: center;
        }
        
        .remove-ingredient {
            background: #fee;
            border: none;
            width: 36px;
            height: 36px;
            border-radius: 8px;
            cursor: pointer;
            color: #ef476f;
            transition: all 0.3s ease;
        }
        
        .remove-ingredient:hover {
            background: #ef476f;
            color: white;
        }
        
        .add-ingredient-btn {
            background: #f8f9fa;
            border: 2px dashed #cbd5e1;
            padding: 0.6rem;
            border-radius: 8px;
            cursor: pointer;
            width: 100%;
            margin-top: 1rem;
            color: #64748b;
            transition: all 0.3s ease;
        }
        
        .add-ingredient-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 30px;
            font-weight: 600;
            cursor: pointer;
            transition: all 0.3s ease;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            width: 100%;
            justify-content: center;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }
        
        .btn-primary:hover {
            transform: translateY(-2px);
            box-shadow: 0 10px 20px rgba(102, 126, 234, 0.3);
        }
        
        .alert {
            padding: 1rem;
            border-radius: 12px;
            margin-bottom: 1.5rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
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
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        .tips-box {
            background: #eef2ff;
            border-radius: 16px;
            padding: 1rem;
            margin-top: 1rem;
        }
        
        .tips-box h4 {
            margin-bottom: 0.5rem;
            color: #667eea;
        }
        
        .tips-box ul {
            margin-left: 1.5rem;
            color: #555;
        }
        
        @media (max-width: 768px) {
            .container {
                padding: 0 1rem;
            }
            
            .form-card {
                padding: 1.5rem;
            }
            
            .ingredient-row {
                grid-template-columns: 1fr 80px 80px 35px;
            }
        }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="create-recipe-page">
        <div class="container">
            <div class="form-card">
                <div class="form-header">
                    <h1><i class="fas fa-pen-fancy"></i> Share Your Recipe</h1>
                    <p>Share your culinary creation with the community</p>
                </div>
                
                <?php if ($message): ?>
                    <div class="alert alert-success">
                        <i class="fas fa-check-circle"></i> <?php echo $message; ?>
                    </div>
                <?php endif; ?>
                
                <?php if ($error): ?>
                    <div class="alert alert-error">
                        <i class="fas fa-exclamation-circle"></i> <?php echo $error; ?>
                    </div>
                <?php endif; ?>
                
                <form method="POST" action="" id="recipeForm">
                    <div class="form-group">
                        <label for="title"><i class="fas fa-utensils"></i> Recipe Title *</label>
                        <input type="text" id="title" name="title" class="form-control" 
                               placeholder="e.g., Grandma's Secret Lasagna" required>
                    </div>
                    
                    <div class="form-group">
                        <label for="description"><i class="fas fa-align-left"></i> Short Description</label>
                        <textarea id="description" name="description" class="form-control" 
                                  placeholder="A brief description of your recipe..."></textarea>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="category_id"><i class="fas fa-tag"></i> Category *</label>
                            <select id="category_id" name="category_id" class="form-control" required>
                                <option value="">Select Category</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="form-group">
                            <label for="difficulty"><i class="fas fa-fire"></i> Difficulty</label>
                            <select id="difficulty" name="difficulty" class="form-control">
                                <option value="Easy">Easy</option>
                                <option value="Medium" selected>Medium</option>
                                <option value="Hard">Hard</option>
                            </select>
                        </div>
                    </div>
                    
                    <div class="form-row">
                        <div class="form-group">
                            <label for="prep_time"><i class="fas fa-clock"></i> Prep Time (min)</label>
                            <input type="number" id="prep_time" name="prep_time" class="form-control" value="15" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="cook_time"><i class="fas fa-hourglass-half"></i> Cook Time (min)</label>
                            <input type="number" id="cook_time" name="cook_time" class="form-control" value="30" min="0">
                        </div>
                        
                        <div class="form-group">
                            <label for="servings"><i class="fas fa-users"></i> Servings</label>
                            <input type="number" id="servings" name="servings" class="form-control" value="4" min="1">
                        </div>
                    </div>
                    
                    <!-- Ingredients Section - TEXT INPUTS NOT DROPDOWN -->
                    <div class="ingredients-section">
                        <label><i class="fas fa-shopping-basket"></i> Ingredients *</label>
                        <div id="ingredients-container">
                            <div class="ingredient-row">
                                <input type="text" name="ingredient_names[]" class="ingredient-name-input" 
                                       placeholder="e.g., chicken breast, garlic, olive oil" required>
                                <input type="text" name="quantities[]" class="quantity-input" placeholder="Qty" value="1">
                                <input type="text" name="units[]" class="unit-input" placeholder="Unit" value="cup">
                                <button type="button" class="remove-ingredient" onclick="removeIngredient(this)">×</button>
                            </div>
                        </div>
                        <button type="button" class="add-ingredient-btn" onclick="addIngredient()">
                            <i class="fas fa-plus"></i> Add Another Ingredient
                        </button>
                        <small class="form-text" style="display: block; margin-top: 0.5rem; color: #666;">
                            <i class="fas fa-info-circle"></i> New ingredients will be automatically added to our database
                        </small>
                    </div>
                    
                    <div class="form-group">
                        <label for="instructions"><i class="fas fa-list-ol"></i> Instructions *</label>
                        <textarea id="instructions" name="instructions" class="form-control" rows="8" 
                                  placeholder="Step 1: ...&#10;Step 2: ...&#10;Step 3: ..." required></textarea>
                        <small>Enter each step on a new line</small>
                    </div>
                    
                    <div class="tips-box">
                        <h4><i class="fas fa-lightbulb"></i> Tips for a Great Recipe</h4>
                        <ul>
                            <li>Be specific with ingredient names (e.g., "boneless chicken breast" instead of just "chicken")</li>
                            <li>Use precise quantities (e.g., "2 cups" instead of "some")</li>
                            <li>Write clear, step-by-step instructions</li>
                            <li>Mention cooking temperatures and times</li>
                            <li>Add tips for success or variations</li>
                        </ul>
                    </div>
                    
                    <div class="form-actions">
                        <button type="submit" name="submit_recipe" class="btn btn-primary">
                            <i class="fas fa-cloud-upload-alt"></i> Publish Recipe
                        </button>
                        <a href="recipe-search.php" class="btn btn-secondary">
                            <i class="fas fa-times"></i> Cancel
                        </a>
                    </div>
                </form>
            </div>
        </div>
    </div>
    
    <script>
        function addIngredient() {
            const container = document.getElementById('ingredients-container');
            const newRow = document.createElement('div');
            newRow.className = 'ingredient-row';
            newRow.innerHTML = `
                <input type="text" name="ingredient_names[]" class="ingredient-name-input" 
                       placeholder="e.g., chicken breast, garlic, olive oil" required>
                <input type="text" name="quantities[]" class="quantity-input" placeholder="Qty" value="1">
                <input type="text" name="units[]" class="unit-input" placeholder="Unit" value="cup">
                <button type="button" class="remove-ingredient" onclick="removeIngredient(this)">×</button>
            `;
            container.appendChild(newRow);
        }
        
        function removeIngredient(btn) {
            const rows = document.querySelectorAll('.ingredient-row');
            if (rows.length > 1) {
                btn.closest('.ingredient-row').remove();
            } else {
                alert('You need at least one ingredient!');
            }
        }
        
        // Optional: Autocomplete for common ingredients (helpful but not required)
        // This can be added later for better UX
    </script>
</body>
</html>