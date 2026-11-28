<?php
require_once 'includes/functions.php';

$db = getDBConnection();

// Password you want to use
$password = 'admin123';
$hash = password_hash($password, PASSWORD_DEFAULT);

echo "<h2>Admin User Setup</h2>";
echo "Password hash for 'admin123': <strong>" . $hash . "</strong><br><br>";

try {
    // First, delete any existing admin user (optional)
    // $db->exec("DELETE FROM users WHERE username = 'admin'");
    
    // Check if admin exists
    $stmt = $db->prepare("SELECT id, username, password_hash FROM users WHERE username = 'admin'");
    $stmt->execute();
    $existing = $stmt->fetch();
    
    if ($existing) {
        echo "Found existing admin user (ID: {$existing['id']})<br>";
        echo "Current hash: {$existing['password_hash']}<br>";
        
        // Update password
        $stmt = $db->prepare("UPDATE users SET password_hash = ? WHERE id = ?");
        $stmt->execute([$hash, $existing['id']]);
        
        echo "✅ Password updated for existing admin user!<br>";
    } else {
        // Create new admin
        $stmt = $db->prepare("
            INSERT INTO users (username, email, password_hash, full_name, created_at, updated_at) 
            VALUES (?, ?, ?, ?, NOW(), NOW())
        ");
        
        $result = $stmt->execute([
            'admin',
            'admin@flavorfusion.com',
            $hash,
            'Administrator'
        ]);
        
        if ($result) {
            $user_id = $db->lastInsertId();
            echo "✅ New admin user created with ID: " . $user_id . "<br>";
        } else {
            echo "❌ Failed to create admin user<br>";
        }
    }
    
    // Verify the password works
    echo "<h3>Verification:</h3>";
    $stmt = $db->prepare("SELECT id, username, password_hash FROM users WHERE username = 'admin'");
    $stmt->execute();
    $admin = $stmt->fetch();
    
    if ($admin) {
        if (password_verify($password, $admin['password_hash'])) {
            echo "✅ Password verification SUCCESSFUL!<br>";
            echo "You can now login with:<br>";
            echo "- Username: admin<br>";
            echo "- Password: admin123<br>";
        } else {
            echo "❌ Password verification FAILED!<br>";
            echo "Stored hash: " . $admin['password_hash'] . "<br>";
            echo "Generated hash for 'admin123': " . $hash . "<br>";
        }
    }
    
    // Show all users
    echo "<h3>All Users:</h3>";
    $users = $db->query("SELECT id, username, email, created_at FROM users ORDER BY id")->fetchAll();
    echo "<table border='1' cellpadding='8'>";
    echo "<tr><th>ID</th><th>Username</th><th>Email</th><th>Created</th></tr>";
    foreach ($users as $user) {
        echo "<tr>";
        echo "<td>{$user['id']}</td>";
        echo "<td>{$user['username']}</td>";
        echo "<td>{$user['email']}</td>";
        echo "<td>{$user['created_at']}</td>";
        echo "</tr>";
    }
    echo "</table>";
    
} catch (PDOException $e) {
    echo "Error: " . $e->getMessage();
}
?>