<?php
// api/controllers/shopping.php
require_once __DIR__ . '/../config/database.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: http://localhost');
header('Access-Control-Allow-Credentials: true');
header('Access-Control-Allow-Methods: GET, POST, PUT, DELETE, OPTIONS');
header('Access-Control-Allow-Headers: Content-Type, Authorization, X-Requested-With');

session_start();

// Handle preflight requests
if ($_SERVER['REQUEST_METHOD'] === 'OPTIONS') {
    http_response_code(200);
    exit();
}

// Check if user is logged in
function requireAuth() {
    if (!isset($_SESSION['user_id'])) {
        echo json_encode(['success' => false, 'message' => 'Authentication required']);
        exit();
    }
    return $_SESSION['user_id'];
}

// Handle different actions
$action = $_GET['action'] ?? '';

try {
    switch ($action) {
        case 'add-from-recipe':
            addFromRecipe();
            break;
        case 'add-items':
            addItems();
            break;
        case 'create-list':
            createList();
            break;
        case 'get-lists':
            getLists();
            break;
        case 'get-list-items':
            getListItems();
            break;
        case 'update-item':
            updateItem();
            break;
        case 'delete-item':
            deleteItem();
            break;
        case 'delete-list':
            deleteList();
            break;
        default:
            echo json_encode(['success' => false, 'message' => 'Invalid action']);
            break;
    }
} catch (Exception $e) {
    echo json_encode(['success' => false, 'message' => 'Error: ' . $e->getMessage()]);
}

