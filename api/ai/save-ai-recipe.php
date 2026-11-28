<?php
session_start();
require_once '../../includes/functions.php';

header('Content-Type: application/json');

if (!isset($_SESSION['user_id'])) {
    echo json_encode(['success' => false, 'message' => 'Please login to save recipes']);
    exit();
}

$data = json_decode(file_get_contents('php://input'), true);

if (!$data || !isset($data['title']) || !isset($data['instructions'])) {
    echo json_encode(['success' => false, 'message' => 'Invalid recipe data']);
    exit();
}

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

try {
    // Start transaction
    $db->beginTransaction();
    
    // Insert the recipe
    $stmt = $db->prepare("
        INSERT INTO recipes (title, description, instructions, author_id, is_public, created_at)
        VALUES (?, ?, ?, ?, 1, NOW())
    ");
    
    $description = $data['description'] ?? 'AI generated recipe';
    $instructions = $data['instructions'];
    
    $stmt->execute([$data['title'], $description, $instructions, $user_id]);
    $recipe_id = $db->lastInsertId();
    
    // Parse and insert ingredients
    if (isset($data['ingredients'])) {
        $ingredientList = explode(',', $data['ingredients']);
        
        foreach ($ingredientList as $index => $ingredientName) {
            $ingredientName = trim($ingredientName);
            if (empty($ingredientName)) continue;
            
            // Check if ingredient exists
            $stmt = $db->prepare("SELECT id FROM ingredients WHERE name LIKE ?");
            $stmt->execute(["%$ingredientName%"]);
            $ingredient = $stmt->fetch();
            
            if ($ingredient) {
                $ingredient_id = $ingredient['id'];
            } else {
                // Create new ingredient
                $stmt = $db->prepare("INSERT INTO ingredients (name, unit_type) VALUES (?, 'count')");
                $stmt->execute([$ingredientName]);
                $ingredient_id = $db->lastInsertId();
            }
            
            // Link to recipe
            $stmt = $db->prepare("
                INSERT INTO recipe_ingredients (recipe_id, ingredient_id, quantity, unit, display_order)
                VALUES (?, ?, 1, 'to taste', ?)
            ");
            $stmt->execute([$recipe_id, $ingredient_id, $index]);
        }
    }
    
    // Automatically save to user's saved recipes
    $stmt = $db->prepare("
        INSERT INTO saved_recipes (user_id, recipe_id, notes, saved_at)
        VALUES (?, ?, 'AI Generated Recipe', NOW())
    ");
    $stmt->execute([$user_id, $recipe_id]);
    
    $db->commit();
    
    echo json_encode([
        'success' => true,
        'message' => 'Recipe saved to your collection!',
        'recipe_id' => $recipe_id
    ]);
    
} catch (Exception $e) {
    $db->rollBack();
    error_log("Save AI recipe error: " . $e->getMessage());
    echo json_encode(['success' => false, 'message' => 'Failed to save recipe: ' . $e->getMessage()]);
}
?>