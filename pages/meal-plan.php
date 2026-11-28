<?php
session_start();
require_once '../includes/functions.php';
requireLogin();

$db = getDBConnection();
$user_id = $_SESSION['user_id'];

// Get current week's meal plan
$start_of_week = date('Y-m-d', strtotime('monday this week'));
$end_of_week = date('Y-m-d', strtotime('sunday this week'));

// Handle week navigation
if (isset($_GET['week'])) {
    $start_of_week = $_GET['week'];
    $end_of_week = date('Y-m-d', strtotime($start_of_week . ' +6 days'));
}

// Handle adding recipe to meal plan
if ($_SERVER['REQUEST_METHOD'] === 'POST' && isset($_POST['add_to_plan'])) {
    $recipe_id = intval($_POST['recipe_id']);
    $planned_date = $_POST['planned_date'];
    $meal_type = $_POST['meal_type'];
    $servings = intval($_POST['servings'] ?? 1);
    
    try {
        // Check if recipe exists
        $stmt = $db->prepare("SELECT id FROM recipes WHERE id = ?");
        $stmt->execute([$recipe_id]);
        if (!$stmt->fetch()) {
            throw new Exception("Recipe not found");
        }
        
        // Check if user has a meal plan for this week
        $stmt = $db->prepare("
            SELECT id FROM meal_plans 
            WHERE user_id = ? AND start_date <= ? AND end_date >= ?
        ");
        $stmt->execute([$user_id, $planned_date, $planned_date]);
        $meal_plan = $stmt->fetch();
        
        if (!$meal_plan) {
            // Create a new meal plan for the week
            $week_start = date('Y-m-d', strtotime('monday this week', strtotime($planned_date)));
            $week_end = date('Y-m-d', strtotime('sunday this week', strtotime($planned_date)));
            $plan_name = "Week of " . $week_start;
            
            $stmt = $db->prepare("
                INSERT INTO meal_plans (user_id, plan_name, start_date, end_date, created_at)
                VALUES (?, ?, ?, ?, NOW())
            ");
            $stmt->execute([$user_id, $plan_name, $week_start, $week_end]);
            $meal_plan_id = $db->lastInsertId();
        } else {
            $meal_plan_id = $meal_plan['id'];
        }
        
        // Insert into meal_plan_recipes
        $stmt = $db->prepare("
            INSERT INTO meal_plan_recipes (meal_plan_id, recipe_id, planned_date, meal_type, servings, completed)
            VALUES (?, ?, ?, ?, ?, 0)
        ");
        $stmt->execute([$meal_plan_id, $recipe_id, $planned_date, $meal_type, $servings]);
        
        $success = "Recipe added to meal plan!";
    } catch (Exception $e) {
        $error = $e->getMessage();
    }
}

// Handle removing from meal plan
if (isset($_GET['remove'])) {
    $plan_id = intval($_GET['remove']);
    try {
        $stmt = $db->prepare("
            DELETE FROM meal_plan_recipes 
            WHERE id = ? AND meal_plan_id IN (SELECT id FROM meal_plans WHERE user_id = ?)
        ");
        $stmt->execute([$plan_id, $user_id]);
        $success = "Recipe removed from meal plan!";
    } catch (PDOException $e) {
        $error = "Failed to remove recipe: " . $e->getMessage();
    }
}

// Toggle completed status
if (isset($_GET['toggle'])) {
    $plan_id = intval($_GET['toggle']);
    try {
        $stmt = $db->prepare("
            UPDATE meal_plan_recipes 
            SET completed = NOT completed 
            WHERE id = ? AND meal_plan_id IN (SELECT id FROM meal_plans WHERE user_id = ?)
        ");
        $stmt->execute([$plan_id, $user_id]);
    } catch (PDOException $e) {
        $error = "Failed to update status: " . $e->getMessage();
    }
}

// Get meal plan for the week - FIXED: using correct column names
$stmt = $db->prepare("
    SELECT mpr.*, r.title, r.total_time, r.difficulty, r.servings as recipe_servings,
           c.name as category_name
    FROM meal_plan_recipes mpr
    JOIN recipes r ON mpr.recipe_id = r.id
    LEFT JOIN categories c ON r.category_id = c.id
    WHERE mpr.planned_date BETWEEN ? AND ?
    AND mpr.meal_plan_id IN (SELECT id FROM meal_plans WHERE user_id = ?)
    ORDER BY mpr.planned_date, FIELD(mpr.meal_type, 'breakfast', 'lunch', 'dinner', 'snack')
");
$stmt->execute([$start_of_week, $end_of_week, $user_id]);
$meal_plans = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Organize by day
$week_plan = [];
foreach ($meal_plans as $plan) {
    $date = $plan['planned_date'];
    if (!isset($week_plan[$date])) {
        $week_plan[$date] = [];
    }
    $week_plan[$date][] = $plan;
}

// Get user's saved recipes for quick add
$stmt = $db->prepare("
    SELECT r.id, r.title, r.total_time, r.servings
    FROM saved_recipes sr
    JOIN recipes r ON sr.recipe_id = r.id
    WHERE sr.user_id = ?
    ORDER BY sr.saved_at DESC
    LIMIT 10
");
$stmt->execute([$user_id]);
$saved_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);

// Get days of the week
$days = [];
for ($i = 0; $i < 7; $i++) {
    $date = date('Y-m-d', strtotime($start_of_week . " +$i days"));
    $days[] = [
        'date' => $date,
        'day' => date('l', strtotime($date)),
        'display' => date('M j', strtotime($date))
    ];
}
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
    <title>Meal Plan - FlavorFusion AI</title>
    <link rel="stylesheet" href="../style.css">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    <style>
        .meal-plan-page {
            padding: 150px 0 2rem;
            min-height: 100vh;
        }
        
        .page-header {
            text-align: center;
            margin-bottom: 3rem;
        }
        
        .page-header h1 {
            font-size: 2.5rem;
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
            margin-bottom: 0.5rem;
        }
        
        .week-navigation {
            display: flex;
            justify-content: space-between;
            align-items: center;
            margin-bottom: 2rem;
            padding: 1rem;
            background: white;
            border-radius: 12px;
            box-shadow: 0 5px 15px rgba(0,0,0,0.1);
        }
        
        .week-nav-btn {
            background: none;
            border: none;
            padding: 0.5rem 1rem;
            cursor: pointer;
            color: #667eea;
            font-size: 1.2rem;
            transition: transform 0.3s ease;
        }
        
        .week-nav-btn:hover {
            transform: scale(1.1);
        }
        
        .meal-plan-grid {
            display: grid;
            grid-template-columns: repeat(7, 1fr);
            gap: 1rem;
            margin-bottom: 2rem;
        }
        
        .day-column {
            background: white;
            border-radius: 16px;
            overflow: hidden;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
        }
        
        .day-header {
            background: linear-gradient(135deg, #667eea 0%, #764ba2 100%);
            color: white;
            padding: 1rem;
            text-align: center;
        }
        
        .day-name {
            font-size: 1.1rem;
            font-weight: 600;
        }
        
        .day-date {
            font-size: 0.9rem;
            opacity: 0.9;
        }
        
        .day-content {
            padding: 1rem;
            min-height: 300px;
        }
        
        .meal-slot {
            margin-bottom: 1rem;
            padding: 0.8rem;
            background: #f8f9fa;
            border-radius: 10px;
            position: relative;
            border-left: 4px solid;
        }
        
        .meal-slot.breakfast { border-left-color: #ffd166; }
        .meal-slot.lunch { border-left-color: #4facfe; }
        .meal-slot.dinner { border-left-color: #667eea; }
        .meal-slot.snack { border-left-color: #43e97b; }
        
        .meal-slot.completed {
            opacity: 0.7;
            background: #e8f5e9;
        }
        
        .meal-slot.completed .meal-title {
            text-decoration: line-through;
        }
        
        .meal-type {
            display: inline-block;
            padding: 0.2rem 0.5rem;
            background: #e2e8f0;
            border-radius: 12px;
            font-size: 0.7rem;
            text-transform: uppercase;
            margin-bottom: 0.5rem;
        }
        
        .meal-title {
            font-weight: 600;
            margin-bottom: 0.3rem;
        }
        
        .meal-title a {
            color: #333;
            text-decoration: none;
        }
        
        .meal-title a:hover {
            color: #667eea;
        }
        
        .meal-meta {
            font-size: 0.8rem;
            color: #666;
            display: flex;
            gap: 0.5rem;
            flex-wrap: wrap;
        }
        
        .meal-actions {
            display: flex;
            gap: 0.5rem;
            margin-top: 0.5rem;
        }
        
        .meal-actions button {
            background: none;
            border: none;
            cursor: pointer;
            color: #999;
            font-size: 0.8rem;
            padding: 0.2rem 0.5rem;
            border-radius: 4px;
            transition: all 0.3s ease;
        }
        
        .meal-actions button:hover {
            background: #e9ecef;
        }
        
        .meal-actions .complete-btn:hover {
            color: #43e97b;
        }
        
        .meal-actions .remove-btn:hover {
            color: #ef476f;
        }
        
        .empty-slot {
            text-align: center;
            padding: 2rem;
            color: #aaa;
            font-size: 0.9rem;
        }
        
        .empty-slot i {
            font-size: 2rem;
            margin-bottom: 0.5rem;
        }
        
        .add-meal-btn {
            width: 100%;
            padding: 0.5rem;
            background: #f8f9fa;
            border: 2px dashed #dee2e6;
            border-radius: 10px;
            color: #666;
            cursor: pointer;
            transition: all 0.3s ease;
            margin-top: 0.5rem;
        }
        
        .add-meal-btn:hover {
            background: #e9ecef;
            border-color: #667eea;
        }
        
        /* Quick Add Section */
        .quick-add-section {
            background: white;
            border-radius: 20px;
            padding: 2rem;
            box-shadow: 0 10px 30px rgba(0,0,0,0.1);
            margin-top: 2rem;
        }
        
        .quick-add-section h2 {
            font-size: 1.5rem;
            margin-bottom: 1rem;
        }
        
        .recipe-list {
            display: grid;
            grid-template-columns: repeat(auto-fill, minmax(250px, 1fr));
            gap: 1rem;
        }
        
        .recipe-item {
            background: #f8f9fa;
            border-radius: 12px;
            padding: 1rem;
            transition: transform 0.3s ease;
        }
        
        .recipe-item:hover {
            transform: translateY(-3px);
            box-shadow: 0 10px 20px rgba(0,0,0,0.1);
        }
        
        .recipe-item h3 {
            font-size: 1rem;
            margin-bottom: 0.5rem;
        }
        
        .recipe-item-meta {
            font-size: 0.8rem;
            color: #666;
            margin-bottom: 0.5rem;
        }
        
        .add-recipe-form {
            margin-top: 0.5rem;
        }
        
        .add-recipe-form select,
        .add-recipe-form input {
            width: 100%;
            padding: 0.3rem;
            margin: 0.2rem 0;
            border: 1px solid #dee2e6;
            border-radius: 5px;
        }
        
        /* Modal */
        .modal {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(0,0,0,0.5);
            z-index: 1000;
            align-items: center;
            justify-content: center;
        }
        
        .modal.active {
            display: flex;
        }
        
        .modal-content {
            background: white;
            padding: 2rem;
            border-radius: 20px;
            max-width: 500px;
            width: 90%;
        }
        
        .modal-content h2 {
            margin-bottom: 1.5rem;
        }
        
        .modal-content select,
        .modal-content input {
            width: 100%;
            padding: 1rem;
            border: 2px solid #e2e8f0;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .modal-actions {
            display: flex;
            gap: 1rem;
            justify-content: flex-end;
        }
        
        .btn {
            padding: 0.8rem 1.5rem;
            border: none;
            border-radius: 25px;
            font-weight: 600;
            cursor: pointer;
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
        
        .alert {
            padding: 1rem;
            border-radius: 10px;
            margin-bottom: 1rem;
        }
        
        .alert-success {
            background: #d4edda;
            color: #155724;
        }
        
        .alert-error {
            background: #f8d7da;
            color: #721c24;
        }
        
        @media (max-width: 1024px) {
            .meal-plan-grid {
                grid-template-columns: repeat(4, 1fr);
            }
        }
        
        @media (max-width: 768px) {
            .meal-plan-grid {
                grid-template-columns: repeat(2, 1fr);
            }
            
            .week-navigation {
                flex-wrap: wrap;
            }
        }
        
        @media (max-width: 480px) {
            .meal-plan-grid {
                grid-template-columns: 1fr;
            }
        }
    </style>
</head>
<body>
    <?php include '../includes/navbar.php'; ?>
    
    <div class="meal-plan-page">
        <div class="container">
            <!-- Header -->
            <div class="page-header">
                <h1>Weekly Meal Plan</h1>
                <p class="subtitle">Plan your meals for the week</p>
            </div>
            
            <?php if (isset($success)): ?>
                <div class="alert alert-success"><?php echo $success; ?></div>
            <?php endif; ?>
            
            <?php if (isset($error)): ?>
                <div class="alert alert-error"><?php echo $error; ?></div>
            <?php endif; ?>
            
            <!-- Week Navigation -->
            <div class="week-navigation">
                <button class="week-nav-btn" onclick="changeWeek(-1)">
                    <i class="fas fa-chevron-left"></i> Previous Week
                </button>
                <h2><?php echo date('F j', strtotime($start_of_week)); ?> - <?php echo date('F j, Y', strtotime($end_of_week)); ?></h2>
                <button class="week-nav-btn" onclick="changeWeek(1)">
                    Next Week <i class="fas fa-chevron-right"></i>
                </button>
            </div>
            
            <!-- Meal Plan Grid -->
            <div class="meal-plan-grid">
                <?php foreach ($days as $day): ?>
                    <div class="day-column">
                        <div class="day-header">
                            <div class="day-name"><?php echo $day['day']; ?></div>
                            <div class="day-date"><?php echo $day['display']; ?></div>
                        </div>
                        <div class="day-content">
                            <?php if (isset($week_plan[$day['date']])): ?>
                                <?php foreach ($week_plan[$day['date']] as $meal): ?>
                                    <div class="meal-slot <?php echo $meal['meal_type']; ?> <?php echo $meal['completed'] ? 'completed' : ''; ?>">
                                        <span class="meal-type"><?php echo ucfirst($meal['meal_type']); ?></span>
                                        <div class="meal-title">
                                            <a href="recipe-detail.php?id=<?php echo $meal['recipe_id']; ?>">
                                                <?php echo htmlspecialchars($meal['title']); ?>
                                            </a>
                                        </div>
                                        <div class="meal-meta">
                                            <span><i class="far fa-clock"></i> <?php echo formatTime($meal['total_time']); ?></span>
                                            <span><i class="fas fa-fire"></i> <?php echo $meal['difficulty']; ?></span>
                                            <span><i class="fas fa-users"></i> <?php echo $meal['servings']; ?> servings</span>
                                        </div>
                                        <div class="meal-actions">
                                            <button class="complete-btn" onclick="toggleComplete(<?php echo $meal['id']; ?>)">
                                                <i class="fas fa-<?php echo $meal['completed'] ? 'undo' : 'check'; ?>"></i>
                                                <?php echo $meal['completed'] ? 'Undo' : 'Done'; ?>
                                            </button>
                                            <button class="remove-btn" onclick="removeMeal(<?php echo $meal['id']; ?>, '<?php echo addslashes($meal['title']); ?>')">
                                                <i class="fas fa-times"></i> Remove
                                            </button>
                                        </div>
                                    </div>
                                <?php endforeach; ?>
                            <?php endif; ?>
                            
                            <button class="add-meal-btn" onclick="openAddModal('<?php echo $day['date']; ?>')">
                                <i class="fas fa-plus"></i> Add Meal
                            </button>
                        </div>
                    </div>
                <?php endforeach; ?>
            </div>
            
            <!-- Quick Add from Saved Recipes -->
            <?php if (!empty($saved_recipes)): ?>
                <div class="quick-add-section">
                    <h2>Quick Add from Saved Recipes</h2>
                    <div class="recipe-list">
                        <?php foreach ($saved_recipes as $recipe): ?>
                            <div class="recipe-item">
                                <h3><?php echo htmlspecialchars($recipe['title']); ?></h3>
                                <div class="recipe-item-meta">
                                    <span><i class="far fa-clock"></i> <?php echo formatTime($recipe['total_time']); ?></span>
                                    <span><i class="fas fa-users"></i> <?php echo $recipe['servings']; ?> servings</span>
                                </div>
                                <form method="POST" class="add-recipe-form">
                                    <input type="hidden" name="recipe_id" value="<?php echo $recipe['id']; ?>">
                                    <select name="planned_date" required>
                                        <?php foreach ($days as $day): ?>
                                            <option value="<?php echo $day['date']; ?>"><?php echo $day['day'] . ' ' . $day['display']; ?></option>
                                        <?php endforeach; ?>
                                    </select>
                                    <select name="meal_type" required>
                                        <option value="breakfast">Breakfast</option>
                                        <option value="lunch">Lunch</option>
                                        <option value="dinner">Dinner</option>
                                        <option value="snack">Snack</option>
                                    </select>
                                    <input type="number" name="servings" value="<?php echo $recipe['servings']; ?>" min="1" max="20" required>
                                    <button type="submit" name="add_to_plan" class="btn btn-primary btn-sm">
                                        <i class="fas fa-plus"></i> Add to Plan
                                    </button>
                                </form>
                            </div>
                        <?php endforeach; ?>
                    </div>
                </div>
            <?php endif; ?>
        </div>
    </div>
    
    <!-- Add Meal Modal -->
    <div class="modal" id="addMealModal">
        <div class="modal-content">
            <h2>Add Meal</h2>
            <form method="POST">
                <input type="hidden" name="planned_date" id="modalDate">
                <select name="recipe_id" required>
                    <option value="">Select a recipe...</option>
                    <?php
                    // Get all recipes
                    $stmt = $db->prepare("
                        SELECT id, title FROM recipes WHERE is_public = 1 OR author_id = ? ORDER BY title
                    ");
                    $stmt->execute([$user_id]);
                    $all_recipes = $stmt->fetchAll(PDO::FETCH_ASSOC);
                    foreach ($all_recipes as $recipe):
                    ?>
                        <option value="<?php echo $recipe['id']; ?>"><?php echo htmlspecialchars($recipe['title']); ?></option>
                    <?php endforeach; ?>
                </select>
                <select name="meal_type" required>
                    <option value="breakfast">Breakfast</option>
                    <option value="lunch">Lunch</option>
                    <option value="dinner">Dinner</option>
                    <option value="snack">Snack</option>
                </select>
                <input type="number" name="servings" value="1" min="1" max="20" required>
                <div class="modal-actions">
                    <button type="button" class="btn btn-secondary" onclick="closeModal()">Cancel</button>
                    <button type="submit" name="add_to_plan" class="btn btn-primary">Add to Plan</button>
                </div>
            </form>
        </div>
    </div>
    
    <script src="../assets/js/common.js"></script>
    <script>
        let currentDate = '<?php echo $start_of_week; ?>';
        
        function openAddModal(date) {
            document.getElementById('modalDate').value = date;
            document.getElementById('addMealModal').classList.add('active');
        }
        
        function closeModal() {
            document.getElementById('addMealModal').classList.remove('active');
        }
        
        function changeWeek(direction) {
            const newDate = new Date(currentDate);
            newDate.setDate(newDate.getDate() + (direction * 7));
            const year = newDate.getFullYear();
            const month = String(newDate.getMonth() + 1).padStart(2, '0');
            const day = String(newDate.getDate()).padStart(2, '0');
            window.location.href = `?week=${year}-${month}-${day}`;
        }
        
        function removeMeal(planId, mealName) {
            if (confirm(`Remove "${mealName}" from your meal plan?`)) {
                window.location.href = `?remove=${planId}`;
            }
        }
        
        function toggleComplete(planId) {
            window.location.href = `?toggle=${planId}`;
        }
        
        // Close modal when clicking outside
        window.onclick = function(event) {
            const modal = document.getElementById('addMealModal');
            if (event.target == modal) {
                closeModal();
            }
        }
    </script>
</body>
</html>