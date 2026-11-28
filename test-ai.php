<?php
echo "<h2>AI Feature Path Test</h2>";

$paths = [
    'Current directory' => __DIR__,
    'AI generate.php' => file_exists(__DIR__ . '/ai/generate.php') ? '✅ Found' : '❌ Not found',
    'AI config.php' => file_exists(__DIR__ . '/ai/config.php') ? '✅ Found' : '❌ Not found',
    'AI js/script.js' => file_exists(__DIR__ . '/ai/js/script.js') ? '✅ Found' : '❌ Not found',
    'AI css/style.css' => file_exists(__DIR__ . '/ai/css/style.css') ? '✅ Found' : '❌ Not found',
    'API save-ai-recipe.php' => file_exists(__DIR__ . '/api/ai/save-ai-recipe.php') ? '✅ Found' : '❌ Not found',
];

echo "<ul>";
foreach ($paths as $label => $result) {
    echo "<li><strong>$label:</strong> $result</li>";
}
echo "</ul>";

echo "<h3>Test API endpoints:</h3>";
echo "<p><a href='/asdfgh/ai/generate.php' target='_blank'>Test generate.php</a></p>";
echo "<p><a href='/asdfgh/ai/get_featured.php' target='_blank'>Test get_featured.php</a></p>";
echo "<p><a href='/asdfgh/api/ai/save-ai-recipe.php' target='_blank'>Test save-ai-recipe.php</a></p>";

echo "<h3>Open Browser Console (F12) and look for errors</h3>";
?>