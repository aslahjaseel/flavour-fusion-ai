<?php
echo "<h1>Simple Test</h1>";

// Test 1: Basic PHP
echo "<p>Step 1: Basic PHP working ✅</p>";

// Test 2: Include database
echo "<p>Step 2: Including database... ";
require_once 'api/config/database.php';
echo "✅</p>";

// Test 3: Connect to database
echo "<p>Step 3: Connecting to database... ";
$db = Database::getInstance();
$conn = $db->getConnection();
echo "✅</p>";

// Test 4: Simple query
echo "<p>Step 4: Running query... ";
$stmt = $conn->query("SELECT COUNT(*) as count FROM users");
$result = $stmt->fetch();
echo "Found " . $result['count'] . " users ✅</p>";

// Test 5: Include Recipe model
echo "<p>Step 5: Including Recipe model... ";
require_once 'api/models/Recipe.php';
echo "✅</p>";

// Test 6: Create Recipe object
echo "<p>Step 6: Creating Recipe object... ";
$recipe = new Recipe();
echo "✅</p>";

// Test 7: Try to get a recipe
echo "<p>Step 7: Getting recipe 1... ";
try {
    $recipeData = $recipe->getById(1);
    echo "Found: " . $recipeData['title'] . " ✅</p>";
} catch (Exception $e) {
    echo "Error: " . $e->getMessage() . "</p>";
}

echo "<h2>All tests complete!</h2>";
?>