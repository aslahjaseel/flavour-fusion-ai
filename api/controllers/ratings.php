<?php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE');
header('Access-Control-Allow-Headers: Content-Type, Authorization');

session_start();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

$action = $_GET['action'] ?? ($_POST['action'] ?? '');
$db = Database::getInstance()->getConnection();

try {
    switch ($action) {
        case 'rate':
            handleRate();
            break;
            
        case 'get':
            handleGetRating();
            break;
            
        case 'get_recipe_ratings':
            handleGetRecipeRatings();
            break;
            
        case 'get_user_rating':
            handleGetUserRating();
            break;
            
        default:
            throw new Exception("Invalid action");
    }
} catch (Exception $e) {
    http_response_code(400);
    echo json_encode([
        'success' => false,
        'message' => $e->getMessage()
    ]);
}

function handleRate() {
    global $db;
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Authentication required");
    }
    
    $data = json_decode(file_get_contents('php://input'), true);
    
    if (empty($data['recipe_id'])) {
        throw new Exception("Recipe ID is required");
    }
    
    if (empty($data['rating']) || $data['rating'] < 1 || $data['rating'] > 5) {
        throw new Exception("Valid rating (1-5) is required");
    }
    
    $user_id = $_SESSION['user_id'];
    $recipe_id = intval($data['recipe_id']);
    $rating = floatval($data['rating']);
    $review = $data['review'] ?? null;
    
    // Check if rating exists
    $stmt = $db->prepare("SELECT id FROM ratings WHERE user_id = ? AND recipe_id = ?");
    $stmt->execute([$user_id, $recipe_id]);
    $existing = $stmt->fetch();
    
    try {
        if ($existing) {
            // Update existing rating
            $stmt = $db->prepare("
                UPDATE ratings 
                SET rating = ?, review = ?, updated_at = NOW() 
                WHERE id = ?
            ");
            $stmt->execute([$rating, $review, $existing['id']]);
            $message = "Rating updated successfully";
        } else {
            // Insert new rating
            $stmt = $db->prepare("
                INSERT INTO ratings (user_id, recipe_id, rating, review, created_at, updated_at) 
                VALUES (?, ?, ?, ?, NOW(), NOW())
            ");
            $stmt->execute([$user_id, $recipe_id, $rating, $review]);
            $message = "Rating submitted successfully";
        }
        
        // Update recipe average rating
        updateRecipeAverageRating($recipe_id);
        
        echo json_encode([
            'success' => true,
            'message' => $message,
            'rating_id' => $existing ? $existing['id'] : $db->lastInsertId()
        ]);
        
    } catch (PDOException $e) {
        throw new Exception("Database error: " . $e->getMessage());
    }
}

function handleGetRating() {
    global $db;
    
    $rating_id = $_GET['id'] ?? null;
    if (!$rating_id) {
        throw new Exception("Rating ID is required");
    }
    
    $stmt = $db->prepare("
        SELECT r.*, u.username, u.avatar_url
        FROM ratings r
        JOIN users u ON r.user_id = u.id
        WHERE r.id = ?
    ");
    $stmt->execute([$rating_id]);
    $rating = $stmt->fetch(PDO::FETCH_ASSOC);
    
    if (!$rating) {
        throw new Exception("Rating not found");
    }
    
    echo json_encode([
        'success' => true,
        'data' => $rating
    ]);
}

function handleGetRecipeRatings() {
    global $db;
    
    $recipe_id = $_GET['recipe_id'] ?? null;
    if (!$recipe_id) {
        throw new Exception("Recipe ID is required");
    }
    
    $page = intval($_GET['page'] ?? 1);
    $limit = intval($_GET['limit'] ?? 10);
    $offset = ($page - 1) * $limit;
    
    // Get ratings
    $stmt = $db->prepare("
        SELECT r.*, u.username, u.avatar_url
        FROM ratings r
        JOIN users u ON r.user_id = u.id
        WHERE r.recipe_id = ?
        ORDER BY r.created_at DESC
        LIMIT ? OFFSET ?
    ");
    $stmt->execute([$recipe_id, $limit, $offset]);
    $ratings = $stmt->fetchAll(PDO::FETCH_ASSOC);
    
    // Get total count
    $stmt = $db->prepare("SELECT COUNT(*) as total FROM ratings WHERE recipe_id = ?");
    $stmt->execute([$recipe_id]);
    $total = $stmt->fetch()['total'];
    
    // Get average rating
    $stmt = $db->prepare("
        SELECT 
            AVG(rating) as avg_rating,
            COUNT(*) as total_ratings,
            SUM(CASE WHEN rating = 5 THEN 1 ELSE 0 END) as five_star,
            SUM(CASE WHEN rating = 4 THEN 1 ELSE 0 END) as four_star,
            SUM(CASE WHEN rating = 3 THEN 1 ELSE 0 END) as three_star,
            SUM(CASE WHEN rating = 2 THEN 1 ELSE 0 END) as two_star,
            SUM(CASE WHEN rating = 1 THEN 1 ELSE 0 END) as one_star
        FROM ratings 
        WHERE recipe_id = ?
    ");
    $stmt->execute([$recipe_id]);
    $stats = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => [
            'ratings' => $ratings,
            'stats' => $stats,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ]
    ]);
}

function handleGetUserRating() {
    global $db;
    
    if (!isset($_SESSION['user_id'])) {
        throw new Exception("Authentication required");
    }
    
    $recipe_id = $_GET['recipe_id'] ?? null;
    if (!$recipe_id) {
        throw new Exception("Recipe ID is required");
    }
    
    $user_id = $_SESSION['user_id'];
    
    $stmt = $db->prepare("
        SELECT * FROM ratings 
        WHERE user_id = ? AND recipe_id = ?
    ");
    $stmt->execute([$user_id, $recipe_id]);
    $rating = $stmt->fetch(PDO::FETCH_ASSOC);
    
    echo json_encode([
        'success' => true,
        'data' => $rating ?: null
    ]);
}

function updateRecipeAverageRating($recipe_id) {
    global $db;
    
    // Calculate average rating
    $stmt = $db->prepare("SELECT AVG(rating) as avg_rating FROM ratings WHERE recipe_id = ?");
    $stmt->execute([$recipe_id]);
    $result = $stmt->fetch(PDO::FETCH_ASSOC);
    
    $avg_rating = $result['avg_rating'] ?? 0;
    
    // You could store this in a cache or update a recipes.avg_rating column if you have one
    // For now, we'll just return it
    return $avg_rating;
}
?>