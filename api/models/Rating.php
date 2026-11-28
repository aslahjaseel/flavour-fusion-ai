<?php
class Rating {
    private $db;
    
    public function __construct() {
        $database = Database::getInstance();
        $this->db = $database->getConnection();
    }
    
    // Submit or update a rating
    public function submitRating($recipe_id, $user_id, $rating, $review = null) {
        try {
            // Check if rating exists
            $stmt = $this->db->prepare("SELECT id FROM ratings WHERE user_id = ? AND recipe_id = ?");
            $stmt->execute([$user_id, $recipe_id]);
            $existing = $stmt->fetch();
            
            if ($existing) {
                // Update existing rating
                $stmt = $this->db->prepare("
                    UPDATE ratings 
                    SET rating = ?, review = ?, updated_at = NOW() 
                    WHERE id = ?
                ");
                $stmt->execute([$rating, $review, $existing['id']]);
                return $existing['id'];
            } else {
                // Insert new rating
                $stmt = $this->db->prepare("
                    INSERT INTO ratings (user_id, recipe_id, rating, review, created_at, updated_at) 
                    VALUES (?, ?, ?, ?, NOW(), NOW())
                ");
                $stmt->execute([$user_id, $recipe_id, $rating, $review]);
                return $this->db->lastInsertId();
            }
        } catch (PDOException $e) {
            throw new Exception("Database error: " . $e->getMessage());
        }
    }
    
    // Get rating by ID
    public function getById($rating_id) {
        $stmt = $this->db->prepare("
            SELECT r.*, u.username, u.avatar_url
            FROM ratings r
            JOIN users u ON r.user_id = u.id
            WHERE r.id = ?
        ");
        $stmt->execute([$rating_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Get ratings for a recipe
    public function getRecipeRatings($recipe_id, $page = 1, $limit = 10) {
        $offset = ($page - 1) * $limit;
        
        // Get ratings
        $stmt = $this->db->prepare("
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
        $stmt = $this->db->prepare("SELECT COUNT(*) as total FROM ratings WHERE recipe_id = ?");
        $stmt->execute([$recipe_id]);
        $total = $stmt->fetch()['total'];
        
        // Get average rating and distribution
        $stats = $this->getRecipeRatingStats($recipe_id);
        
        return [
            'ratings' => $ratings,
            'stats' => $stats,
            'pagination' => [
                'page' => $page,
                'limit' => $limit,
                'total' => $total,
                'pages' => ceil($total / $limit)
            ]
        ];
    }
    
    // Get rating statistics for a recipe
    public function getRecipeRatingStats($recipe_id) {
        $stmt = $this->db->prepare("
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
        
        // Calculate percentages
        if ($stats['total_ratings'] > 0) {
            $stats['five_star_percent'] = round(($stats['five_star'] / $stats['total_ratings']) * 100, 1);
            $stats['four_star_percent'] = round(($stats['four_star'] / $stats['total_ratings']) * 100, 1);
            $stats['three_star_percent'] = round(($stats['three_star'] / $stats['total_ratings']) * 100, 1);
            $stats['two_star_percent'] = round(($stats['two_star'] / $stats['total_ratings']) * 100, 1);
            $stats['one_star_percent'] = round(($stats['one_star'] / $stats['total_ratings']) * 100, 1);
        }
        
        return $stats;
    }
    
    // Get user's rating for a recipe
    public function getUserRating($recipe_id, $user_id) {
        $stmt = $this->db->prepare("
            SELECT * FROM ratings 
            WHERE user_id = ? AND recipe_id = ?
        ");
        $stmt->execute([$user_id, $recipe_id]);
        return $stmt->fetch(PDO::FETCH_ASSOC);
    }
    
    // Delete a rating
    public function deleteRating($rating_id, $user_id) {
        try {
            $stmt = $this->db->prepare("DELETE FROM ratings WHERE id = ? AND user_id = ?");
            $stmt->execute([$rating_id, $user_id]);
            return $stmt->rowCount() > 0;
        } catch (PDOException $e) {
            throw new Exception("Database error: " . $e->getMessage());
        }
    }
    
    // Get recent ratings
    public function getRecentRatings($limit = 10) {
        $stmt = $this->db->prepare("
            SELECT r.*, rec.title as recipe_title, u.username, u.avatar_url
            FROM ratings r
            JOIN recipes rec ON r.recipe_id = rec.id
            JOIN users u ON r.user_id = u.id
            WHERE rec.is_public = 1
            ORDER BY r.created_at DESC
            LIMIT ?
        ");
        $stmt->execute([$limit]);
        return $stmt->fetchAll(PDO::FETCH_ASSOC);
    }
}
?>