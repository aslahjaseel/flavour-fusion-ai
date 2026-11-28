<?php
require_once '../includes/functions.php';

header('Content-Type: application/json');

$db = getDBConnection();

// Get latest 6 recipes from main database
$stmt = $db->prepare("
    SELECT id, title, description, created_at 
    FROM recipes 
    WHERE is_public = 1 
    ORDER BY id DESC 
    LIMIT 6
");
$stmt->execute();
$recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

$featured = [];
foreach ($recipes as $recipe) {
    $featured[] = [
        'id' => $recipe['id'],
        'recipe_title' => $recipe['title'],
        'ingredients' => substr($recipe['description'] ?? 'Delicious recipe', 0, 60) . '...',
        'cooking_time' => '30 mins',
        'calories' => '350 kcal',
        'created_at' => $recipe['created_at']
    ];
}

echo json_encode($featured);
?>