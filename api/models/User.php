<?php
require_once __DIR__ . '/../config/database.php';

class User {
    private $db;
    private $table = 'users';
    
    public $id;
    public $username;
    public $email;
    public $password_hash;
    public $full_name;
    public $avatar_url;
    public $dietary_preferences;
    public $allergies;
    
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }
    
    // Create new user
    public function create($data) {
        // Check if username or email already exists
        if ($this->usernameExists($data['username'])) {
            throw new Exception("Username already exists");
        }
        
        if ($this->emailExists($data['email'])) {
            throw new Exception("Email already exists");
        }
        
        // Hash password
        $data['password_hash'] = password_hash($data['password'], PASSWORD_DEFAULT);
        unset($data['password']);
        
        // Set default values
        $data['created_at'] = date('Y-m-d H:i:s');
        $data['updated_at'] = date('Y-m-d H:i:s');
        
        // Insert user
        $user_id = $this->db->insert($this->table, $data);
        
        return [
            'id' => $user_id,
            'username' => $data['username'],
            'email' => $data['email']
        ];
    }
    
    // Login user
    public function login($username, $password) {
        $user = $this->db->fetchOne(
            "SELECT * FROM users WHERE username = ? OR email = ?",
            [$username, $username]
        );
        
        if (!$user) {
            throw new Exception("User not found");
        }
        
        if (!password_verify($password, $user['password_hash'])) {
            throw new Exception("Invalid password");
        }
        
        // Update last login
        $this->db->executeQuery(
            "UPDATE users SET updated_at = NOW() WHERE id = ?",
            [$user['id']]
        );
        
        // Remove sensitive data
        unset($user['password_hash']);
        
        return $user;
    }
    
    // Get user by ID
    public function getById($id) {
        $user = $this->db->fetchOne(
            "SELECT id, username, email, full_name, avatar_url, dietary_preferences, allergies, created_at 
             FROM users WHERE id = ?",
            [$id]
        );
        
        if (!$user) {
            throw new Exception("User not found");
        }
        
        return $user;
    }
    
    // Update user profile
    public function updateProfile($id, $data) {
        $allowedFields = ['full_name', 'avatar_url', 'dietary_preferences', 'allergies'];
        $updateData = [];
        
        foreach ($data as $key => $value) {
            if (in_array($key, $allowedFields)) {
                $updateData[$key] = $value;
            }
        }
        
        if (!empty($updateData)) {
            $updateData['updated_at'] = date('Y-m-d H:i:s');
            $this->db->update($this->table, $updateData, "id = ?", [$id]);
        }
        
        return $this->getById($id);
    }
    
    // Check if username exists
    private function usernameExists($username) {
        $result = $this->db->fetchOne(
            "SELECT id FROM users WHERE username = ?",
            [$username]
        );
        return !empty($result);
    }
    
    // Check if email exists
    private function emailExists($email) {
        $result = $this->db->fetchOne(
            "SELECT id FROM users WHERE email = ?",
            [$email]
        );
        return !empty($result);
    }
    
    // Change password
    public function changePassword($id, $currentPassword, $newPassword) {
        $user = $this->db->fetchOne(
            "SELECT password_hash FROM users WHERE id = ?",
            [$id]
        );
        
        if (!password_verify($currentPassword, $user['password_hash'])) {
            throw new Exception("Current password is incorrect");
        }
        
        $newHash = password_hash($newPassword, PASSWORD_DEFAULT);
        $this->db->executeQuery(
            "UPDATE users SET password_hash = ?, updated_at = NOW() WHERE id = ?",
            [$newHash, $id]
        );
        
        return true;
    }
}
?>