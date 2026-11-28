<?php
session_start();
require_once '../includes/functions.php';

// Check if user is admin (user_id 1 is admin)
if (!isset($_SESSION['user_id']) || $_SESSION['user_id'] != 1) {
    header('Location: dashboard.php');
    exit();
}

$db = getDBConnection();
$message = '';
$error = '';

// Handle delete actions
if (isset($_GET['delete'])) {
    $type = $_GET['type'] ?? '';
    $id = intval($_GET['id'] ?? 0);
    
    try {
        if ($type == 'recipe') {
            $stmt = $db->prepare("DELETE FROM recipes WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Recipe deleted successfully!";
        } elseif ($type == 'ingredient') {
            $stmt = $db->prepare("DELETE FROM ingredients WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Ingredient deleted successfully!";
        } elseif ($type == 'category') {
            $stmt = $db->prepare("DELETE FROM categories WHERE id = ?");
            $stmt->execute([$id]);
            $message = "Category deleted successfully!";
        } elseif ($type == 'user') {
            // Don't allow deleting yourself
            if ($id != $_SESSION['user_id']) {
                $stmt = $db->prepare("DELETE FROM users WHERE id = ?");
                $stmt->execute([$id]);
                $message = "User deleted successfully!";
            } else {
                $error = "You cannot delete your own account!";
            }
        }
    } catch (PDOException $e) {
        $error = "Delete failed: " . $e->getMessage();
    }
}

// Handle different admin actions
$action = $_GET['action'] ?? 'dashboard';

// Get statistics
$stats = [
    'total_recipes' => $db->query("SELECT COUNT(*) FROM recipes")->fetchColumn(),
    'total_users' => $db->query("SELECT COUNT(*) FROM users")->fetchColumn(),
    'total_ingredients' => $db->query("SELECT COUNT(*) FROM ingredients")->fetchColumn(),
    'total_categories' => $db->query("SELECT COUNT(*) FROM categories")->fetchColumn(),
    'total_saved' => $db->query("SELECT COUNT(*) FROM saved_recipes")->fetchColumn(),
    'total_ratings' => $db->query("SELECT COUNT(*) FROM ratings")->fetchColumn(),
];

// Get recent recipes
$recent_recipes = $db->query("
    SELECT r.*, u.username 
    FROM recipes r 
    JOIN users u ON r.author_id = u.id 
    ORDER BY r.created_at DESC 
    LIMIT 5
")->fetchAll();

// Get recent users
$recent_users = $db->query("
    SELECT * FROM users 
    ORDER BY created_at DESC 
    LIMIT 5
")->fetchAll();

// Get all recipes for recipes page
if ($action == 'recipes') {
    $all_recipes = $db->query("
        SELECT r.*, u.username, c.name as category_name
        FROM recipes r
        LEFT JOIN users u ON r.author_id = u.id
        LEFT JOIN categories c ON r.category_id = c.id
        ORDER BY r.created_at DESC
    ")->fetchAll();
}

// Get all ingredients for ingredients page
if ($action == 'ingredients') {
    $all_ingredients = $db->query("
        SELECT * FROM ingredients 
        ORDER BY category, name
    ")->fetchAll();
}

// Get all categories for categories page
if ($action == 'categories') {
    $all_categories = $db->query("
        SELECT c.*, COUNT(r.id) as recipe_count
        FROM categories c
        LEFT JOIN recipes r ON c.id = r.category_id
        GROUP BY c.id
        ORDER BY c.name
    ")->fetchAll();
}

// Get all users for users page
if ($action == 'users') {
    $all_users = $db->query("
        SELECT u.*, 
               COUNT(DISTINCT r.id) as recipe_count,
               COUNT(DISTINCT sr.id) as saved_count
        FROM users u
        LEFT JOIN recipes r ON u.id = r.author_id
        LEFT JOIN saved_recipes sr ON u.id = sr.user_id
        GROUP BY u.id
        ORDER BY u.created_at DESC
    ")->fetchAll();
}

// Handle add recipe form submission
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_recipe'])) {
    try {
        // Start transaction
        $db->beginTransaction();
        
        // Insert recipe
        $stmt = $db->prepare("
            INSERT INTO recipes (title, description, instructions, author_id, category_id, 
                               prep_time, cook_time, total_time, servings, difficulty, is_public, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, NOW())
        ");
        
        $total_time = intval($_POST['prep_time']) + intval($_POST['cook_time']);
        
        $stmt->execute([
            $_POST['title'],
            $_POST['description'],
            $_POST['instructions'],
            $_SESSION['user_id'], // admin id
            $_POST['category_id'],
            intval($_POST['prep_time']),
            intval($_POST['cook_time']),
            $total_time,
            intval($_POST['servings']),
            $_POST['difficulty']
        ]);
        
        $recipe_id = $db->lastInsertId();
        
        // Insert ingredients
        if (isset($_POST['ingredient_ids'])) {
            for ($i = 0; $i < count($_POST['ingredient_ids']); $i++) {
                if (!empty($_POST['ingredient_ids'][$i]) && !empty($_POST['quantities'][$i]) && !empty($_POST['units'][$i])) {
                    $stmt = $db->prepare("
                        INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, display_order)
                        VALUES (?, ?, ?, ?, ?)
                    ");
                    $stmt->execute([
                        $recipe_id,
                        $_POST['ingredient_ids'][$i],
                        floatval($_POST['quantities'][$i]),
                        $_POST['units'][$i],
                        $i
                    ]);
                }
            }
        }
        
        $db->commit();
        $message = "Recipe added successfully!";
        
        // Redirect to recipes page
        header("Location: admin.php?action=recipes&message=" . urlencode($message));
        exit();
        
    } catch (Exception $e) {
        $db->rollBack();
        $error = "Failed to add recipe: " . $e->getMessage();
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
    <title>Admin Dashboard - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .admin-page {
            padding: 100px 0 2rem;
            min-height: 100vh;
            background: #f8f9fa;
        }
        
        .admin-header {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .admin-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .admin-nav {
            display: flex;
            gap: 1rem;
            margin-top: 1.5rem;
            flex-wrap: wrap;
            border-bottom: 2px solid #e2e8f0;
            padding-bottom: 1rem;
        }
        
        .admin-nav a {
            text-decoration: none;
            color: #666;
            padding: 0.5rem 1rem;
            border-radius: 8px;
            transition: all 0.3s ease;
        }
        
        .admin-nav a:hover {
            background: #f8f9fa;
            color: #667eea;
        }
        
        .admin-nav a.active {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1.5rem;
            margin-bottom: 2rem;
        }
        
        .stat-card {
            background: white;
            padding: 1.5rem;
            border-radius: 16px;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            text-align: center;
            transition: transform 0.3s ease;
        }
        
        .stat-card:hover {
            transform: translateY(-5px);
        }
        
        .stat-icon {
            width: 50px;
            height: 50px;
            margin: 0 auto 1rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            color: white;
            font-size: 1.2rem;
        }
        
        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #333;
            margin-bottom: 0.3rem;
        }
        
        .stat-label {
            color: #666;
            font-size: 0.9rem;
            text-transform: uppercase;
            letter-spacing: 1px;
        }
        
        .admin-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-bottom: 2rem;
        }
        
        .section-header {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .section-header h2 {
            font-size: 1.5rem;
            color: #333;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            cursor: pointer;
            font-weight: 500;
            transition: all 0.3s ease;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            gap: 0.5rem;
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
            padding: 0.3rem 0.8rem;
            font-size: 0.9rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .table {
            width: 100%;
            border-collapse: collapse;
        }
        
        .table th {
            text-align: left;
            padding: 1rem;
            background: #f8f9fa;
            color: #333;
            font-weight: 600;
        }
        
        .table td {
            padding: 1rem;
            border-bottom: 1px solid #e2e8f0;
        }
        
        .table tr:hover {
            background: #f8f9fa;
        }
        
        .badge {
            padding: 0.3rem 0.6rem;
            border-radius: 12px;
            font-size: 0.8rem;
            font-weight: 500;
        }
        
        .badge-success {
            background: #d4edda;
            color: #155724;
        }
        
        .badge-warning {
            background: #fff3cd;
            color: #856404;
        }
        
        .badge-danger {
            background: #f8d7da;
            color: #721c24;
        }
        
        .action-buttons {
            display: flex;
            gap: 0.5rem;
        }
        
        .action-btn {
            background: none;
            border: none;
            color: #666;
            cursor: pointer;
            font-size: 1rem;
            padding: 0.3rem;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .action-btn:hover {
            background: #e9ecef;
            color: #667eea;
        }
        
        .action-btn.delete:hover {
            background: #fee;
            color: #ef476f;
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
        
        .search-box {
            margin-bottom: 1rem;
            display: flex;
            gap: 0.5rem;
        }
        
        .search-box input {
            flex: 1;
            padding: 0.5rem;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        
        .form-group {
            margin-bottom: 1.5rem;
        }
        
        .form-group label {
            display: block;
            margin-bottom: 0.5rem;
            font-weight: 500;
            color: #333;
        }
        
        .form-control {
            width: 100%;
            padding: 0.8rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            font-size: 1rem;
            transition: border-color 0.3s ease;
        }
        
        .form-control:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .form-row {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(150px, 1fr));
            gap: 1rem;
        }
        
        .ingredient-row {
            display: grid;
            grid-template-columns: 1fr 100px 100px 40px;
            gap: 0.5rem;
            margin-bottom: 0.5rem;
        }
        
        .form-actions {
            display: flex;
            gap: 1rem;
            margin-top: 2rem;
        }
        
        textarea.form-control {
            font-family: 'Poppins', sans-serif;
            line-height: 1.6;
        }
        
        @media (max-width: 768px) {
            .admin-nav {
                flex-wrap: wrap;
            }
            
            .stats-grid {
                grid-template-columns: 1fr;
            }
            
            .table {
                display: block;
                overflow-x: auto;
            }
            
            .ingredient-row {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="admin-page">
        <div class="container">
            <!-- Messages -->
            <?php if (isset($_GET['message'])): ?>
                <div class="alert alert-success"><?php echo htmlspecialchars($_GET['message']); ?></div>
            <?php endif; ?>
            
            <?php if ($message): ?>
                <div class="alert alert-success"><?php echo $message; ?></div>
            <?php endif; ?>
            
            <?php if ($error): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Admin Header -->
            <div class="admin-header">
                <h1>Admin Dashboard</h1>
                <p>Welcome back, Admin! Manage your recipe application.</p>
                
                <div class="admin-nav">
                    <a href="?action=dashboard" class="<?php echo $action == 'dashboard' ? 'active' : ''; ?>">
                        <i class="fas fa-tachometer-alt"></i> Dashboard
                    </a>
                    <a href="?action=recipes" class="<?php echo $action == 'recipes' ? 'active' : ''; ?>">
                        <i class="fas fa-utensils"></i> Recipes
                    </a>
                    <a href="?action=ingredients" class="<?php echo $action == 'ingredients' ? 'active' : ''; ?>">
                        <i class="fas fa-carrot"></i> Ingredients
                    </a>
                    <a href="?action=categories" class="<?php echo $action == 'categories' ? 'active' : ''; ?>">
                        <i class="fas fa-tags"></i> Categories
                    </a>
                    <a href="?action=users" class="<?php echo $action == 'users' ? 'active' : ''; ?>">
                        <i class="fas fa-users"></i> Users
                    </a>
                    <a href="?action=add-recipe" class="<?php echo $action == 'add-recipe' ? 'active' : ''; ?>">
                        <i class="fas fa-plus-circle"></i> Add Recipe
                    </a>
                </div>
            </div>
            
            <?php if ($action == 'dashboard'): ?>
                <!-- Statistics -->
                <div class="stats-grid">
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-utensils"></i></div>
                        <div class="stat-number"><?php echo $stats['total_recipes']; ?></div>
                        <div class="stat-label">Total Recipes</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-users"></i></div>
                        <div class="stat-number"><?php echo $stats['total_users']; ?></div>
                        <div class="stat-label">Total Users</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-carrot"></i></div>
                        <div class="stat-number"><?php echo $stats['total_ingredients']; ?></div>
                        <div class="stat-label">Ingredients</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-tags"></i></div>
                        <div class="stat-number"><?php echo $stats['total_categories']; ?></div>
                        <div class="stat-label">Categories</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-heart"></i></div>
                        <div class="stat-number"><?php echo $stats['total_saved']; ?></div>
                        <div class="stat-label">Saved Recipes</div>
                    </div>
                    
                    <div class="stat-card">
                        <div class="stat-icon"><i class="fas fa-star"></i></div>
                        <div class="stat-number"><?php echo $stats['total_ratings']; ?></div>
                        <div class="stat-label">Ratings</div>
                    </div>
                </div>
                
                <!-- Recent Recipes -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Recent Recipes</h2>
                        <a href="?action=recipes" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Author</th>
                                <th>Difficulty</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_recipes as $recipe): ?>
                            <tr>
                                <td>#<?php echo $recipe['id']; ?></td>
                                <td><?php echo htmlspecialchars($recipe['title']); ?></td>
                                <td><?php echo htmlspecialchars($recipe['username']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $recipe['difficulty'] == 'Easy' ? 'success' : 
                                            ($recipe['difficulty'] == 'Medium' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $recipe['difficulty']; ?>
                                    </span>
                                </td>
                                <td><?php echo date('M d, Y', strtotime($recipe['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" class="action-btn" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=edit-recipe&id=<?php echo $recipe['id']; ?>" class="action-btn" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=recipes&delete=1&type=recipe&id=<?php echo $recipe['id']; ?>" 
                                           class="action-btn delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this recipe?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
                <!-- Recent Users -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Recent Users</h2>
                        <a href="?action=users" class="btn btn-secondary btn-sm">View All</a>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($recent_users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="#" class="action-btn" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($action == 'recipes'): ?>
                <!-- All Recipes -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Manage Recipes</h2>
                        <a href="?action=add-recipe" class="btn btn-primary btn-sm">
                            <i class="fas fa-plus"></i> Add Recipe
                        </a>
                    </div>
                    
                    <div class="search-box">
                        <input type="text" id="recipeSearch" placeholder="Search recipes..." onkeyup="searchTable('recipeSearch', 'recipesTable')">
                    </div>
                    
                    <table class="table" id="recipesTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Title</th>
                                <th>Category</th>
                                <th>Author</th>
                                <th>Difficulty</th>
                                <th>Servings</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_recipes as $recipe): ?>
                            <tr>
                                <td>#<?php echo $recipe['id']; ?></td>
                                <td><?php echo htmlspecialchars($recipe['title']); ?></td>
                                <td><?php echo htmlspecialchars($recipe['category_name'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo htmlspecialchars($recipe['username']); ?></td>
                                <td>
                                    <span class="badge badge-<?php 
                                        echo $recipe['difficulty'] == 'Easy' ? 'success' : 
                                            ($recipe['difficulty'] == 'Medium' ? 'warning' : 'danger'); 
                                    ?>">
                                        <?php echo $recipe['difficulty']; ?>
                                    </span>
                                </td>
                                <td><?php echo $recipe['servings']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($recipe['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" class="action-btn" title="View">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                        <a href="?action=edit-recipe&id=<?php echo $recipe['id']; ?>" class="action-btn" title="Edit">
                                            <i class="fas fa-edit"></i>
                                        </a>
                                        <a href="?action=recipes&delete=1&type=recipe&id=<?php echo $recipe['id']; ?>" 
                                           class="action-btn delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this recipe?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($action == 'ingredients'): ?>
                <!-- All Ingredients -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Manage Ingredients</h2>
                        <button class="btn btn-primary btn-sm" onclick="showAddIngredientModal()">
                            <i class="fas fa-plus"></i> Add Ingredient
                        </button>
                    </div>
                    
                    <div class="search-box">
                        <input type="text" id="ingredientSearch" placeholder="Search ingredients..." onkeyup="searchTable('ingredientSearch', 'ingredientsTable')">
                    </div>
                    
                    <table class="table" id="ingredientsTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Category</th>
                                <th>Unit Type</th>
                                <th>Created</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_ingredients as $ingredient): ?>
                            <tr>
                                <td>#<?php echo $ingredient['id']; ?></td>
                                <td><?php echo htmlspecialchars($ingredient['name']); ?></td>
                                <td><?php echo htmlspecialchars($ingredient['category'] ?? 'Uncategorized'); ?></td>
                                <td><?php echo $ingredient['unit_type']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($ingredient['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?action=ingredients&delete=1&type=ingredient&id=<?php echo $ingredient['id']; ?>" 
                                           class="action-btn delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this ingredient?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($action == 'categories'): ?>
                <!-- All Categories -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Manage Categories</h2>
                        <button class="btn btn-primary btn-sm" onclick="showAddCategoryModal()">
                            <i class="fas fa-plus"></i> Add Category
                        </button>
                    </div>
                    
                    <table class="table">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Name</th>
                                <th>Description</th>
                                <th>Icon</th>
                                <th>Recipes</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_categories as $category): ?>
                            <tr>
                                <td>#<?php echo $category['id']; ?></td>
                                <td><?php echo htmlspecialchars($category['name']); ?></td>
                                <td><?php echo htmlspecialchars($category['description'] ?? '-'); ?></td>
                                <td><i class="fas <?php echo $category['icon'] ?? 'fa-tag'; ?>"></i></td>
                                <td><?php echo $category['recipe_count']; ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <a href="?action=categories&delete=1&type=category&id=<?php echo $category['id']; ?>" 
                                           class="action-btn delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this category?')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($action == 'users'): ?>
                <!-- All Users -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Manage Users</h2>
                    </div>
                    
                    <div class="search-box">
                        <input type="text" id="userSearch" placeholder="Search users..." onkeyup="searchTable('userSearch', 'usersTable')">
                    </div>
                    
                    <table class="table" id="usersTable">
                        <thead>
                            <tr>
                                <th>ID</th>
                                <th>Username</th>
                                <th>Email</th>
                                <th>Full Name</th>
                                <th>Recipes</th>
                                <th>Saved</th>
                                <th>Joined</th>
                                <th>Actions</th>
                            </tr>
                        </thead>
                        <tbody>
                            <?php foreach ($all_users as $user): ?>
                            <tr>
                                <td>#<?php echo $user['id']; ?></td>
                                <td><?php echo htmlspecialchars($user['username']); ?></td>
                                <td><?php echo htmlspecialchars($user['email']); ?></td>
                                <td><?php echo htmlspecialchars($user['full_name'] ?? '-'); ?></td>
                                <td><?php echo $user['recipe_count']; ?></td>
                                <td><?php echo $user['saved_count']; ?></td>
                                <td><?php echo date('M d, Y', strtotime($user['created_at'])); ?></td>
                                <td>
                                    <div class="action-buttons">
                                        <?php if ($user['id'] != $_SESSION['user_id']): ?>
                                        <a href="?action=users&delete=1&type=user&id=<?php echo $user['id']; ?>" 
                                           class="action-btn delete" title="Delete"
                                           onclick="return confirm('Are you sure you want to delete this user? This will delete all their recipes and data!')">
                                            <i class="fas fa-trash"></i>
                                        </a>
                                        <?php else: ?>
                                        <span class="badge badge-success">You</span>
                                        <?php endif; ?>
                                    </div>
                                </td>
                            </tr>
                            <?php endforeach; ?>
                        </tbody>
                    </table>
                </div>
                
            <?php elseif ($action == 'add-recipe'): ?>
                <!-- Add Recipe Form -->
                <div class="admin-section">
                    <div class="section-header">
                        <h2>Add New Recipe</h2>
                    </div>
                    
                    <form method="POST" action="" class="recipe-form" onsubmit="return validateForm()">
                        <input type="hidden" name="add_recipe" value="1">
                        
                        <div class="form-group">
                            <label for="title">Recipe Title *</label>
                            <input type="text" id="title" name="title" class="form-control" required>
                        </div>
                        
                        <div class="form-group">
                            <label for="description">Description</label>
                            <textarea id="description" name="description" class="form-control" rows="3"></textarea>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="category_id">Category *</label>
                                <select id="category_id" name="category_id" class="form-control" required>
                                    <option value="">Select Category</option>
                                    <?php
                                    $categories = $db->query("SELECT * FROM categories ORDER BY name")->fetchAll();
                                    foreach ($categories as $cat):
                                    ?>
                                    <option value="<?php echo $cat['id']; ?>"><?php echo htmlspecialchars($cat['name']); ?></option>
                                    <?php endforeach; ?>
                                </select>
                            </div>
                            
                            <div class="form-group">
                                <label for="difficulty">Difficulty *</label>
                                <select id="difficulty" name="difficulty" class="form-control" required>
                                    <option value="Easy">Easy</option>
                                    <option value="Medium">Medium</option>
                                    <option value="Hard">Hard</option>
                                </select>
                            </div>
                        </div>
                        
                        <div class="form-row">
                            <div class="form-group">
                                <label for="prep_time">Prep Time (minutes)</label>
                                <input type="number" id="prep_time" name="prep_time" class="form-control" value="0" min="0">
                            </div>
                            
                            <div class="form-group">
                                <label for="cook_time">Cook Time (minutes)</label>
                                <input type="number" id="cook_time" name="cook_time" class="form-control" value="0" min="0">
                            </div>
                            
                            <div class="form-group">
                                <label for="servings">Servings *</label>
                                <input type="number" id="servings" name="servings" class="form-control" value="4" min="1" required>
                            </div>
                        </div>
                        
                        <div class="form-group">
                            <label for="instructions">Instructions *</label>
                            <textarea id="instructions" name="instructions" class="form-control" rows="10" required></textarea>
                            <small>Enter each step on a new line</small>
                        </div>
                        
                        <div class="form-group">
                            <label>Ingredients *</label>
                            <div id="ingredients-container">
                                <div class="ingredient-row">
                                    <select name="ingredient_ids[]" class="form-control ingredient-select" required>
                                        <option value="">Select Ingredient</option>
                                        <?php
                                        $ingredients = $db->query("SELECT * FROM ingredients ORDER BY name")->fetchAll();
                                        foreach ($ingredients as $ing):
                                        ?>
                                        <option value="<?php echo $ing['id']; ?>"><?php echo htmlspecialchars($ing['name']); ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <input type="number" name="quantities[]" class="form-control quantity-input" placeholder="Quantity" step="0.01" required>
                                    <input type="text" name="units[]" class="form-control unit-input" placeholder="Unit (e.g., cups, tbsp)" required>
                                    <button type="button" class="btn btn-danger btn-sm" onclick="removeIngredient(this)">×</button>
                                </div>
                            </div>
                            <button type="button" class="btn btn-secondary btn-sm" onclick="addIngredient()">
                                <i class="fas fa-plus"></i> Add Ingredient
                            </button>
                            <small class="form-text text-muted">Add at least one ingredient</small>
                        </div>
                        
                        <div class="form-actions">
                            <button type="submit" class="btn btn-primary">Save Recipe</button>
                            <a href="?action=dashboard" class="btn btn-secondary">Cancel</a>
                        </div>
                    </form>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <script>
    // Search function for tables
    function searchTable(inputId, tableId) {
        const input = document.getElementById(inputId);
        const filter = input.value.toUpperCase();
        const table = document.getElementById(tableId);
        const rows = table.getElementsByTagName('tr');
        
        for (let i = 1; i < rows.length; i++) {
            const cells = rows[i].getElementsByTagName('td');
            let found = false;
            
            for (let j = 0; j < cells.length - 1; j++) { // Skip actions column
                if (cells[j]) {
                    const textValue = cells[j].textContent || cells[j].innerText;
                    if (textValue.toUpperCase().indexOf(filter) > -1) {
                        found = true;
                        break;
                    }
                }
            }
            
            rows[i].style.display = found ? '' : 'none';
        }
    }
    
    // Add ingredient row
    function addIngredient() {
        const container = document.getElementById('ingredients-container');
        const newRow = document.createElement('div');
        newRow.className = 'ingredient-row';
        newRow.innerHTML = `
            <select name="ingredient_ids[]" class="form-control ingredient-select" required>
                <option value="">Select Ingredient</option>
                <?php foreach ($ingredients as $ing): ?>
                <option value="<?php echo $ing['id']; ?>"><?php echo htmlspecialchars($ing['name']); ?></option>
                <?php endforeach; ?>
            </select>
            <input type="number" name="quantities[]" class="form-control quantity-input" placeholder="Quantity" step="0.01" required>
            <input type="text" name="units[]" class="form-control unit-input" placeholder="Unit" required>
            <button type="button" class="btn btn-danger btn-sm" onclick="removeIngredient(this)">×</button>
        `;
        container.appendChild(newRow);
    }
    
    // Remove ingredient row
    function removeIngredient(btn) {
        if (document.querySelectorAll('.ingredient-row').length > 1) {
            btn.closest('.ingredient-row').remove();
        } else {
            alert('You need at least one ingredient!');
        }
    }
    
    // Validate form before submit
    function validateForm() {
        const ingredientSelects = document.querySelectorAll('.ingredient-select');
        for (let select of ingredientSelects) {
            if (!select.value) {
                alert('Please select an ingredient for all rows');
                return false;
            }
        }
        return true;
    }
    
    // Modal functions (can be expanded)
    function showAddIngredientModal() {
        alert('Add ingredient functionality - To be implemented');
    }
    
    function showAddCategoryModal() {
        alert('Add category functionality - To be implemented');
    }
    </script>
</body>
</html>