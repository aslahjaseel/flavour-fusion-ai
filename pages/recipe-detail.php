<?php
session_start();
require_once __DIR__ . '/../includes/functions.php';
requireLogin();

// Check if recipe ID is provided
if (!isset($_GET['id']) || !is_numeric($_GET['id'])) {
    header('Location: recipe-search.php');
    exit();
}

$recipe_id = intval($_GET['id']);
$db = getDBConnection();

// Fetch recipe details
$stmt = $db->prepare("
    SELECT r.*, 
           c.name as category_name,
           u.username as author_name,
           u.avatar_url as author_avatar
    FROM recipes r
    LEFT JOIN categories c ON r.category_id = c.id
    LEFT JOIN users u ON r.author_id = u.id
    WHERE r.id = ? AND (r.is_public = 1 OR r.author_id = ?)
");
$stmt->execute([$recipe_id, $_SESSION['user_id']]);
$recipe = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if recipe exists and user has access
if (!$recipe) {
    header('Location: recipe-search.php');
    exit();
}

// Fetch recipe ingredients
$stmt = $db->prepare("
    SELECT ri.*, i.id as ingredient_id, i.name as ingredient_name, i.category as ingredient_category
    FROM recipe_ingredients ri
    JOIN ingredients i ON ri.ingredient_id = i.id
    WHERE ri.recipe_id = ?
    ORDER BY ri.display_order
");
$stmt->execute([$recipe_id]);
$ingredients = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Fetch nutrition info
$stmt = $db->prepare("SELECT * FROM nutrition_info WHERE recipe_id = ?");
$stmt->execute([$recipe_id]);
$nutrition = $stmt->fetch(PDO::FETCH_ASSOC);

// Check if recipe is saved by current user
$stmt = $db->prepare("SELECT id FROM saved_recipes WHERE user_id = ? AND recipe_id = ?");
$stmt->execute([$_SESSION['user_id'], $recipe_id]);
$is_saved = $stmt->fetch() ? true : false;

// Get average rating
$stmt = $db->prepare("SELECT AVG(rating) as avg_rating, COUNT(*) as review_count FROM ratings WHERE recipe_id = ?");
$stmt->execute([$recipe_id]);
$rating_info = $stmt->fetch(PDO::FETCH_ASSOC);
$avg_rating = $rating_info['avg_rating'] ?? 0;
$review_count = $rating_info['review_count'] ?? 0;

// Get user's rating if exists
$stmt = $db->prepare("SELECT rating, review FROM ratings WHERE user_id = ? AND recipe_id = ?");
$stmt->execute([$_SESSION['user_id'], $recipe_id]);
$user_rating = $stmt->fetch(PDO::FETCH_ASSOC);

// Increment view count
$stmt = $db->prepare("UPDATE recipes SET views = views + 1 WHERE id = ?");
$stmt->execute([$recipe_id]);

// Get user's shopping lists for dropdown
$stmt = $db->prepare("SELECT id, list_name FROM shopping_lists WHERE user_id = ? ORDER BY created_at DESC");
$stmt->execute([$_SESSION['user_id']]);
$shopping_lists = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get like count
$stmt = $db->prepare("SELECT COUNT(*) as count FROM recipe_likes WHERE recipe_id = ?");
$stmt->execute([$recipe_id]);
$like_count = $stmt->fetch()['count'];

// Check if user liked
$stmt = $db->prepare("SELECT id FROM recipe_likes WHERE user_id = ? AND recipe_id = ?");
$stmt->execute([$_SESSION['user_id'], $recipe_id]);
$user_liked = $stmt->fetch() ? true : false;
?>

<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title><?php echo htmlspecialchars($recipe['title']); ?> - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <link rel="stylesheet" href="/asdfgh/assets/css/dark-mode.css">
    <script src="/asdfgh/assets/js/dark-mode.js"></script>
    
    <style>
        * { margin: 0; padding: 0; box-sizing: border-box; font-family: 'Poppins', sans-serif; }
        body { background: #f8f9fa; }
        .recipe-detail-page { padding: 100px 0 2rem; min-height: 100vh; }
        .container { max-width: 1200px; margin: 0 auto; padding: 0 2rem; }
        
        .recipe-header {
            background: linear-gradient(135deg, <?php echo getAvatarColor($recipe['id']); ?> 0%, <?php echo darkenColor(getAvatarColor($recipe['id']), 20); ?> 100%);
            color: white; padding: 4rem 2rem; border-radius: 20px; margin-bottom: 3rem; position: relative; overflow: hidden;
        }
        .recipe-header::before { content: ''; position: absolute; top: 0; left: 0; right: 0; bottom: 0; background: rgba(0,0,0,0.1); }
        .recipe-header-content { position: relative; z-index: 2; max-width: 800px; margin: 0 auto; }
        .recipe-title { font-size: 3rem; margin-bottom: 1rem; color: white; }
        .recipe-description { font-size: 1.2rem; margin-bottom: 2rem; opacity: 0.9; }
        .recipe-meta-bar { display: flex; flex-wrap: wrap; gap: 2rem; margin-bottom: 2rem; background: rgba(255,255,255,0.1); padding: 1.5rem; border-radius: 12px; backdrop-filter: blur(10px); }
        .meta-item { display: flex; align-items: center; gap: 0.8rem; color: white; }
        .recipe-actions-header { display: flex; gap: 1rem; flex-wrap: wrap; }
        
        .recipe-layout { display: grid; grid-template-columns: 1fr 350px; gap: 3rem; margin-bottom: 3rem; }
        @media (max-width: 1024px) { .recipe-layout { grid-template-columns: 1fr; } }
        
        .ingredients-card, .instructions-card, .nutrition-card, .rating-card, .reviews-section, .comments-section {
            background: white; border-radius: 20px; padding: 2rem; box-shadow: 0 20px 40px rgba(0,0,0,0.1); margin-bottom: 2rem;
        }
        .section-title { font-size: 1.8rem; margin-bottom: 1.5rem; color: #333; display: flex; align-items: center; gap: 0.8rem; }
        .section-title i { color: #667eea; }
        
        .ingredients-list { list-style: none; }
        .ingredient-item { display: flex; align-items: center; padding: 1rem; border-bottom: 1px solid #e2e8f0; }
        .ingredient-item:hover { background: #f8f9fa; border-radius: 8px; }
        .ingredient-checkbox { margin-right: 1rem; width: 18px; height: 18px; cursor: pointer; }
        .ingredient-quantity { font-weight: 600; min-width: 100px; color: #667eea; }
        .ingredient-name { flex: 1; color: #333; }
        .ingredients-actions { display: flex; gap: 1rem; margin-top: 1.5rem; padding-top: 1rem; border-top: 2px solid #e2e8f0; flex-wrap: wrap; }
        
        .instructions-list { counter-reset: instruction-counter; list-style: none; }
        .instruction-item { counter-increment: instruction-counter; margin-bottom: 2rem; padding-left: 3.5rem; position: relative; }
        .instruction-item::before { content: counter(instruction-counter); position: absolute; left: 0; top: 0; width: 2.5rem; height: 2.5rem; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; border-radius: 50%; display: flex; align-items: center; justify-content: center; font-weight: 600; font-size: 1.1rem; }
        .instruction-text { font-size: 1.1rem; line-height: 1.7; color: #444; }
        
        .nutrition-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 1rem; margin-top: 1.5rem; }
        .nutrition-item { text-align: center; padding: 1rem; background: #f8f9fa; border-radius: 12px; }
        .nutrition-value { font-size: 1.5rem; font-weight: 700; color: #667eea; }
        .nutrition-label { font-size: 0.9rem; color: #666; text-transform: uppercase; }
        
        .rating-overview { display: flex; align-items: center; gap: 1.5rem; margin-bottom: 2rem; }
        .rating-number { font-size: 3rem; font-weight: 700; color: #333; }
        .rating-stars { color: #ffd166; font-size: 1.5rem; }
        
        .star-rating { display: flex; flex-direction: row-reverse; justify-content: flex-end; gap: 0.3rem; margin-bottom: 1rem; }
        .star-rating input { display: none; }
        .star-rating label { cursor: pointer; font-size: 1.8rem; color: #ddd; }
        .star-rating input:checked ~ label, .star-rating label:hover, .star-rating label:hover ~ label { color: #ffd166; }
        
        .review-textarea { width: 100%; min-height: 100px; padding: 1rem; border: 2px solid #e2e8f0; border-radius: 12px; resize: vertical; margin-bottom: 1rem; }
        .review-textarea:focus { outline: none; border-color: #667eea; }
        
        /* Modal Styles */
        .shopping-list-modal { display: none; position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(0,0,0,0.5); z-index: 10000; align-items: center; justify-content: center; }
        .shopping-list-modal.active { display: flex; }
        .shopping-list-modal-content { background: white; padding: 2rem; border-radius: 20px; max-width: 400px; width: 90%; }
        .modal-actions { display: flex; gap: 1rem; justify-content: flex-end; margin-top: 1rem; }
        
        .author-info { display: flex; align-items: center; gap: 1rem; background: white; padding: 1.5rem; border-radius: 15px; margin-top: 2rem; }
        .author-avatar { width: 60px; height: 60px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-size: 1.5rem; font-weight: 600; }
        
        .print-section { text-align: center; margin-top: 3rem; padding-top: 3rem; border-top: 1px solid #e2e8f0; }
        .loading-overlay { position: fixed; top: 0; left: 0; width: 100%; height: 100%; background: rgba(255,255,255,0.95); display: flex; align-items: center; justify-content: center; z-index: 9999; opacity: 0; visibility: hidden; transition: opacity 0.3s ease; }
        .loading-overlay.active { opacity: 1; visibility: visible; }
        
        .btn { padding: 0.8rem 1.5rem; border: none; border-radius: 25px; font-weight: 600; cursor: pointer; transition: all 0.3s ease; display: inline-flex; align-items: center; gap: 0.5rem; }
        .btn-primary { background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); color: white; }
        .btn-secondary { background: #f8f9fa; color: #333; border: 1px solid #dee2e6; }
        .btn-accent { background: linear-gradient(135deg, #43e97b 0%, #38f9d7 100%); color: white; }
        .btn-sm { padding: 0.5rem 1rem; font-size: 0.9rem; }
        .btn-lg { padding: 1rem 2rem; font-size: 1.1rem; }
        .btn:hover { transform: translateY(-2px); box-shadow: 0 5px 15px rgba(0,0,0,0.1); }
        
        /* Like Button */
        .like-btn {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            background: none;
            border: none;
            cursor: pointer;
            font-size: 1.1rem;
            padding: 0.5rem 1rem;
            border-radius: 25px;
            transition: all 0.3s ease;
        }
        .like-btn:hover { background: #f8f9fa; }
        .like-btn.liked { color: #ef476f; }
        .like-btn.liked i { color: #ef476f; }
        .like-btn .fas { display: none; }
        .like-btn.liked .fas { display: inline; }
        .like-btn.liked .far { display: none; }
        
        /* Comments */
        .comment-item { padding: 1rem; border-bottom: 1px solid #e2e8f0; }
        .comment-header { display: flex; align-items: center; gap: 0.8rem; margin-bottom: 0.5rem; }
        .comment-avatar { width: 35px; height: 35px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; }
        .comment-time { font-size: 0.7rem; color: #999; margin-left: auto; }
        .comment-text { margin-left: 3rem; line-height: 1.5; }
        .reply-form { margin-left: 3rem; margin-top: 0.5rem; display: none; }
        .replies { margin-left: 3rem; margin-top: 0.5rem; }
        .comment-actions { margin-left: 3rem; margin-top: 0.5rem; }
        .comment-actions button { background: none; border: none; cursor: pointer; color: #666; font-size: 0.8rem; margin-right: 0.5rem; }
        
        .review-card { border-bottom: 1px solid #e2e8f0; padding-bottom: 1.5rem; margin-bottom: 1.5rem; }
        .reviewer-info { display: flex; align-items: center; gap: 1rem; }
        .reviewer-avatar { width: 50px; height: 50px; background: linear-gradient(135deg, #667eea 0%, #764ba2 100%); border-radius: 50%; display: flex; align-items: center; justify-content: center; color: white; font-weight: 600; font-size: 1.2rem; }
        .review-stars { display: inline-flex; gap: 0.2rem; margin-right: 0.5rem; }
        .review-date { font-size: 0.8rem; color: #999; }
        .review-content { margin-top: 0.5rem; padding-left: 3.5rem; }
        
        .share-dropdown { position: relative; }
        .share-options { position: absolute; bottom: 100%; left: 0; background: white; border-radius: 12px; box-shadow: 0 5px 20px rgba(0,0,0,0.1); padding: 0.5rem; display: none; min-width: 150px; z-index: 100; }
        .share-options button { display: block; width: 100%; padding: 0.5rem; text-align: left; background: none; border: none; cursor: pointer; border-radius: 8px; }
        .share-options button:hover { background: #f8f9fa; }
        
        @media (max-width: 768px) {
            .container { padding: 0 1rem; }
            .recipe-title { font-size: 2.2rem; }
            .comment-text, .review-content { padding-left: 1rem; }
        }
        
        body.dark-mode .ingredients-card,
        body.dark-mode .instructions-card,
        body.dark-mode .nutrition-card,
        body.dark-mode .rating-card,
        body.dark-mode .reviews-section,
        body.dark-mode .comments-section,
        body.dark-mode .author-info,
        body.dark-mode .shopping-list-modal-content {
            background: #1e293b;
        }
        body.dark-mode .section-title,
        body.dark-mode .rating-number,
        body.dark-mode .instruction-text { color: #f1f5f9; }
        body.dark-mode .ingredient-item { border-bottom-color: #334155; }
        body.dark-mode .comment-item { border-bottom-color: #334155; }
        body.dark-mode .like-btn:hover { background: #334155; }
        body.dark-mode .share-options { background: #1e293b; }
        body.dark-mode .share-options button:hover { background: #334155; }
    </style>
</head>
<body>
    <?php include __DIR__ . '/../includes/navbar.php'; ?>
    
    <div class="recipe-detail-page">
        <div class="container">
            <!-- Recipe Header -->
            <div class="recipe-header">
                <div class="recipe-header-content">
                    <div class="recipe-meta-bar">
                        <div class="meta-item"><i class="fas fa-clock"></i><span><?php echo formatTime($recipe['total_time'] ?? 0); ?></span></div>
                        <div class="meta-item"><i class="fas fa-users"></i><span><?php echo $recipe['servings']; ?> serving<?php echo $recipe['servings'] > 1 ? 's' : ''; ?></span></div>
                        <div class="meta-item"><i class="fas fa-fire"></i><span><?php echo $recipe['difficulty']; ?></span></div>
                        <div class="meta-item"><i class="fas fa-eye"></i><span><?php echo $recipe['views'] + 1; ?> views</span></div>
                        <?php if ($recipe['category_name']): ?>
                        <div class="meta-item"><i class="fas fa-tag"></i><span><?php echo htmlspecialchars($recipe['category_name']); ?></span></div>
                        <?php endif; ?>
                    </div>
                    <h1 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h1>
                    <?php if ($recipe['description']): ?>
                        <p class="recipe-description"><?php echo htmlspecialchars($recipe['description']); ?></p>
                    <?php endif; ?>
                    <div class="recipe-actions-header">
                        <button class="btn btn-primary btn-lg btn-save-recipe <?php echo $is_saved ? 'saved' : ''; ?>" data-recipe-id="<?php echo $recipe_id; ?>">
                            <i class="<?php echo $is_saved ? 'fas' : 'far'; ?> fa-heart"></i> <?php echo $is_saved ? 'Saved' : 'Save Recipe'; ?>
                        </button>
                        <button class="btn btn-secondary btn-lg" onclick="window.print()"><i class="fas fa-print"></i> Print Recipe</button>
                        <button class="btn btn-accent btn-lg share-btn"><i class="fas fa-share-alt"></i> Share</button>
                        <div class="share-options">
                            <button onclick="shareToPlatform('facebook')"><i class="fab fa-facebook" style="color: #1877f2;"></i> Facebook</button>
                            <button onclick="shareToPlatform('whatsapp')"><i class="fab fa-whatsapp" style="color: #25d366;"></i> WhatsApp</button>
                            <button onclick="shareToPlatform('copy')"><i class="fas fa-link"></i> Copy Link</button>
                        </div>
                    </div>
                </div>
            </div>
            
            <!-- Main Recipe Content -->
            <div class="recipe-layout">
                <div class="recipe-main-content">
                    <!-- Ingredients -->
                    <div class="ingredients-card">
                        <h2 class="section-title"><i class="fas fa-carrot"></i> Ingredients <span class="serving-size">(for <?php echo $recipe['servings']; ?> serving<?php echo $recipe['servings'] > 1 ? 's' : ''; ?>)</span></h2>
                        <ul class="ingredients-list">
                            <?php foreach ($ingredients as $ingredient): ?>
                                <li class="ingredient-item">
                                    <input type="checkbox" class="ingredient-checkbox" data-ingredient-id="<?php echo $ingredient['ingredient_id']; ?>" data-quantity="<?php echo $ingredient['quantity']; ?>" data-unit="<?php echo $ingredient['unit']; ?>" id="ingredient-<?php echo $ingredient['id']; ?>">
                                    <label for="ingredient-<?php echo $ingredient['id']; ?>" class="ingredient-quantity"><?php echo $ingredient['quantity']; ?> <?php echo $ingredient['unit']; ?></label>
                                    <span class="ingredient-name"><?php echo htmlspecialchars($ingredient['ingredient_name']); ?></span>
                                    <?php if ($ingredient['ingredient_category']): ?>
                                        <span class="ingredient-category"><?php echo htmlspecialchars($ingredient['ingredient_category']); ?></span>
                                    <?php endif; ?>
                                </li>
                            <?php endforeach; ?>
                        </ul>
                        <div class="ingredients-actions">
                            <button class="btn btn-secondary btn-sm" onclick="checkAllIngredients()"><i class="fas fa-check-square"></i> Check All</button>
                            <button class="btn btn-secondary btn-sm" onclick="uncheckAllIngredients()"><i class="far fa-square"></i> Uncheck All</button>
                            <button class="btn btn-primary btn-sm" onclick="showShoppingListSelector()"><i class="fas fa-shopping-cart"></i> Add Checked to List</button>
                        </div>
                    </div>
                    
                    <!-- Instructions -->
                    <div class="instructions-card">
                        <h2 class="section-title"><i class="fas fa-list-ol"></i> Instructions</h2>
                        <?php if ($recipe['instructions']): ?>
                            <ol class="instructions-list">
                                <?php 
                                $instructions = explode("\n", $recipe['instructions']);
                                foreach ($instructions as $instruction):
                                    if (trim($instruction)): 
                                ?>
                                    <li class="instruction-item"><div class="instruction-text"><?php echo nl2br(htmlspecialchars(trim($instruction))); ?></div></li>
                                <?php endif; endforeach; ?>
                            </ol>
                        <?php else: ?>
                            <p class="no-instructions">No instructions available for this recipe.</p>
                        <?php endif; ?>
                    </div>
                </div>
                
                <div class="recipe-sidebar">
                    <!-- Nutrition Facts -->
                    <?php if ($nutrition): ?>
                        <div class="nutrition-card">
                            <h2 class="section-title"><i class="fas fa-chart-pie"></i> Nutrition Facts</h2>
                            <div class="nutrition-grid">
                                <div class="nutrition-item"><div class="nutrition-value"><?php echo $nutrition['calories'] ?? 'N/A'; ?></div><div class="nutrition-label">Calories</div></div>
                                <div class="nutrition-item"><div class="nutrition-value"><?php echo $nutrition['protein'] ?? 'N/A'; ?>g</div><div class="nutrition-label">Protein</div></div>
                                <div class="nutrition-item"><div class="nutrition-value"><?php echo $nutrition['carbs'] ?? 'N/A'; ?>g</div><div class="nutrition-label">Carbs</div></div>
                                <div class="nutrition-item"><div class="nutrition-value"><?php echo $nutrition['fat'] ?? 'N/A'; ?>g</div><div class="nutrition-label">Fat</div></div>
                            </div>
                        </div>
                    <?php endif; ?>
                    
                    <!-- Rating & Reviews -->
                    <div class="rating-card">
                        <h2 class="section-title"><i class="fas fa-star"></i> Ratings & Reviews</h2>
                        <div class="rating-overview">
                            <div class="rating-average">
                                <div class="rating-number"><?php echo number_format($avg_rating, 1); ?></div>
                                <div class="rating-stars">
                                    <?php for ($i = 1; $i <= 5; $i++): ?>
                                        <?php if ($i <= $avg_rating): ?>
                                            <i class="fas fa-star"></i>
                                        <?php elseif ($i - 0.5 <= $avg_rating): ?>
                                            <i class="fas fa-star-half-alt"></i>
                                        <?php else: ?>
                                            <i class="far fa-star"></i>
                                        <?php endif; ?>
                                    <?php endfor; ?>
                                </div>
                                <div class="rating-count"><?php echo $review_count; ?> review<?php echo $review_count != 1 ? 's' : ''; ?></div>
                            </div>
                        </div>
                        <div class="rating-form">
                            <h3>Rate this recipe</h3>
                            <form id="ratingForm">
                                <div class="star-rating">
                                    <input type="radio" id="star5" name="rating" value="5"><label for="star5">★</label>
                                    <input type="radio" id="star4" name="rating" value="4"><label for="star4">★</label>
                                    <input type="radio" id="star3" name="rating" value="3"><label for="star3">★</label>
                                    <input type="radio" id="star2" name="rating" value="2"><label for="star2">★</label>
                                    <input type="radio" id="star1" name="rating" value="1"><label for="star1">★</label>
                                </div>
                                <textarea name="review" class="review-textarea" placeholder="Share your thoughts..." maxlength="500"></textarea>
                                <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane"></i> Submit Review</button>
                            </form>
                        </div>
                    </div>
                    
                    <!-- Reviews Section -->
                    <div class="reviews-section">
                        <h3><i class="fas fa-comments"></i> Reviews (<?php echo $review_count; ?>)</h3>
                        <?php
                        $stmt = $db->prepare("SELECT r.*, u.username FROM ratings r JOIN users u ON r.user_id = u.id WHERE r.recipe_id = ? ORDER BY r.created_at DESC");
                        $stmt->execute([$recipe_id]);
                        $all_reviews = $stmt->fetchAll();
                        ?>
                        <?php if (empty($all_reviews)): ?>
                            <p style="text-align: center; padding: 1rem;">No reviews yet. Be the first to review!</p>
                        <?php else: ?>
                            <?php foreach ($all_reviews as $review): ?>
                                <div class="review-card">
                                    <div class="reviewer-info">
                                        <div class="reviewer-avatar"><?php echo strtoupper(substr($review['username'], 0, 1)); ?></div>
                                        <div>
                                            <strong><?php echo htmlspecialchars($review['username']); ?></strong>
                                            <div class="review-stars">
                                                <?php for ($i = 1; $i <= 5; $i++): ?>
                                                    <?php echo $i <= $review['rating'] ? '<i class="fas fa-star" style="color: #ffd166;"></i>' : '<i class="far fa-star" style="color: #ddd;"></i>'; ?>
                                                <?php endfor; ?>
                                            </div>
                                            <span class="review-date"><?php echo date('M j, Y', strtotime($review['created_at'])); ?></span>
                                        </div>
                                    </div>
                                    <?php if (!empty($review['review'])): ?>
                                        <div class="review-content"><?php echo nl2br(htmlspecialchars($review['review'])); ?></div>
                                    <?php endif; ?>
                                </div>
                            <?php endforeach; ?>
                        <?php endif; ?>
                    </div>
                    
                    <!-- Author Info -->
                    <?php if ($recipe['author_name']): ?>
                        <div class="author-info">
                            <div class="author-avatar"><?php echo strtoupper(substr($recipe['author_name'], 0, 1)); ?></div>
                            <div><h4>Created by <?php echo htmlspecialchars($recipe['author_name']); ?></h4><p>Posted on <?php echo date('F j, Y', strtotime($recipe['created_at'])); ?></p></div>
                        </div>
                    <?php endif; ?>
                </div>
            </div>
            
            <!-- Recipe Interactions -->
            <div class="recipe-interactions" style="margin-top: 2rem;">
                <div class="interaction-buttons" style="display: flex; gap: 1rem; align-items: center; flex-wrap: wrap; margin-bottom: 2rem;">
                    <button class="like-btn <?php echo $user_liked ? 'liked' : ''; ?>" data-recipe-id="<?php echo $recipe_id; ?>">
                        <i class="far fa-heart"></i>
                        <i class="fas fa-heart"></i>
                        <span class="like-count"><?php echo $like_count; ?></span>
                        <span>Like</span>
                    </button>
                </div>
                
                <!-- Comments Section -->
                <div class="comments-section">
                    <h3><i class="fas fa-comments"></i> Comments</h3>
                    <div class="comment-form" style="margin: 1rem 0;">
                        <textarea id="commentInput" placeholder="Write a comment..." rows="3" style="width: 100%; padding: 0.8rem; border: 2px solid #e2e8f0; border-radius: 12px; resize: vertical;"></textarea>
                        <button id="submitComment" class="btn btn-primary" style="margin-top: 0.5rem;"><i class="fas fa-paper-plane"></i> Post Comment</button>
                    </div>
                    <div id="commentsList" class="comments-list"></div>
                </div>
            </div>
            
            <!-- Print Section -->
            <div class="print-section">
                <p><i class="fas fa-info-circle"></i> This recipe is best enjoyed fresh! Print it out or save it for later.</p>
                <button class="btn btn-primary btn-lg" onclick="window.print()"><i class="fas fa-print"></i> Print Recipe</button>
            </div>
        </div>
    </div>
    
    <!-- Shopping List Modal -->
    <div class="shopping-list-modal" id="shoppingListModal">
        <div class="shopping-list-modal-content">
            <h3>Select Shopping List</h3>
            <select id="shoppingListSelect">
                <?php if (empty($shopping_lists)): ?>
                    <option value="">No lists available - create one first</option>
                <?php else: ?>
                    <?php foreach ($shopping_lists as $list): ?>
                        <option value="<?php echo $list['id']; ?>"><?php echo htmlspecialchars($list['list_name']); ?></option>
                    <?php endforeach; ?>
                <?php endif; ?>
            </select>
            <div class="modal-actions">
                <button class="btn btn-secondary" onclick="closeShoppingListModal()">Cancel</button>
                <button class="btn btn-primary" onclick="addCheckedToShoppingList()">Add to List</button>
            </div>
        </div>
    </div>
    
    <!-- Loading Overlay -->
    <div class="loading-overlay" id="loadingOverlay">
        <div class="loading-spinner"><i class="fas fa-spinner fa-spin fa-3x"></i><p style="margin-top: 1rem;">Loading...</p></div>
    </div>

    <script src="../assets/js/common.js"></script>
    <script>
    const recipeId = <?php echo $recipe_id; ?>;
    let pendingCheckedItems = [];

    document.addEventListener('DOMContentLoaded', function() {
        // Check/Uncheck All Ingredients
        window.checkAllIngredients = function() {
            document.querySelectorAll('.ingredient-checkbox').forEach(cb => cb.checked = true);
            showNotification('All ingredients checked!', 'success');
        };
        window.uncheckAllIngredients = function() {
            document.querySelectorAll('.ingredient-checkbox').forEach(cb => cb.checked = false);
            showNotification('All ingredients unchecked!', 'info');
        };
        
        // Shopping List Functions
        window.showShoppingListSelector = function() {
            const checked = document.querySelectorAll('.ingredient-checkbox:checked');
            if (checked.length === 0) { showNotification('Please check at least one ingredient', 'error'); return; }
            pendingCheckedItems = Array.from(checked).map(cb => ({
                ingredient_id: cb.dataset.ingredientId,
                quantity: cb.dataset.quantity,
                unit: cb.dataset.unit
            }));
            document.getElementById('shoppingListModal').classList.add('active');
        };
        window.closeShoppingListModal = function() {
            document.getElementById('shoppingListModal').classList.remove('active');
            pendingCheckedItems = [];
        };
        window.addCheckedToShoppingList = function() {
            const listId = document.getElementById('shoppingListSelect').value;
            if (!listId) { showNotification('Please select a shopping list', 'error'); return; }
            if (!pendingCheckedItems.length) { showNotification('No items selected', 'error'); closeShoppingListModal(); return; }
            showLoading();
            fetch('../api/controllers/shopping.php?action=add-items', {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ list_id: parseInt(listId), items: pendingCheckedItems })
            })
            .then(res => res.json())
            .then(data => {
                hideLoading();
                if (data.success) {
                    showNotification(`Added ${data.added || pendingCheckedItems.length} items to shopping list!`, 'success');
                    document.querySelectorAll('.ingredient-checkbox:checked').forEach(cb => cb.checked = false);
                    closeShoppingListModal();
                } else { showNotification(data.message || 'Failed to add items', 'error'); }
            })
            .catch(err => { hideLoading(); showNotification('Network error', 'error'); });
        };
        
        // Save Recipe Button
        const saveBtn = document.querySelector('.btn-save-recipe');
        if (saveBtn) {
            const newBtn = saveBtn.cloneNode(true);
            saveBtn.parentNode.replaceChild(newBtn, saveBtn);
            newBtn.addEventListener('click', function(e) {
                e.preventDefault();
                const recipeId = this.dataset.recipeId;
                const isSaved = this.classList.contains('saved');
                if (isSaved) {
                    this.classList.remove('saved');
                    this.innerHTML = '<i class="far fa-heart"></i> Save Recipe';
                } else {
                    this.classList.add('saved');
                    this.innerHTML = '<i class="fas fa-heart"></i> Saving...';
                }
                if (typeof window.saveRecipe === 'function') window.saveRecipe(recipeId, !isSaved);
                else saveRecipeDirect(recipeId, !isSaved);
            });
        }
        
        function saveRecipeDirect(recipeId, save) {
            const action = save ? 'save' : 'unsave';
            fetch(`../api/controllers/recipes.php?action=${action}`, {
                method: 'POST', headers: { 'Content-Type': 'application/json' },
                body: JSON.stringify({ recipe_id: parseInt(recipeId) })
            })
            .then(res => res.json())
            .then(data => {
                if (data.success) {
                    const btn = document.querySelector(`.btn-save-recipe[data-recipe-id="${recipeId}"]`);
                    if (btn) {
                        if (save) { btn.classList.add('saved'); btn.innerHTML = '<i class="fas fa-heart"></i> Saved'; }
                        else { btn.classList.remove('saved'); btn.innerHTML = '<i class="far fa-heart"></i> Save Recipe'; }
                    }
                    showNotification(data.message, 'success');
                }
            });
        }
        
     // ========== LIKE FUNCTIONALITY ==========
const likeBtn = document.querySelector('.like-btn');
if (likeBtn) {
    likeBtn.addEventListener('click', function() {
        const isLiked = this.classList.contains('liked');
        
        // Use absolute path from document root
        fetch('/asdfgh/api/social/like.php?action=toggle', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ recipe_id: recipeId })
        })
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                if (data.liked) {
                    this.classList.add('liked');
                } else {
                    this.classList.remove('liked');
                }
                this.querySelector('.like-count').textContent = data.count;
                showNotification(data.liked ? 'You liked this recipe!' : 'You unliked this recipe', 'success');
            } else {
                showNotification(data.message || 'Failed to like', 'error');
            }
        })
        .catch(error => {
            console.error('Error:', error);
            showNotification('Network error: ' + error.message, 'error');
        });
    });
}

// ========== SHARE FUNCTIONALITY ==========
const shareBtn = document.querySelector('.share-btn');
const shareOptions = document.querySelector('.share-options');
if (shareBtn) {
    shareBtn.addEventListener('click', function(e) {
        e.stopPropagation();
        shareOptions.style.display = shareOptions.style.display === 'block' ? 'none' : 'block';
    });
    document.addEventListener('click', function() {
        shareOptions.style.display = 'none';
    });
}

window.shareToPlatform = function(platform) {
    const url = encodeURIComponent(window.location.href);
    const title = encodeURIComponent('<?php echo addslashes($recipe['title']); ?>');
    
    if (platform === 'facebook') {
        window.open(`https://www.facebook.com/sharer/sharer.php?u=${url}`, '_blank', 'width=600,height=400');
    } else if (platform === 'whatsapp') {
        window.open(`https://wa.me/?text=${title}%20${url}`, '_blank');
    } else if (platform === 'copy') {
        navigator.clipboard.writeText(window.location.href);
        showNotification('Link copied to clipboard!', 'success');
    }
    
    shareOptions.style.display = 'none';
    
    // Track share
    fetch('/asdfgh/api/social/share.php?action=track', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ recipe_id: recipeId, platform: platform })
    }).catch(err => console.error('Share track error:', err));
};

// ========== COMMENTS FUNCTIONALITY ==========
function loadComments() {
    fetch(`/asdfgh/api/social/comment.php?action=get&recipe_id=${recipeId}`)
        .then(response => response.json())
        .then(data => {
            if (data.success) {
                displayComments(data.comments);
            }
        })
        .catch(error => console.error('Error loading comments:', error));
}

function displayComments(comments) {
    const container = document.getElementById('commentsList');
    if (!comments || comments.length === 0) {
        container.innerHTML = '<p style="text-align: center; color: #666; padding: 1rem;">No comments yet. Be the first to comment!</p>';
        return;
    }
    
    container.innerHTML = comments.map(comment => `
        <div class="comment-item" data-comment-id="${comment.id}">
            <div class="comment-header">
                <div class="comment-avatar">${escapeHtml(comment.username.charAt(0).toUpperCase())}</div>
                <span class="comment-author"><strong>${escapeHtml(comment.full_name || comment.username)}</strong></span>
                <span class="comment-time">${timeAgo(comment.created_at)}</span>
            </div>
            <div class="comment-text">${escapeHtml(comment.comment)}</div>
            <div class="comment-actions">
                <button onclick="showReplyForm(${comment.id})"><i class="fas fa-reply"></i> Reply</button>
                <?php if (isset($_SESSION['user_id'])): ?>
                    <button onclick="deleteComment(${comment.id})"><i class="fas fa-trash"></i> Delete</button>
                <?php endif; ?>
            </div>
            <div class="reply-form" id="reply-form-${comment.id}" style="display: none;">
                <textarea id="reply-input-${comment.id}" rows="2" placeholder="Write a reply..." style="width: 100%; padding: 0.5rem; border: 1px solid #ddd; border-radius: 8px; margin-top: 0.5rem;"></textarea>
                <button onclick="submitReply(${comment.id})" class="btn btn-primary btn-sm" style="margin-top: 0.3rem;">Post Reply</button>
            </div>
            <div class="replies" id="replies-${comment.id}">
                ${displayReplies(comment.replies)}
            </div>
        </div>
    `).join('');
}

function displayReplies(replies) {
    if (!replies || replies.length === 0) return '';
    return replies.map(reply => `
        <div class="comment-item" style="margin-left: 2rem;">
            <div class="comment-header">
                <div class="comment-avatar">${escapeHtml(reply.username.charAt(0).toUpperCase())}</div>
                <span class="comment-author"><strong>${escapeHtml(reply.full_name || reply.username)}</strong></span>
                <span class="comment-time">${timeAgo(reply.created_at)}</span>
            </div>
            <div class="comment-text">${escapeHtml(reply.comment)}</div>
        </div>
    `).join('');
}

window.showReplyForm = function(commentId) {
    const form = document.getElementById(`reply-form-${commentId}`);
    form.style.display = form.style.display === 'none' ? 'block' : 'none';
};

window.submitReply = function(commentId) {
    const reply = document.getElementById(`reply-input-${commentId}`).value.trim();
    if (!reply) {
        showNotification('Please enter a reply', 'error');
        return;
    }
    
    showLoading();
    fetch('/asdfgh/api/social/comment.php?action=add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ 
            recipe_id: recipeId, 
            comment: reply, 
            parent_id: commentId 
        })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            document.getElementById(`reply-input-${commentId}`).value = '';
            document.getElementById(`reply-form-${commentId}`).style.display = 'none';
            loadComments();
            showNotification('Reply posted!', 'success');
        } else {
            showNotification(data.message || 'Failed to post reply', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showNotification('Network error: ' + error.message, 'error');
    });
};

window.deleteComment = function(commentId) {
    if (confirm('Are you sure you want to delete this comment?')) {
        showLoading();
        fetch('/asdfgh/api/social/comment.php?action=delete', {
            method: 'POST',
            headers: { 'Content-Type': 'application/json' },
            body: JSON.stringify({ comment_id: commentId })
        })
        .then(response => response.json())
        .then(data => {
            hideLoading();
            if (data.success) {
                loadComments();
                showNotification('Comment deleted', 'success');
            } else {
                showNotification(data.message || 'Failed to delete', 'error');
            }
        })
        .catch(error => {
            hideLoading();
            console.error('Error:', error);
            showNotification('Network error: ' + error.message, 'error');
        });
    }
};

// Submit new comment
document.getElementById('submitComment')?.addEventListener('click', function() {
    const comment = document.getElementById('commentInput').value.trim();
    if (!comment) {
        showNotification('Please enter a comment', 'error');
        return;
    }
    
    showLoading();
    fetch('/asdfgh/api/social/comment.php?action=add', {
        method: 'POST',
        headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ recipe_id: recipeId, comment: comment })
    })
    .then(response => response.json())
    .then(data => {
        hideLoading();
        if (data.success) {
            document.getElementById('commentInput').value = '';
            loadComments();
            showNotification('Comment added!', 'success');
        } else {
            showNotification(data.message || 'Failed to add comment', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showNotification('Network error: ' + error.message, 'error');
    });
});

// Rating Form
document.getElementById('ratingForm')?.addEventListener('submit', function(e) {
    e.preventDefault();
    const rating = document.querySelector('input[name="rating"]:checked')?.value;
    const review = document.querySelector('textarea[name="review"]').value;
    if (!rating) { showNotification('Please select a rating', 'error'); return; }
    showLoading();
    fetch('/asdfgh/api/controllers/ratings.php?action=rate', {
        method: 'POST', headers: { 'Content-Type': 'application/json' },
        body: JSON.stringify({ recipe_id: recipeId, rating: parseInt(rating), review: review })
    })
    .then(r => r.json())
    .then(data => {
        hideLoading();
        if (data.success) { 
            showNotification('Rating submitted!', 'success');
            setTimeout(() => location.reload(), 1500); 
        } else { 
            showNotification(data.message || 'Failed to submit rating', 'error');
        }
    })
    .catch(error => {
        hideLoading();
        console.error('Error:', error);
        showNotification('Network error: ' + error.message, 'error');
    });
});

// Load initial comments
loadComments();

    // Utility Functions
    function showLoading() { document.getElementById('loadingOverlay').classList.add('active'); }
    function hideLoading() { document.getElementById('loadingOverlay').classList.remove('active'); }
    
    function showNotification(message, type) {
        const toast = document.createElement('div');
        toast.style.cssText = `
            position: fixed; bottom: 20px; right: 20px; 
            background: ${type === 'success' ? '#43e97b' : type === 'error' ? '#ef476f' : '#4facfe'}; 
            color: white; padding: 0.8rem 1.5rem; 
            border-radius: 10px; z-index: 9999;
            animation: slideIn 0.3s ease;
        `;
        toast.innerHTML = `<i class="fas fa-${type === 'success' ? 'check-circle' : 'exclamation-circle'}"></i> ${message}`;
        document.body.appendChild(toast);
        setTimeout(() => toast.remove(), 3000);
    }
    
    function timeAgo(datetime) {
        const diff = Math.floor((new Date() - new Date(datetime)) / 1000);
        if (diff < 60) return 'Just now';
        if (diff < 3600) return Math.floor(diff / 60) + ' min ago';
        if (diff < 86400) return Math.floor(diff / 3600) + ' hours ago';
        return Math.floor(diff / 86400) + ' days ago';
    }
    
    function escapeHtml(str) {
        if (!str) return '';
        return str.replace(/[&<>]/g, m => m === '&' ? '&amp;' : m === '<' ? '&lt;' : m === '>' ? '&gt;' : m);
    }
    
    // Add animation styles
    const style = document.createElement('style');
    style.textContent = `@keyframes slideIn { from { transform: translateX(100%); opacity: 0; } to { transform: translateX(0); opacity: 1; } }`;
    document.head.appendChild(style);
    </script>
</body>
</html>