// Add ingredients from recipe to shopping list (all ingredients)
function addFromRecipe() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $recipe_id = $data['recipe_id'] ?? 0;
    $list_id = $data['list_id'] ?? null;
    
    if (!$recipe_id) {
        echo json_encode(['success' => false, 'message' => 'Invalid recipe ID']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    try {
        // If no list_id provided, get or create default list
        if (!$list_id) {
            $stmt = $db->prepare("
                SELECT id FROM shopping_lists 
                WHERE user_id = ? AND list_name = 'Default List'
                ORDER BY created_at DESC LIMIT 1
            ");
            $stmt->execute([$user_id]);
            $shopping_list = $stmt->fetch();
            
            if (!$shopping_list) {
                $stmt = $db->prepare("
                    INSERT INTO shopping_lists (user_id, list_name, created_at) 
                    VALUES (?, 'Default List', NOW())
                ");
                $stmt->execute([$user_id]);
                $list_id = $db->lastInsertId();
            } else {
                $list_id = $shopping_list['id'];
            }
        } else {
            // Verify list belongs to user
            $stmt = $db->prepare("SELECT id FROM shopping_lists WHERE id = ? AND user_id = ?");
            $stmt->execute([$list_id, $user_id]);
            if (!$stmt->fetch()) {
                echo json_encode(['success' => false, 'message' => 'List not found']);
                return;
            }
        }
        
        // Get recipe ingredients
        $stmt = $db->prepare("
            SELECT ri.ingredient_id, ri.quantity, ri.unit
            FROM recipe_ingredients ri
            WHERE ri.recipe_id = ?
        ");
        $stmt->execute([$recipe_id]);
        $ingredients = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Add ingredients to shopping list
        $added_count = 0;
        $skipped_count = 0;
        
        $db->beginTransaction();
        
        foreach ($ingredients as $ingredient) {
            // Check if already in list (not purchased)
            $stmt = $db->prepare("
                SELECT id FROM shopping_list_items 
                WHERE shopping_list_id = ? AND ingredient_id = ? AND purchased = 0
            ");
            $stmt->execute([$list_id, $ingredient['ingredient_id']]);
            
            if (!$stmt->fetch()) {
                $stmt = $db->prepare("
                    INSERT INTO shopping_list_items (shopping_list_id, ingredient_id, quantity, unit, purchased)
                    VALUES (?, ?, ?, ?, 0)
                ");
                $stmt->execute([
                    $list_id,
                    $ingredient['ingredient_id'],
                    floatval($ingredient['quantity']),
                    $ingredient['unit']
                ]);
                $added_count++;
            } else {
                $skipped_count++;
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => "Added $added_count ingredients to shopping list" . ($skipped_count > 0 ? " ($skipped_count already in list)" : ""),
            'added' => $added_count,
            'skipped' => $skipped_count,
            'list_id' => $list_id
        ]);
        
    } catch (PDOException $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Add specific items to shopping list (from checked checkboxes)
function addItems() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $list_id = $data['list_id'] ?? 0;
    $items = $data['items'] ?? [];
    
    if (!$list_id) {
        echo json_encode(['success' => false, 'message' => 'List ID required']);
        return;
    }
    
    if (empty($items)) {
        echo json_encode(['success' => false, 'message' => 'No items to add']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    // Verify list belongs to user
    $stmt = $db->prepare("SELECT id FROM shopping_lists WHERE id = ? AND user_id = ?");
    $stmt->execute([$list_id, $user_id]);
    if (!$stmt->fetch()) {
        echo json_encode(['success' => false, 'message' => 'List not found']);
        return;
    }
    
    $added = 0;
    $skipped = 0;
    
    try {
        $db->beginTransaction();
        
        foreach ($items as $item) {
            // Check if item already exists in list (not purchased)
            $stmt = $db->prepare("
                SELECT id FROM shopping_list_items 
                WHERE shopping_list_id = ? AND ingredient_id = ? AND purchased = 0
            ");
            $stmt->execute([$list_id, $item['ingredient_id']]);
            
            if (!$stmt->fetch()) {
                $stmt = $db->prepare("
                    INSERT INTO shopping_list_items (shopping_list_id, ingredient_id, quantity, unit, purchased)
                    VALUES (?, ?, ?, ?, 0)
                ");
                $stmt->execute([
                    $list_id,
                    $item['ingredient_id'],
                    floatval($item['quantity']),
                    $item['unit']
                ]);
                $added++;
            } else {
                $skipped++;
            }
        }
        
        $db->commit();
        
        echo json_encode([
            'success' => true,
            'message' => "Added $added items to shopping list" . ($skipped > 0 ? " ($skipped already in list)" : ""),
            'added' => $added,
            'skipped' => $skipped
        ]);
        
    } catch (Exception $e) {
        $db->rollBack();
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Create new shopping list
function createList() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $list_name = $data['list_name'] ?? 'New Shopping List';
    
    $db = Database::getInstance()->getConnection();
    
    try {
        $stmt = $db->prepare("
            INSERT INTO shopping_lists (user_id, list_name, created_at) 
            VALUES (?, ?, NOW())
        ");
        $stmt->execute([$user_id, $list_name]);
        $list_id = $db->lastInsertId();
        
        echo json_encode([
            'success' => true,
            'message' => 'Shopping list created successfully',
            'list_id' => $list_id,
            'list_name' => $list_name
        ]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Get user's shopping lists
function getLists() {
    $user_id = requireAuth();
    
    $db = Database::getInstance()->getConnection();
    
    try {
        $stmt = $db->prepare("
            SELECT sl.*, 
                   COUNT(sli.id) as item_count,
                   SUM(CASE WHEN sli.purchased = 1 THEN 1 ELSE 0 END) as purchased_count
            FROM shopping_lists sl
            LEFT JOIN shopping_list_items sli ON sl.id = sli.shopping_list_id
            WHERE sl.user_id = ?
            GROUP BY sl.id
            ORDER BY sl.created_at DESC
        ");
        $stmt->execute([$user_id]);
        $lists = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $lists]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Get items for a specific list
function getListItems() {
    $user_id = requireAuth();
    
    $list_id = $_GET['list_id'] ?? 0;
    if (!$list_id) {
        echo json_encode(['success' => false, 'message' => 'List ID required']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    try {
        // Verify list belongs to user
        $stmt = $db->prepare("SELECT id FROM shopping_lists WHERE id = ? AND user_id = ?");
        $stmt->execute([$list_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'List not found']);
            return;
        }
        
        $stmt = $db->prepare("
            SELECT sli.*, i.name as ingredient_name, i.category
            FROM shopping_list_items sli
            JOIN ingredients i ON sli.ingredient_id = i.id
            WHERE sli.shopping_list_id = ?
            ORDER BY i.category, i.name
        ");
        $stmt->execute([$list_id]);
        $items = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        echo json_encode(['success' => true, 'data' => $items]);
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Update item (toggle purchased, update quantity, etc.)
function updateItem() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $item_id = $data['item_id'] ?? 0;
    $purchased = isset($data['purchased']) ? ($data['purchased'] ? 1 : 0) : null;
    $quantity = $data['quantity'] ?? null;
    $unit = $data['unit'] ?? null;
    
    if (!$item_id) {
        echo json_encode(['success' => false, 'message' => 'Item ID required']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    try {
        // Verify item belongs to user's list
        $stmt = $db->prepare("
            SELECT sli.id FROM shopping_list_items sli
            JOIN shopping_lists sl ON sli.shopping_list_id = sl.id
            WHERE sli.id = ? AND sl.user_id = ?
        ");
        $stmt->execute([$item_id, $user_id]);
        if (!$stmt->fetch()) {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
            return;
        }
        
        $updates = [];
        $params = [];
        
        if ($purchased !== null) {
            $updates[] = "purchased = ?";
            $params[] = $purchased;
        }
        if ($quantity !== null) {
            $updates[] = "quantity = ?";
            $params[] = floatval($quantity);
        }
        if ($unit !== null) {
            $updates[] = "unit = ?";
            $params[] = $unit;
        }
        
        if (empty($updates)) {
            echo json_encode(['success' => false, 'message' => 'No updates provided']);
            return;
        }
        
        $params[] = $item_id;
        $sql = "UPDATE shopping_list_items SET " . implode(", ", $updates) . " WHERE id = ?";
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        
        echo json_encode(['success' => true, 'message' => 'Item updated successfully']);
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Delete item from list
function deleteItem() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $item_id = $data['item_id'] ?? 0;
    
    if (!$item_id) {
        echo json_encode(['success' => false, 'message' => 'Item ID required']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    try {
        // Verify item belongs to user's list
        $stmt = $db->prepare("
            DELETE sli FROM shopping_list_items sli
            JOIN shopping_lists sl ON sli.shopping_list_id = sl.id
            WHERE sli.id = ? AND sl.user_id = ?
        ");
        $stmt->execute([$item_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'Item deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'Item not found']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}

// Delete entire list
function deleteList() {
    $user_id = requireAuth();
    
    $data = json_decode(file_get_contents('php://input'), true);
    $list_id = $data['list_id'] ?? 0;
    
    if (!$list_id) {
        echo json_encode(['success' => false, 'message' => 'List ID required']);
        return;
    }
    
    $db = Database::getInstance()->getConnection();
    
    try {
        // Delete items first (foreign key will handle this with CASCADE, but let's be explicit)
        $stmt = $db->prepare("DELETE FROM shopping_list_items WHERE shopping_list_id = ?");
        $stmt->execute([$list_id]);
        
        // Delete list
        $stmt = $db->prepare("DELETE FROM shopping_lists WHERE id = ? AND user_id = ?");
        $stmt->execute([$list_id, $user_id]);
        
        if ($stmt->rowCount() > 0) {
            echo json_encode(['success' => true, 'message' => 'List deleted successfully']);
        } else {
            echo json_encode(['success' => false, 'message' => 'List not found']);
        }
        
    } catch (PDOException $e) {
        echo json_encode(['success' => false, 'message' => 'Database error: ' . $e->getMessage()]);
    }
}
?>