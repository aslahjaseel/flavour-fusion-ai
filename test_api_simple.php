<?php
// Simple test to check if the API is reachable
echo "<h2>API Test</h2>";

// Test 1: Check if files exist
echo "<h3>File Check:</h3>";
$files = [
    '/api/controllers/recipes.php',
    '/api/models/Recipe.php',
    '/api/config/database.php'
];

foreach ($files as $file) {
    $fullPath = __DIR__ . $file;
    if (file_exists($fullPath)) {
        echo "✅ $file exists<br>";
    } else {
        echo "❌ $file MISSING!<br>";
    }
}

// Test 2: Test database connection
echo "<h3>Database Test:</h3>";
try {
    require_once __DIR__ . '/api/config/database.php';
    $db = Database::getInstance();
    $conn = $db->getConnection();
    echo "✅ Database connected<br>";
    
    // Check users table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM users");
    $result = $stmt->fetch();
    echo "Users in database: " . $result['count'] . "<br>";
    
    // Check saved_recipes table
    $stmt = $conn->query("SELECT COUNT(*) as count FROM saved_recipes");
    $result = $stmt->fetch();
    echo "Saved recipes in database: " . $result['count'] . "<br>";
    
} catch (Exception $e) {
    echo "❌ Database error: " . $e->getMessage() . "<br>";
}

// Test 3: Test Recipe model
echo "<h3>Recipe Model Test:</h3>";
try {
    require_once __DIR__ . '/api/models/Recipe.php';
    $recipe = new Recipe();
    echo "✅ Recipe model loaded<br>";
    
    // Try to get a recipe
    try {
        $result = $recipe->getById(1);
        echo "✅ Recipe found: " . $result['title'] . "<br>";
    } catch (Exception $e) {
        echo "ℹ️ Recipe 1 not found: " . $e->getMessage() . "<br>";
    }
    
} catch (Exception $e) {
    echo "❌ Recipe model error: " . $e->getMessage() . "<br>";
}

// Test 4: Direct API call simulation
echo "<h3>API Simulation Test:</h3>";
try {
    $ch = curl_init('http://localhost/recipe-app/api/controllers/recipes.php?action=save');
    curl_setopt($ch, CURLOPT_RETURNTRANSFER, true);
    curl_setopt($ch, CURLOPT_POST, true);
    curl_setopt($ch, CURLOPT_POSTFIELDS, json_encode(['recipe_id' => 1]));
    curl_setopt($ch, CURLOPT_HTTPHEADER, ['Content-Type: application/json']);
    curl_setopt($ch, CURLOPT_COOKIE, 'PHPSESSID=' . session_id());
    
    $response = curl_exec($ch);
    $httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
    
    echo "HTTP Code: $httpCode<br>";
    echo "Response: " . htmlspecialchars($response) . "<br>";
    
    if ($response) {
        $data = json_decode($response, true);
        if ($data) {
            echo "JSON parsed successfully<br>";
            echo "Success: " . ($data['success'] ? 'Yes' : 'No') . "<br>";
            echo "Message: " . ($data['message'] ?? 'N/A') . "<br>";
        }
    }
    
} catch (Exception $e) {
    echo "❌ API test error: " . $e->getMessage() . "<br>";
}

// Test 5: PHP error log location
echo "<h3>PHP Error Log:</h3>";
$logPath = ini_get('error_log');
if ($logPath) {
    echo "Error log: $logPath<br>";
    if (file_exists($logPath)) {
        echo "Log exists, size: " . filesize($logPath) . " bytes<br>";
    } else {
        echo "Log file doesn't exist yet<br>";
    }
} else {
    echo "No error log configured<br>";
}
?>