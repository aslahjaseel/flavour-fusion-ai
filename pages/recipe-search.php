<?php
session_start();
require_once '../includes/functions.php';
requireLogin();

$db = getDBConnection();

// Initialize variables
$search_query = '';
$category = '';
$difficulty = '';
$max_time = '';
$results = [];
$total_results = 0;
$current_page = 1;
$results_per_page = 12;

// Get all categories for dropdown
try {
    $stmt = $db->prepare("SELECT DISTINCT category_id, name FROM categories ORDER BY name");
    $stmt->execute();
    $categories = $stmt->fetchAll(PDO::FETCH_ASSOC);
} catch (PDOException $e) {
    $categories = [];
}

// Handle search
if ($_SERVER['REQUEST_METHOD'] === 'POST' || isset($_GET['search'])) {
    $search_query = sanitize($_POST['search_query'] ?? $_GET['search'] ?? '');
    $category = $_POST['category'] ?? $_GET['category'] ?? '';
    $difficulty = $_POST['difficulty'] ?? $_GET['difficulty'] ?? '';
    $max_time = $_POST['max_time'] ?? $_GET['max_time'] ?? '';
    $current_page = max(1, intval($_GET['page'] ?? 1));
    
    // Build SQL query
    $sql = "SELECT SQL_CALC_FOUND_ROWS r.*, u.username as author_name 
            FROM recipes r 
            LEFT JOIN users u ON r.author_id = u.id 
            WHERE r.is_public = 1";
    
    $params = [];
    
    if (!empty($search_query)) {
        $sql .= " AND (r.title LIKE ? OR r.description LIKE ?)";
        $search_param = "%" . $search_query . "%";
        $params[] = $search_param;
        $params[] = $search_param;
    }
    
    if (!empty($category) && $category != 'all') {
        $sql .= " AND r.category_id = ?";
        $params[] = $category;
    }
    
    if (!empty($difficulty) && $difficulty != 'all') {
        $sql .= " AND r.difficulty = ?";
        $params[] = $difficulty;
    }
    
    if (!empty($max_time)) {
        $sql .= " AND r.total_time <= ?";
        $params[] = $max_time;
    }
    
    // Add sorting and pagination
    $sort = $_GET['sort'] ?? 'newest';
    switch ($sort) {
        case 'popular':
            $sql .= " ORDER BY r.views DESC";
            break;
        case 'time':
            $sql .= " ORDER BY r.total_time ASC";
            break;
        case 'easy':
            $sql .= " ORDER BY FIELD(r.difficulty, 'Easy', 'Medium', 'Hard')";
            break;
        default:
            $sql .= " ORDER BY r.created_at DESC";
    }
    
    $sql .= " LIMIT ?, ?";
    $offset = ($current_page - 1) * $results_per_page;
    $params[] = $offset;
    $params[] = $results_per_page;
    
    // Execute search query
    try {
        $stmt = $db->prepare($sql);
        $stmt->execute($params);
        $results = $stmt->fetchAll(PDO::FETCH_ASSOC);
        
        // Get total results count
        $count_stmt = $db->query("SELECT FOUND_ROWS() as total");
        $total_results = $count_stmt->fetch()['total'];
    } catch (PDOException $e) {
        error_log("Search error: " . $e->getMessage());
        $results = [];
    }
}

// Calculate pagination
$total_pages = ceil($total_results / $results_per_page);
?>

<!DOCTYPE html>
<html lang="en">
<head>

<!-- Dark Mode Styles -->
<link rel="stylesheet" href="/asdfgh/assets/css/dark-mode.css">

