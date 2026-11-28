<?php
require_once __DIR__ . '/../config/database.php';

class Recipe {
    private $db;
    private $table = 'recipes';
    
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }
    
    // Get all recipes with pagination
    public function getAll($page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT r.*, 
                    u.username as author_name,
                    c.name as category_name,
                    COUNT(DISTINCT sr.id) as saved_count
             FROM recipes r
             LEFT JOIN users u ON r.author_id = u.id
             LEFT JOIN categories c ON r.category_id = c.id
             LEFT JOIN saved_recipes sr ON r.id = sr.recipe_id
             WHERE r.is_public = 1
             GROUP BY r.id
             ORDER BY r.created_at DESC
             LIMIT ? OFFSET ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$limit, $offset]);
        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count
        $totalStmt = $this->db->query("SELECT COUNT(*) as total FROM recipes WHERE is_public = 1");
        $total = $totalStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'recipes' => $recipes,
            'total' => $total['total'] ?? 0,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil(($total['total'] ?? 0) / $limit)
        ];
    }
    
    // Get recipe by ID with all details - FIXED
    public function getById($id) {
        $sql = "SELECT r.*, 
                    u.username as author_name,
                    u.avatar_url as author_avatar,
                    c.name as category_name,
                    n.calories, n.protein, n.carbs, n.fat,
                    n.fiber, n.sugar, n.sodium, n.cholesterol
             FROM recipes r
             LEFT JOIN users u ON r.author_id = u.id
             LEFT JOIN categories c ON r.category_id = c.id
             LEFT JOIN nutrition_info n ON r.id = n.recipe_id
             WHERE r.id = ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $recipe = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if (!$recipe) {
            throw new Exception("Recipe not found");
        }
        
        // Get ingredients
        $sql = "SELECT i.name, ri.quantity, ri.unit, ri.notes, ri.optional
             FROM recipe_ingredients ri
             JOIN ingredients i ON ri.ingredient_id = i.id
             WHERE ri.recipe_id = ?
             ORDER BY ri.display_order";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$id]);
        $recipe['ingredients'] = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Increment view count
        $updateStmt = $this->db->prepare("UPDATE recipes SET views = views + 1 WHERE id = ?");
        $updateStmt->execute([$id]);
        
        return $recipe;
    }
    
    // Search recipes - FIXED
    public function search($query, $filters = [], $page = 1, $limit = 12) {
        $offset = ($page - 1) * $limit;
        $params = [];
        $whereClauses = ["r.is_public = 1"];
        
        // Search in title and description
        if (!empty($query)) {
            $whereClauses[] = "(r.title LIKE ? OR r.description LIKE ?)";
            $searchTerm = "%" . $query . "%";
            $params[] = $searchTerm;
            $params[] = $searchTerm;
        }
        
        // Apply filters
        if (!empty($filters['category']) && $filters['category'] !== 'all') {
            $whereClauses[] = "r.category_id = ?";
            $params[] = $filters['category'];
        }
        
        if (!empty($filters['difficulty']) && $filters['difficulty'] !== 'all') {
            $whereClauses[] = "r.difficulty = ?";
            $params[] = $filters['difficulty'];
        }
        
        if (!empty($filters['max_time'])) {
            $whereClauses[] = "r.total_time <= ?";
            $params[] = $filters['max_time'];
        }
        
        // Build query
        $where = implode(" AND ", $whereClauses);
        
        $sql = "SELECT r.*, 
                       u.username as author_name,
                       c.name as category_name,
                       COUNT(DISTINCT sr.id) as saved_count
                FROM recipes r
                LEFT JOIN users u ON r.author_id = u.id
                LEFT JOIN categories c ON r.category_id = c.id
                LEFT JOIN saved_recipes sr ON r.id = sr.recipe_id
                WHERE $where
                GROUP BY r.id
                ORDER BY r.created_at DESC
                LIMIT ? OFFSET ?";
        
        // Add pagination parameters
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($params);
        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total count
        $countSql = "SELECT COUNT(DISTINCT r.id) as total
                     FROM recipes r
                     LEFT JOIN categories c ON r.category_id = c.id
                     WHERE $where";
        
        $countStmt = $this->db->prepare($countSql);
        $countStmt->execute(array_slice($params, 0, -2));
        $total = $countStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'recipes' => $recipes,
            'total' => $total['total'] ?? 0,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil(($total['total'] ?? 0) / $limit)
        ];
    }
    
    // Generate recipes based on ingredients (AI simulation) - FIXED
    public function generateFromIngredients($ingredients, $servings = 1, $user_id = null) {
        // Simulate AI processing - in real app, this would call AI service
        $ingredientList = explode(',', $ingredients);
        $ingredientList = array_map('trim', $ingredientList);
        $ingredientList = array_filter($ingredientList);
        
        if (empty($ingredientList)) {
            return [];
        }
        
        // Find matching recipes
        $placeholders = implode(',', array_fill(0, count($ingredientList), '?'));
        
        $sql = "SELECT r.*, 
                    COUNT(DISTINCT ri.ingredient_id) as match_count,
                    (SELECT COUNT(DISTINCT ingredient_id) FROM recipe_ingredients WHERE recipe_id = r.id) as total_ingredients,
                    c.name as category_name
             FROM recipes r
             LEFT JOIN recipe_ingredients ri ON r.id = ri.recipe_id
             LEFT JOIN ingredients i ON ri.ingredient_id = i.id
             LEFT JOIN categories c ON r.category_id = c.id
             WHERE i.name IN ($placeholders) AND r.is_public = 1
             GROUP BY r.id
             HAVING match_count > 0
             ORDER BY match_count DESC, total_ingredients ASC
             LIMIT 10";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute($ingredientList);
        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // If no matches, return some random recipes
        if (empty($recipes)) {
            $sql = "SELECT r.*, 
                           0 as match_count,
                           (SELECT COUNT(DISTINCT ingredient_id) FROM recipe_ingredients WHERE recipe_id = r.id) as total_ingredients,
                           c.name as category_name
                    FROM recipes r
                    LEFT JOIN categories c ON r.category_id = c.id
                    WHERE r.is_public = 1
                    ORDER BY RAND()
                    LIMIT 6";
            $stmt = $this->db->prepare($sql);
            $stmt->execute();
            $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        }
        
        // Adjust servings for each recipe
        foreach ($recipes as &$recipe) {
            $recipe['adjusted_servings'] = $servings;
            $recipe['match_percentage'] = ($recipe['total_ingredients'] > 0) ? 
                round(($recipe['match_count'] / $recipe['total_ingredients']) * 100) : 0;
            
            // Get ingredients for this recipe
            $sql = "SELECT i.name, ri.quantity, ri.unit, ri.notes
                 FROM recipe_ingredients ri
                 JOIN ingredients i ON ri.ingredient_id = i.id
                 WHERE ri.recipe_id = ?
                 ORDER BY ri.display_order";
            
            $stmt = $this->db->prepare($sql);
            $stmt->execute([$recipe['id']]);
            $recipeIngredients = $stmt->fetchAll(PDO::FETCH_ASSOC);
            
            // Adjust ingredient quantities based on servings
            foreach ($recipeIngredients as &$ingredient) {
                $ingredient['adjusted_quantity'] = $this->adjustQuantity(
                    $ingredient['quantity'],
                    $recipe['servings'],
                    $servings
                );
                $ingredient['has_ingredient'] = in_array(strtolower($ingredient['name']), array_map('strtolower', $ingredientList));
            }
            
            $recipe['ingredients'] = $recipeIngredients;
        }
        
        return $recipes;
    }
    
    // Create new recipe - FIXED
    public function create($data, $user_id) {
        $recipeData = [
            'title' => $data['title'],
            'description' => $data['description'] ?? null,
            'instructions' => $data['instructions'],
            'prep_time' => $data['prep_time'] ?? 0,
            'cook_time' => $data['cook_time'] ?? 0,
            'total_time' => ($data['prep_time'] ?? 0) + ($data['cook_time'] ?? 0),
            'servings' => $data['servings'] ?? 1,
            'difficulty' => $data['difficulty'] ?? 'Medium',
            'category_id' => $data['category_id'] ?? null,
            'author_id' => $user_id,
            'is_public' => $data['is_public'] ?? true,
            'created_at' => date('Y-m-d H:i:s'),
            'updated_at' => date('Y-m-d H:i:s')
        ];
        
        // Insert recipe
        $columns = implode(", ", array_keys($recipeData));
        $placeholders = implode(", ", array_fill(0, count($recipeData), "?"));
        
        $sql = "INSERT INTO $this->table ($columns) VALUES ($placeholders)";
        $stmt = $this->db->prepare($sql);
        $stmt->execute(array_values($recipeData));
        $recipe_id = $this->db->lastInsertId();
        
        // Add ingredients
        if (!empty($data['ingredients'])) {
            foreach ($data['ingredients'] as $order => $ingredient) {
                // First, get or create ingredient
                $ingredient_id = $this->getOrCreateIngredient($ingredient['name']);
                
                // Add to recipe_ingredients
                $sql = "INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, notes, optional, display_order) 
                        VALUES (?, ?, ?, ?, ?, ?, ?)";
                $stmt = $this->db->prepare($sql);
                $stmt->execute([
                    $recipe_id,
                    $ingredient_id,
                    $ingredient['quantity'],
                    $ingredient['unit'] ?? '',
                    $ingredient['notes'] ?? null,
                    $ingredient['optional'] ?? false,
                    $order
                ]);
            }
        }
        
        // Add nutrition info if provided
        if (!empty($data['nutrition'])) {
            $nutritionData = array_merge(
                ['recipe_id' => $recipe_id, 'created_at' => date('Y-m-d H:i:s')],
                $data['nutrition']
            );
            
            $columns = implode(", ", array_keys($nutritionData));
            $placeholders = implode(", ", array_fill(0, count($nutritionData), "?"));
            
            $sql = "INSERT INTO nutrition_info ($columns) VALUES ($placeholders)";
            $stmt = $this->db->prepare($sql);
            $stmt->execute(array_values($nutritionData));
        }
        
        return $recipe_id;
    }
    
    // Save recipe for user - FIXED
    public function saveForUser($recipe_id, $user_id, $notes = null) {
        // Check if already saved
        $stmt = $this->db->prepare("SELECT id FROM saved_recipes WHERE recipe_id = ? AND user_id = ?");
        $stmt->execute([$recipe_id, $user_id]);
        $existing = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($existing) {
            // Update notes if provided
            if ($notes !== null) {
                $stmt = $this->db->prepare("UPDATE saved_recipes SET notes = ?, saved_at = NOW() WHERE id = ?");
                $stmt->execute([$notes, $existing['id']]);
            }
            return $existing['id'];
        }
        
        // Save new
        $stmt = $this->db->prepare("INSERT INTO saved_recipes (recipe_id, user_id, notes, saved_at) VALUES (?, ?, ?, NOW())");
        $stmt->execute([$recipe_id, $user_id, $notes]);
        
        return $this->db->lastInsertId();
    }
    
    // Unsave recipe for user - FIXED
    public function unsaveForUser($recipe_id, $user_id) {
        $stmt = $this->db->prepare("DELETE FROM saved_recipes WHERE recipe_id = ? AND user_id = ?");
        $stmt->execute([$recipe_id, $user_id]);
        return true;
    }
    
    // Get user's saved recipes - FIXED
    public function getSavedRecipes($user_id, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        
        $sql = "SELECT r.*, 
                    sr.saved_at, sr.notes as saved_notes,
                    u.username as author_name,
                    c.name as category_name
             FROM saved_recipes sr
             JOIN recipes r ON sr.recipe_id = r.id
             LEFT JOIN users u ON r.author_id = u.id
             LEFT JOIN categories c ON r.category_id = c.id
             WHERE sr.user_id = ?
             ORDER BY sr.saved_at DESC
             LIMIT ? OFFSET ?";
        
        $stmt = $this->db->prepare($sql);
        $stmt->execute([$user_id, $limit, $offset]);
        $recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        $totalStmt = $this->db->prepare("SELECT COUNT(*) as total FROM saved_recipes WHERE user_id = ?");
        $totalStmt->execute([$user_id]);
        $total = $totalStmt->fetch(PDO::FETCH_ASSOC);
        
        return [
            'recipes' => $recipes,
            'total' => $total['total'] ?? 0,
            'page' => $page,
            'limit' => $limit,
            'total_pages' => ceil(($total['total'] ?? 0) / $limit)
        ];
    }
    
    // Get or create ingredient - FIXED
    private function getOrCreateIngredient($name) {
        $stmt = $this->db->prepare("SELECT id FROM ingredients WHERE name = ?");
        $stmt->execute([$name]);
        $ingredient = $stmt->fetch(PDO::FETCH_ASSOC);
        
        if ($ingredient) {
            return $ingredient['id'];
        }
        
        // Create new ingredient
        $stmt = $this->db->prepare("INSERT INTO ingredients (name, created_at) VALUES (?, NOW())");
        $stmt->execute([$name]);
        return $this->db->lastInsertId();
    }
    
    // Adjust ingredient quantity based on servings
    private function adjustQuantity($quantity, $originalServings, $newServings) {
        if ($originalServings == $newServings) {
            return $quantity;
        }
        
        $ratio = $newServings / $originalServings;
        $adjusted = $quantity * $ratio;
        
        // Round to reasonable precision
        return round($adjusted, 2);
    }
}
?>