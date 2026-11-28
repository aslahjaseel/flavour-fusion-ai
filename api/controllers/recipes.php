<?php
// Turn on errors for debugging
error_reporting(E_ALL);
ini_set('display_errors', 1);

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');
header('Access-Control-Allow-Credentials: true');

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

require_once __DIR__ . '/../models/Recipe.php';

session_start();

$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'save':
            handleSave();
            break;
        case 'unsave':
            handleUnsave();
            break;
        case 'get':
            handleGet();
            break;
        case 'search':
            handleSearch();
            break;
        default:
            echo json_encode([
                'success' => false,
                'message' => 'Invalid action. Use ?action=save or ?action=unsave'
            ]);
            break;
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function handleSave() {
    global $recipeModel;
    
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please login to save recipes');
    }
    
    // Get input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data || !isset($data['recipe_id'])) {
        throw new Exception('Recipe ID is required');
    }
    
    $recipe_id = intval($data['recipe_id']);
    $user_id = $_SESSION['user_id'];
    $notes = $data['notes'] ?? null;
    
    // Initialize Recipe model
    $recipeModel = new Recipe();
    
    // Save for user
    $save_id = $recipeModel->saveForUser($recipe_id, $user_id, $notes);
    
    echo json_encode([
        'success' => true,
        'message' => 'Recipe saved successfully!',
        'save_id' => $save_id
    ]);
}

function handleUnsave() {
    global $recipeModel;
    
    // Check authentication
    if (!isset($_SESSION['user_id'])) {
        throw new Exception('Please login to unsave recipes');
    }
    
    // Get input
    $input = file_get_contents('php://input');
    $data = json_decode($input, true);
    
    if (!$data || !isset($data['recipe_id'])) {
        throw new Exception('Recipe ID is required');
    }
    
    $recipe_id = intval($data['recipe_id']);
    $user_id = $_SESSION['user_id'];
    
    // Initialize Recipe model
    $recipeModel = new Recipe();
    
    // Unsave for user
    $recipeModel->unsaveForUser($recipe_id, $user_id);
    
    echo json_encode([
        'success' => true,
        'message' => 'Recipe removed from saved!'
    ]);
}

function handleGet() {
    $recipe_id = $_GET['id'] ?? 0;
    
    if (!$recipe_id) {
        throw new Exception('Recipe ID is required');
    }
    
    $recipeModel = new Recipe();
    $recipe = $recipeModel->getById($recipe_id);
    
    echo json_encode([
        'success' => true,
        'data' => $recipe
    ]);
}

function handleSearch() {
    $query = $_GET['q'] ?? '';
    $page = $_GET['page'] ?? 1;
    $limit = $_GET['limit'] ?? 12;
    
    $filters = [];
    if (isset($_GET['category'])) $filters['category'] = $_GET['category'];
    if (isset($_GET['difficulty'])) $filters['difficulty'] = $_GET['difficulty'];
    if (isset($_GET['max_time'])) $filters['max_time'] = $_GET['max_time'];
    
    $recipeModel = new Recipe();
    $results = $recipeModel->search($query, $filters, $page, $limit);
    
    echo json_encode([
        'success' => true,
        'data' => $results
    ]);
}
?>