<!-- Dark Mode Script -->
<script src="/asdfgh/assets/js/dark-mode.js"></script>

    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Search Recipes - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .search-page {
            padding: 10rem 0 2rem;
            min-height: 100vh;
        }
        
        .search-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .search-header h1 {
            font-size: 2.5rem;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }
        
        .search-container {
            max-width: 1200px;
            margin: 0 auto;
        }
        
        .search-form-container {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-bottom: 3rem;
        }
        
        .search-form {
            display: grid;
            gap: 1.5rem;
        }
        
        .main-search {
            display: flex;
            gap: 1rem;
        }
        
        .search-input-wrapper {
            flex: 1;
            position: relative;
        }
        
        .search-input {
            width: 100%;
            padding: 1rem 1rem 1rem 3rem;
            border: 2px solid #e2e8f0;
            border-radius: 12px;
            font-size: 1rem;
            font-family: 'Poppins', sans-serif;
            transition: border-color 0.3s ease;
        }
        
        .search-input:focus {
            outline: none;
            border-color: #667eea;
        }
        
        .search-icon {
            position: absolute;
            left: 1rem;
            top: 50%;
            transform: translateY(-50%);
            color: #666;
        }
        
        .search-btn {
            padding: 0 2rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            border: none;
            border-radius: 12px;
            font-weight: 600;
            cursor: pointer;
            transition: transform 0.3s ease;
        }
        
        .search-btn:hover {
            transform: translateY(-2px);
        }
        
        .advanced-filters {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 1rem;
            padding-top: 1.5rem;
            border-top: 1px solid #e2e8f0;
        }
        
        .filter-group {
            display: flex;
            flex-direction: column;
            gap: 0.5rem;
        }
        
        .filter-group label {
            font-weight: 500;
            color: #333;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .filter-select {
            padding: 0.8rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            font-family: 'Poppins', sans-serif;
            background: white;
            cursor: pointer;
        }
        
        .filter-select:focus {
            outline: none;
            border-color: #667eea;
        }
        
        /* Results Section */
        .results-info {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding-bottom: 1rem;
            border-bottom: 2px solid #e2e8f0;
        }
        
        .results-count {
            color: #666;
            font-size: 1.1rem;
        }
        
        .sort-options {
            display: flex;
            gap: 1rem;
            align-items: center;
        }
        
        .sort-select {
            padding: 0.5rem 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 8px;
            background: white;
            cursor: pointer;
        }
        
        .no-results {
            text-align: center;
            padding: 4rem 2rem;
            color: #666;
        }
        
        .no-results i {
            font-size: 3rem;
            margin-bottom: 1rem;
            color: #ccc;
        }
        
        /* Recipe Grid */
        .recipe-grid {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(300px, 1fr));
            gap: 2rem;
            margin-bottom: 3rem;
        }
        
        .recipe-card {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            transition: transform 0.3s ease;
        }
        
        .recipe-card:hover {
            transform: translateY(-5px);
        }
        
        .recipe-image {
            height: 200px;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 3rem;
            color: white;
        }
        
        .recipe-content {
            padding: 1.5rem;
        }
        
        .recipe-title {
            font-size: 1.25rem;
            margin-bottom: 0.5rem;
            color: #333;
        }
        
        .recipe-meta {
            display: flex;
            gap: 1rem;
            margin-bottom: 1rem;
            color: #666;
            font-size: 0.9rem;
        }
        
        .recipe-description {
            color: #666;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }
        
        .recipe-actions {
            display: flex;
            gap: 0.5rem;
        }
        
        .btn {
            padding: 0.5rem 1rem;
            border: none;
            border-radius: 8px;
            font-weight: 500;
            cursor: pointer;
            text-decoration: none;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.5rem;
            transition: all 0.3s ease;
        }
        
        .btn-primary {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
        }
        
        .btn-secondary {
            background: #f8f9fa;
            color: #333;
            border: 1px solid #dee2e6;
        }
        
        .btn-sm {
            padding: 0.4rem 0.8rem;
            font-size: 0.9rem;
        }
        
        .btn:hover {
            transform: translateY(-2px);
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        /* Pagination */
        .pagination {
            display: flex;
            justify-content: center;
            gap: 0.5rem;
            margin-top: 3rem;
        }
        
        .page-btn {
            width: 40px;
            height: 40px;
            display: flex;
            align-items: center;
            justify-content: center;
            border: 2px solid #e2e8f0;
            background: white;
            border-radius: 8px;
            color: #333;
            text-decoration: none;
            font-weight: 500;
            transition: all 0.3s ease;
        }
        
        .page-btn:hover {
            border-color: #667eea;
            color: #667eea;
        }
        
        .page-btn.active {
            background: #667eea;
            color: white;
            border-color: #667eea;
        }
        
        .page-btn.disabled {
            opacity: 0.5;
            cursor: not-allowed;
        }
        
        /* Recent Searches */
        .recent-searches {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            box-shadow: 0 20px 40px rgba(0,0,0,0.1);
            margin-top: 3rem;
        }
        
        .recent-searches h3 {
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        
        .search-tags {
            display: flex;
            flex-wrap: wrap;
            gap: 0.5rem;
        }
        
        .search-tag {
            padding: 0.5rem 1rem;
            background: #f8f9fa;
            border-radius: 20px;
            color: #333;
            text-decoration: none;
            transition: background 0.3s ease;
        }
        
        .search-tag:hover {
            background: #e9ecef;
        }
        
        @media (max-width: 768px) {
            .main-search {
                flex-direction: column;
            }
            
            .recipe-grid {
                grid-template-columns: 1fr;
            }
            
            .advanced-filters {
                grid-template-columns: 1fr;
            }
            
            .results-info {
                flex-direction: column;
                gap: 1rem;
                align-items: flex-start;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="search-page">
        <div class="container">
            <!-- Search Header -->
            <div class="search-header">
                <h1>Discover Amazing Recipes</h1>
                <p class="subtitle">Search thousands of recipes by name, ingredients, or categories</p>
            </div>
            
            <!-- Search Form -->
            <div class="search-form-container">
                <form method="GET" action="" class="search-form">
                    <div class="main-search">
                        <div class="search-input-wrapper">
                            <i class="fas fa-search search-icon"></i>
                            <input type="text" 
                                   name="search" 
                                   class="search-input" 
                                   placeholder="Search recipes by name, ingredient, or keyword..."
                                   value="<?php echo htmlspecialchars($search_query); ?>"
                                   autocomplete="off">
                        </div>
                        <button type="submit" class="search-btn">
                            <i class="fas fa-search"></i> Search
                        </button>
                    </div>
                    
                    <!-- Advanced Filters -->
                    <div class="advanced-filters">
                        <div class="filter-group">
                            <label for="category"><i class="fas fa-tag"></i> Category</label>
                            <select name="category" id="category" class="filter-select">
                                <option value="all">All Categories</option>
                                <?php foreach ($categories as $cat): ?>
                                    <option value="<?php echo $cat['category_id']; ?>" 
                                        <?php echo ($category == $cat['category_id']) ? 'selected' : ''; ?>>
                                        <?php echo htmlspecialchars($cat['name']); ?>
                                    </option>
                                <?php endforeach; ?>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="difficulty"><i class="fas fa-fire"></i> Difficulty</label>
                            <select name="difficulty" id="difficulty" class="filter-select">
                                <option value="all">All Levels</option>
                                <option value="Easy" <?php echo ($difficulty == 'Easy') ? 'selected' : ''; ?>>Easy</option>
                                <option value="Medium" <?php echo ($difficulty == 'Medium') ? 'selected' : ''; ?>>Medium</option>
                                <option value="Hard" <?php echo ($difficulty == 'Hard') ? 'selected' : ''; ?>>Hard</option>
                            </select>
                        </div>
                        
                        <div class="filter-group">
                            <label for="max_time"><i class="far fa-clock"></i> Max Time (min)</label>
                            <select name="max_time" id="max_time" class="filter-select">
                                <option value="">No Limit</option>
                                <option value="15" <?php echo ($max_time == '15') ? 'selected' : ''; ?>>15 minutes</option>
                                <option value="30" <?php echo ($max_time == '30') ? 'selected' : ''; ?>>30 minutes</option>
                                <option value="45" <?php echo ($max_time == '45') ? 'selected' : ''; ?>>45 minutes</option>
                                <option value="60" <?php echo ($max_time == '60') ? 'selected' : ''; ?>>60 minutes</option>
                                <option value="120" <?php echo ($max_time == '120') ? 'selected' : ''; ?>>2 hours</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Hidden inputs -->
                    <input type="hidden" name="page" value="1">
                </form>
            </div>
            
            <!-- Results Section -->
            <?php if ($_SERVER['REQUEST_METHOD'] === 'GET' && (isset($_GET['search']) || isset($_GET['category']) || isset($_GET['difficulty']) || isset($_GET['max_time']))): ?>
                <div class="results-section">
                    <!-- Results Info -->
                    <div class="results-info">
                        <div class="results-count">
                            Found <?php echo $total_results; ?> recipe<?php echo $total_results != 1 ? 's' : ''; ?>
                            <?php if (!empty($search_query)): ?>
                                for "<?php echo htmlspecialchars($search_query); ?>"
                            <?php endif; ?>
                        </div>
                        
                        <div class="sort-options">
                            <label for="sort">Sort by:</label>
                            <select id="sort" class="sort-select" onchange="updateSort(this.value)">
                                <option value="newest" <?php echo ($_GET['sort'] ?? 'newest') == 'newest' ? 'selected' : ''; ?>>Newest First</option>
                                <option value="popular" <?php echo ($_GET['sort'] ?? '') == 'popular' ? 'selected' : ''; ?>>Most Popular</option>
                                <option value="time" <?php echo ($_GET['sort'] ?? '') == 'time' ? 'selected' : ''; ?>>Shortest Time</option>
                                <option value="easy" <?php echo ($_GET['sort'] ?? '') == 'easy' ? 'selected' : ''; ?>>Easiest First</option>
                            </select>
                        </div>
                    </div>
                    
                    <!-- Results Grid -->
                    <?php if (empty($results)): ?>
                        <div class="no-results">
                            <i class="fas fa-search"></i>
                            <h3>No recipes found</h3>
                            <p>Try different search terms or filters</p>
                        </div>
                    <?php else: ?>
                        <div class="recipe-grid">
                            <?php foreach ($results as $recipe): ?>
                                <div class="recipe-card">
                                    <div class="recipe-image" 
                                         style="background: linear-gradient(135deg, <?php echo getAvatarColor($recipe['id']); ?> 0%, <?php echo darkenColor(getAvatarColor($recipe['id']), 20); ?> 100%);">
                                        <i class="fas fa-utensils"></i>
                                    </div>
                                    <div class="recipe-content">
                                        <h3 class="recipe-title"><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                        <div class="recipe-meta">
                                            <span><i class="far fa-clock"></i> <?php echo formatTime($recipe['total_time']); ?></span>
                                            <span><i class="fas fa-fire"></i> <?php echo $recipe['difficulty']; ?></span>
                                            <span><i class="fas fa-users"></i> <?php echo $recipe['servings']; ?> servings</span>
                                        </div>
                                        <p class="recipe-description">
                                            <?php echo htmlspecialchars(substr($recipe['description'] ?? 'No description available', 0, 100)); ?>...
                                        </p>
                                        <div class="recipe-actions">
                                            <a href="recipe-detail.php?id=<?php echo $recipe['id']; ?>" 
                                               class="btn btn-primary btn-sm">
                                                <i class="fas fa-eye"></i> View
                                            </a>
                                          <button class="btn btn-secondary btn-sm save-recipe-btn" 
        data-recipe-id="<?php echo $recipe['id']; ?>"
        onclick="console.log('Button clicked directly'); window.saveRecipe(<?php echo $recipe['id']; ?>, !this.classList.contains('saved')); return false;">
    <i class="far fa-heart"></i> Save
</button>
                                        </div>
                                    </div>
                                </div>
                            <?php endforeach; ?>
                        </div>
                        
                        <!-- Pagination -->
                        <?php if ($total_pages > 1): ?>
                            <div class="pagination">
                                <?php if ($current_page > 1): ?>
                                    <a href="?<?php echo buildPaginationUrl(1); ?>" class="page-btn" title="First">
                                        <i class="fas fa-angle-double-left"></i>
                                    </a>
                                    <a href="?<?php echo buildPaginationUrl($current_page - 1); ?>" class="page-btn" title="Previous">
                                        <i class="fas fa-angle-left"></i>
                                    </a>
                                <?php endif; ?>
                                
                                <?php for ($i = max(1, $current_page - 2); $i <= min($total_pages, $current_page + 2); $i++): ?>
                                    <a href="?<?php echo buildPaginationUrl($i); ?>" 
                                       class="page-btn <?php echo ($i == $current_page) ? 'active' : ''; ?>">
                                        <?php echo $i; ?>
                                    </a>
                                <?php endfor; ?>
                                
                                <?php if ($current_page < $total_pages): ?>
                                    <a href="?<?php echo buildPaginationUrl($current_page + 1); ?>" class="page-btn" title="Next">
                                        <i class="fas fa-angle-right"></i>
                                    </a>
                                    <a href="?<?php echo buildPaginationUrl($total_pages); ?>" class="page-btn" title="Last">
                                        <i class="fas fa-angle-double-right"></i>
                                    </a>
                                <?php endif; ?>
                            </div>
                        <?php endif; ?>
                    <?php endif; ?>
                </div>
            <?php else: ?>
                <!-- Empty State -->
                <div class="no-results">
                    <i class="fas fa-search fa-3x"></i>
                    <h3>Search for Recipes</h3>
                    <p>Enter keywords above to discover amazing recipes!</p>
                </div>
            <?php endif; ?>
            
            <!-- Recent Searches -->
            <?php
            try {
                $stmt = $db->prepare("
                    SELECT DISTINCT search_query, COUNT(*) as search_count
                    FROM search_history 
                    WHERE user_id = ? 
                    GROUP BY search_query 
                    ORDER BY MAX(searched_at) DESC 
                    LIMIT 10
                ");
                $stmt->execute([$_SESSION['user_id']]);
                $recent_searches = $stmt->fetchAll(PDO::FETCH_ASSOC);
            } catch (PDOException $e) {
                $recent_searches = [];
            }
            
            if (!empty($recent_searches)): ?>
                <div class="recent-searches">
                    <h3><i class="fas fa-history"></i> Recent Searches</h3>
                    <div class="search-tags">
                        <?php foreach ($recent_searches as $search): ?>
                            <a href="?search=<?php echo urlencode($search['search_query']); ?>" class="search-tag">
                                <?php echo htmlspecialchars($search['search_query']); ?>
                                <span class="search-count">(<?php echo $search['search_count']; ?>)</span>
                            </a>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
<script src="../assets/js/common.js"></script>

<script>
    document.addEventListener('DOMContentLoaded', function() {
        // Auto-submit filters when changed
        document.querySelectorAll('.filter-select').forEach(select => {
            select.addEventListener('change', function() {
                this.form.submit();
            });
        });
        
        // Manual save button initialization to ensure they work
        document.querySelectorAll('.save-recipe-btn').forEach(btn => {
            // Remove any existing listeners by cloning
            const newBtn = btn.cloneNode(true);
            btn.parentNode.replaceChild(newBtn, btn);
            
            newBtn.addEventListener('click', function(e) {
                e.preventDefault();
                e.stopPropagation();
                
                const recipeId = this.dataset.recipeId;
                const isSaved = this.classList.contains('saved');
                
                console.log(`Save button clicked on search page: recipe ${recipeId}, saved: ${isSaved}`);
                
                // Toggle UI immediately
                if (isSaved) {
                    this.classList.remove('saved');
                    this.innerHTML = '<i class="far fa-heart"></i> Save';
                } else {
                    this.classList.add('saved');
                    this.innerHTML = '<i class="fas fa-heart"></i> Saving...';
                }
                
                // Use the global saveRecipe function from common.js
                if (typeof window.saveRecipe === 'function') {
                    window.saveRecipe(recipeId, !isSaved);
                } else {
                    console.error('saveRecipe function not found');
                    alert('Error: Save function not loaded');
                }
            });
        });
        
        console.log('Recipe search page loaded with', document.querySelectorAll('.save-recipe-btn').length, 'save buttons');
    });
    
    function updateSort(sortValue) {
        const url = new URL(window.location.href);
        url.searchParams.set('sort', sortValue);
        url.searchParams.set('page', 1);
        window.location.href = url.toString();
    }
</script>
</body>
</html>

<?php
// Helper function to build pagination URLs
function buildPaginationUrl($page) {
    $params = $_GET;
    $params['page'] = $page;
    return http_build_query($params);
}
?>