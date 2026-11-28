<?php
require_once __DIR__ . '/../config/database.php';
require_once __DIR__ . '/../models/User.php';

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
$userModel = new User();

try {
    // Check authentication for all actions except get
    if ($action !== 'get' && $action !== 'exists') {
        if (!isset($_SESSION['user_id'])) {
            throw new Exception("Authentication required");
        }
    }
    
    switch ($action) {
        case 'get':
            handleGetUser();
            break;
            
        case 'update':
            handleUpdateUser();
            break;
            
        case 'stats':
            handleGetStats();
            break;
            
        case 'history':
            handleGetHistory();
            break;
            
        case 'delete':
            handleDeleteUser();
            break;
            
        case 'exists':
            handleCheckExists();
            break;
            
        case 'preferences':
            handlePreferences();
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

function handleGetUser() {
    global $userModel;
    
    $user_id = $_GET['id'] ?? $_SESSION['user_id'] ?? null;
    
    if (!$user_id) {
        throw new Exception("User ID is required");
    }
    
    $user = $userModel->getById($user_id);
    
    // Don't return email if not the same user
    if ($user_id != ($_SESSION['user_id'] ?? null)) {
        unset($user['email']);
    }
    
    echo json_encode([
        'success' => true,
        'data' => $user
    ]);
}

function handleUpdateUser() {
    global $userModel;
    
    $data = json_decode(file_get_contents('php://input'), true);
    $user_id = $_SESSION['user_id'];
    
    // Allowed fields for update
    $allowed_fields = ['full_name', 'avatar_url', 'dietary_preferences', 'allergies'];
    $update_data = [];
    
    foreach ($data as $key => $value) {
        if (in_array($key, $allowed_fields)) {
            $update_data[$key] = $value;
        }
    }
    
    if (empty($update_data)) {
        throw new Exception("No valid fields to update");
    }
    
    $user = $userModel->updateProfile($user_id, $update_data);
    
    // Update session if username changed
    if (isset($update_data['username'])) {
        $_SESSION['username'] = $update_data['username'];
    }
    
    echo json_encode([
        'success' => true,
        'message' => 'Profile updated successfully',
        'data' => $user
    ]);
}

function handleGetStats() {
    global $userModel;
    
    $user_id = $_SESSION['user_id'];
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $stats = [
        'saved_recipes' => 0,
        'generated_recipes' => 0,
        'total_ingredients' => 0,
        'meal_plans' => 0,
        'total_time_saved' => 0,
        'favorite_category' => null,
        'recent_activity' => []
    ];
    
    try {
        // Count saved recipes
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM saved_recipes WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['saved_recipes'] = $stmt->fetch()['count'];
        
        // Count recipes created by user
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM recipes WHERE author_id = ?");
        $stmt->execute([$user_id]);
        $stats['generated_recipes'] = $stmt->fetch()['count'];
        
        // Count unique ingredients used
        $stmt = $db->prepare("
            SELECT COUNT(DISTINCT ri.ingredient_id) as count 
            FROM recipe_ingredients ri 
            JOIN recipes r ON ri.recipe_id = r.id 
            WHERE r.author_id = ?
        ");
        $stmt->execute([$user_id]);
        $stats['total_ingredients'] = $stmt->fetch()['count'];
        
        // Count meal plans
        $stmt = $db->prepare("SELECT COUNT(*) as count FROM meal_plans WHERE user_id = ?");
        $stmt->execute([$user_id]);
        $stats['meal_plans'] = $stmt->fetch()['count'];
        
        // Calculate total time saved (sum of all recipe times)
        $stmt = $db->prepare("
            SELECT SUM(r.total_time) as total 
            FROM saved_recipes sr 
            JOIN recipes r ON sr.recipe_id = r.id 
            WHERE sr.user_id = ?
        ");
        $stmt->execute([$user_id]);
        $stats['total_time_saved'] = $stmt->fetch()['total'] ?? 0;
        
        // Find favorite category
        $stmt = $db->prepare("
            SELECT c.name, COUNT(*) as count 
            FROM saved_recipes sr 
            JOIN recipes r ON sr.recipe_id = r.id 
            JOIN categories c ON r.category_id = c.id 
            WHERE sr.user_id = ? 
            GROUP BY c.id 
            ORDER BY count DESC 
            LIMIT 1
        ");
        $stmt->execute([$user_id]);
        $favorite = $stmt->fetch();
        if ($favorite) {
            $stats['favorite_category'] = [
                'name' => $favorite['name'],
                'count' => $favorite['count']
            ];
        }
        
        // Get recent activity
        $stmt = $db->prepare("
            (SELECT 'saved' as type, r.title, sr.saved_at as date 
             FROM saved_recipes sr 
             JOIN recipes r ON sr.recipe_id = r.id 
             WHERE sr.user_id = ? 
             ORDER BY sr.saved_at DESC 
             LIMIT 5)
            UNION
            (SELECT 'created' as type, title, created_at as date 
             FROM recipes 
             WHERE author_id = ? 
             ORDER BY created_at DESC 
             LIMIT 5)
            UNION
            (SELECT 'search' as type, ingredient_list as title, created_at as date 
             FROM user_ingredients_history 
             WHERE user_id = ? 
             ORDER BY created_at DESC 
             LIMIT 5)
            ORDER BY date DESC 
            LIMIT 10
        ");
        $stmt->execute([$user_id, $user_id, $user_id]);
        $stats['recent_activity'] = $stmt->fetchAll();
        
    } catch (Exception $e) {
        // Log error but don't break
        error_log("Error getting user stats: " . $e->getMessage());
    }
    
    echo json_encode([
        'success' => true,
        'data' => $stats
    ]);
}

function handleGetHistory() {
    $user_id = $_SESSION['user_id'];
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $page = $_GET['page'] ?? 1;
    $limit = $_GET['limit'] ?? 20;
    $offset = ($page - 1) * $limit;
    
    $type = $_GET['type'] ?? 'all'; // all, searches, saved, created
    
    try {
        $where = "user_id = ?";
        $params = [$user_id];
        
        if ($type === 'searches') {
            $sql = "SELECT * FROM user_ingredients_history WHERE $where ORDER BY created_at DESC LIMIT ? OFFSET ?";
        } elseif ($type === 'saved') {
            $sql = "SELECT sr.*, r.title FROM saved_recipes sr JOIN recipes r ON sr.recipe_id = r.id WHERE sr.$where ORDER BY sr.saved_at DESC LIMIT ? OFFSET ?";
        } elseif ($type === 'created') {
            $sql = "SELECT * FROM recipes WHERE author_id = ? ORDER BY created_at DESC LIMIT ? OFFSET ?";
        } else {
            // Combined recent activity
            $sql = "
                (SELECT 'saved' as type, r.title, sr.saved_at as date, NULL as ingredient_list 
                 FROM saved_recipes sr 
                 JOIN recipes r ON sr.recipe_id = r.id 
                 WHERE sr.user_id = ?)
                UNION
                (SELECT 'created' as type, title, created_at as date, NULL as ingredient_list 
                 FROM recipes 
                 WHERE author_id = ?)
                UNION
                (SELECT 'search' as type, NULL as title, created_at as date, ingredient_list 
                 FROM user_ingredients_history 
                 WHERE user_id = ?)
                ORDER BY date DESC 
                LIMIT ? OFFSET ?
            ";
            $params = [$user_id, $user_id, $user_id];
        }
        
        $params[] = $limit;
        $params[] = $offset;
        
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $history = $stmt->fetchAll();
        
        // Get total count
        if ($type === 'searches') {
            $countSql = "SELECT COUNT(*) as total FROM user_ingredients_history WHERE $where";
        } elseif ($type === 'saved') {
            $countSql = "SELECT COUNT(*) as total FROM saved_recipes WHERE $where";
        } elseif ($type === 'created') {
            $countSql = "SELECT COUNT(*) as total FROM recipes WHERE author_id = ?";
        } else {
            $countSql = "
                SELECT (SELECT COUNT(*) FROM saved_recipes WHERE user_id = ?) + 
                       (SELECT COUNT(*) FROM recipes WHERE author_id = ?) + 
                       (SELECT COUNT(*) FROM user_ingredients_history WHERE user_id = ?) as total
            ";
        }
        
        $stmt = $db->prepare($countSql);
        $stmt->execute([$user_id]);
        $total = $stmt->fetch()['total'];
        
        echo json_encode([
            'success' => true,
            'data' => [
                'history' => $history,
                'total' => $total,
                'page' => $page,
                'limit' => $limit,
                'total_pages' => ceil($total / $limit)
            ]
        ]);
        
    } catch (Exception $e) {
        throw new Exception("Failed to get history: " . $e->getMessage());
    }
}

function handleDeleteUser() {
    global $userModel;
    
    $user_id = $_SESSION['user_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    // Require confirmation
    if (empty($data['confirmation']) || $data['confirmation'] !== 'DELETE') {
        throw new Exception("Confirmation required");
    }
    
    // In a real app, you would:
    // 1. Archive user data
    // 2. Send confirmation email
    // 3. Schedule actual deletion
    
    // For this example, we'll just mark as inactive
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    try {
        // Start transaction
        $db->beginTransaction();
        
        // Mark user as deleted
        $stmt = $db->prepare("UPDATE users SET email = CONCAT(email, '_deleted_', UNIX_TIMESTAMP()), updated_at = NOW() WHERE id = ?");
        $stmt->execute([$user_id]);
        
        // Log deletion request
        $stmt = $db->prepare("INSERT INTO deletion_requests (user_id, requested_at) VALUES (?, NOW())");
        $stmt->execute([$user_id]);
        
        $db->commit();
        
        // Destroy session
        session_destroy();
        
        echo json_encode([
            'success' => true,
            'message' => 'Account deletion requested. All your data will be deleted within 30 days.'
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        throw new Exception("Failed to delete account: " . $e->getMessage());
    }
}

function handleCheckExists() {
    $database = Database::getInstance();
    $db = $database->getConnection();
    
    $field = $_GET['field'] ?? 'username';
    $value = $_GET['value'] ?? '';
    
    if (!in_array($field, ['username', 'email'])) {
        throw new Exception("Invalid field");
    }
    
    if (empty($value)) {
        throw new Exception("Value is required");
    }
    
    $stmt = $db->prepare("SELECT id FROM users WHERE $field = ?");
    $stmt->execute([$value]);
    $exists = $stmt->fetch() !== false;
    
    echo json_encode([
        'success' => true,
        'exists' => $exists
    ]);
}

function handlePreferences() {
    global $userModel;
    
    $user_id = $_SESSION['user_id'];
    $data = json_decode(file_get_contents('php://input'), true);
    
    $allowed_preferences = [
        'vegetarian', 'vegan', 'gluten_free', 'dairy_free', 
        'keto', 'paleo', 'low_carb', 'low_fat', 'high_protein'
    ];
    
    $allowed_allergies = [
        'peanuts', 'tree_nuts', 'shellfish', 'fish', 'eggs', 
        'milk', 'wheat', 'soy', 'sesame', 'mustard'
    ];
    
    $preferences = [];
    $allergies = [];
    
    if (isset($data['preferences']) && is_array($data['preferences'])) {
        foreach ($data['preferences'] as $pref) {
            if (in_array($pref, $allowed_preferences)) {
                $preferences[] = $pref;
            }
        }
    }
    
    if (isset($data['allergies']) && is_array($data['allergies'])) {
        foreach ($data['allergies'] as $allergy) {
            if (in_array($allergy, $allowed_allergies)) {
                $allergies[] = $allergy;
            }
        }
    }
    
    $update_data = [];
    if (!empty($preferences)) {
        $update_data['dietary_preferences'] = json_encode($preferences);
    }
    if (!empty($allergies)) {
        $update_data['allergies'] = json_encode($allergies);
    }
    
    if (empty($update_data)) {
        throw new Exception("No valid preferences to update");
    }
    
    $user = $userModel->updateProfile($user_id, $update_data);
    
    echo json_encode([
        'success' => true,
        'message' => 'Preferences updated successfully',
        'data' => $user
    ]);
}
?>