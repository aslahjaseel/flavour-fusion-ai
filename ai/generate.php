<?php
require_once 'config.php';

header('Content-Type: application/json');
header('Access-Control-Allow-Origin: *');
header('Access-Control-Allow-Methods: POST');
header('Access-Control-Allow-Headers: Content-Type');

// Get and validate input
$ingredients = isset($_POST['ingredients']) ? trim($_POST['ingredients']) : '';

if (empty($ingredients)) {
    echo json_encode(['error' => 'No ingredients provided']);
    exit;
}

// Enhanced prompt for better structured output
$prompt = "You are a professional chef AI. Create a detailed cooking recipe using these ingredients: $ingredients.

Please provide the recipe in this exact format:

RECIPE_NAME: [Creative name for the dish]
COOKING_TIME: [Total time in minutes]
DIFFICULTY: [Easy/Medium/Hard]

INGREDIENTS:
[List each ingredient with quantity on a new line starting with - ]

INSTRUCTIONS:
[Number each step on a new line starting with 1., 2., etc.]

NUTRITION:
Calories: [number] kcal

Make it practical, delicious, and easy to follow.";

$data = [
    "model" => GROQ_MODEL,
    "messages" => [
        [
            "role" => "user",
            "content" => $prompt
        ]
    ],
    "temperature" => 0.7,
    "max_tokens" => 1024
];

// Initialize cURL
$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => GROQ_API_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode($data),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Authorization: Bearer " . GROQ_API_KEY
    ],
    CURLOPT_TIMEOUT => 30,
    CURLOPT_SSL_VERIFYPEER => true
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$curlError = curl_error($ch);

curl_close($ch);

// Check for cURL errors
if ($curlError) {
    echo json_encode(['error' => 'API connection failed: ' . $curlError]);
    exit;
}

// Check HTTP status code
if ($httpCode !== 200) {
    echo json_encode(['error' => 'API returned error code: ' . $httpCode]);
    exit;
}

// Decode response
$result = json_decode($response, true);

if (json_last_error() !== JSON_ERROR_NONE) {
    echo json_encode(['error' => 'Invalid API response format']);
    exit;
}

if (isset($result['error'])) {
    $errorMsg = $result['error']['message'] ?? 'Unknown API error';
    echo json_encode(['error' => 'API error: ' . $errorMsg]);
    exit;
}

// Extract recipe text
$recipe_text = $result['choices'][0]['message']['content'] ?? '';

if (empty($recipe_text)) {
    echo json_encode(['error' => 'No recipe generated']);
    exit;
}

// Parse recipe to extract components
$recipe_name = '';
$cooking_time = '';
$calories = '';

// Extract recipe name
if (preg_match('/RECIPE_NAME:\s*(.+)/i', $recipe_text, $matches)) {
    $recipe_name = trim($matches[1]);
}

// Extract cooking time
if (preg_match('/COOKING_TIME:\s*(.+)/i', $recipe_text, $matches)) {
    $cooking_time = trim($matches[1]);
}

// Extract calories
if (preg_match('/Calories:\s*(\d+)/i', $recipe_text, $matches)) {
    $calories = $matches[1] . ' kcal';
}

// Return formatted recipe
echo json_encode([
    'success' => true,
    'recipe' => $recipe_text,
    'recipe_name' => $recipe_name,
    'cooking_time' => $cooking_time,
    'calories' => $calories
]);
?>