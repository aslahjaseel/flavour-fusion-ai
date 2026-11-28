<?php
require_once 'config.php';

echo "<h2>Testing Groq API Connection</h2>";

$ch = curl_init();

curl_setopt_array($ch, [
    CURLOPT_URL => GROQ_API_URL,
    CURLOPT_RETURNTRANSFER => true,
    CURLOPT_POST => true,
    CURLOPT_POSTFIELDS => json_encode([
        "model" => GROQ_MODEL,
        "messages" => [
            ["role" => "user", "content" => "Say 'API is working' if you can read this"]
        ],
        "max_tokens" => 50
    ]),
    CURLOPT_HTTPHEADER => [
        "Content-Type: application/json",
        "Authorization: Bearer " . GROQ_API_KEY
    ]
]);

$response = curl_exec($ch);
$httpCode = curl_getinfo($ch, CURLINFO_HTTP_CODE);
$error = curl_error($ch);

curl_close($ch);

echo "<h3>HTTP Code: $httpCode</h3>";

if ($error) {
    echo "<h3 style='color:red'>cURL Error: $error</h3>";
}

echo "<h3>Response:</h3>";
echo "<pre>" . htmlspecialchars($response) . "</pre>";

if ($httpCode === 200) {
    $data = json_decode($response, true);
    if ($data && isset($data['choices'][0]['message']['content'])) {
        echo "<h3 style='color:green'>✅ API is working! Response: " . $data['choices'][0]['message']['content'] . "</h3>";
    }
} else {
    echo "<h3 style='color:red'>❌ API test failed. Check your API key.</h3>";
}
?>